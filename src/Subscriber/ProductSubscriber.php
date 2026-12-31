<?php

declare(strict_types=1);

namespace Emporiqa\ShopwarePlugin\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Emporiqa\ShopwarePlugin\Event\PostProductFormatEvent;
use Emporiqa\ShopwarePlugin\MessageQueue\Message\WebhookMessage;
use Emporiqa\ShopwarePlugin\Service\ConfigServiceInterface;
use Emporiqa\ShopwarePlugin\Service\ProductFormatterInterface;
use Emporiqa\ShopwarePlugin\Service\SyncServiceInterface;
use Emporiqa\ShopwarePlugin\Service\SystemContext;
use Psr\Log\LoggerInterface;
use Shopware\Core\Content\Product\Events\ProductStockAlteredEvent;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\ProductEvents;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeletedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeleteEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenContainerEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\ResetInterface;

class ProductSubscriber implements EventSubscriberInterface, ResetInterface
{
    use EntityWriteEventTrait;

    private const STOCK_ONLY_FIELDS = ['stock', 'availableStock', 'available', 'sales'];
    private const IGNORED_PAYLOAD_FIELDS = ['id', 'versionId', 'updatedAt', 'createdAt'];
    private const PRODUCT_ASSOCIATION_TABLES = ['product_media', 'product_price', 'product_visibility'];

    /** @var array<string, true> Product IDs already queued for a full payload in the current write */
    private array $queuedProductIds = [];

    /** @var array<string, true> Product IDs already queued for an availability payload in the current write */
    private array $availabilityQueuedIds = [];

    /** @var array<string, true> Every product and variant ID of the current write */
    private array $writtenIds = [];

    /** @var array<string, true> Variants the current write's messages left out, not known to be part of the write */
    private array $leftOutVariantIds = [];

    /** @var array<string, true> Product IDs already queued for deletion in this request */
    private array $deletedProductIds = [];

    /** @var array<string, string|null> Deleted product id => parent id, captured before the rows disappear */
    private array $pendingDeleteParents = [];

    /** @var array<string, list<string>> Deleted parent id => child variant ids */
    private array $pendingDeleteChildren = [];

    /** @var array<string, array<string, string>> table => [row id => product id], captured before the rows disappear */
    private array $pendingAssociationProducts = [];

    /**
     * @param EntityRepository<ProductCollection> $productRepository
     */
    public function __construct(
        private readonly ConfigServiceInterface $config,
        private readonly ProductFormatterInterface $productFormatter,
        private readonly SyncServiceInterface $syncService,
        private readonly EntityRepository $productRepository,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly Connection $connection,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        $events = [
            ProductEvents::PRODUCT_WRITTEN_EVENT => 'onProductWritten',
            ProductEvents::PRODUCT_DELETED_EVENT => 'onProductDeleted',
            EntityDeleteEvent::class => 'onEntityDelete',
            'product_media.written' => 'onProductAssociationWritten',
            'product_media.deleted' => 'onProductAssociationDeleted',
            'product_price.written' => 'onProductAssociationWritten',
            'product_price.deleted' => 'onProductAssociationDeleted',
            // Adding or removing a sales channel, or changing its visibility,
            // writes only these rows, not the product.
            'product_visibility.written' => 'onProductAssociationWritten',
            'product_visibility.deleted' => 'onProductAssociationDeleted',
            EntityWrittenContainerEvent::class => 'onWriteFinished',
        ];

        // Order-driven stock changes bypass product.written (StockStorage
        // updates stock via raw SQL), so the dedicated event is required.
        if (\class_exists(ProductStockAlteredEvent::class)) {
            $events[ProductStockAlteredEvent::class] = 'onStockAltered';
        }

        return $events;
    }

    public function onProductWritten(EntityWrittenEvent $event): void
    {
        if (!$this->config->isConfigured() || !$this->config->isSyncProductsEnabled()) {
            return;
        }

        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $context = $event->getContext();
        $channelContexts = $this->syncService->buildChannelContexts();

        if (empty($channelContexts)) {
            return;
        }

        $this->rememberWritten(array_map(
            static fn ($result): string => (string) self::primaryKeyId($result->getPrimaryKey()),
            $event->getWriteResults(),
        ));

        foreach ($event->getWriteResults() as $result) {
            $productId = self::primaryKeyId($result->getPrimaryKey());
            if ($productId === null) {
                continue;
            }

            if ($this->isStockOnlyWrite($result)) {
                $this->queueAvailabilityEvent($productId, $context, $channelContexts);
                continue;
            }

            if (isset($this->queuedProductIds[$productId])) {
                continue;
            }
            $this->queuedProductIds[$productId] = true;

            $payload = $result->getPayload();
            $parentId = $payload['parentId'] ?? null;

            $targetId = $parentId ?? $productId;

            if ($parentId !== null) {
                if (isset($this->queuedProductIds[$targetId])) {
                    continue;
                }
                $this->queuedProductIds[$targetId] = true;
            }

            // A child write always refreshes the parent's already-existing
            // consolidated payload, the child's own INSERT/UPDATE operation
            // must never leak into the parent's event type.
            $eventType = ($parentId === null && $result->getOperation() === EntityWriteResult::OPERATION_INSERT)
                ? 'product.created'
                : 'product.updated';

            $this->queueFullProductEvent($targetId, $channelContexts, $eventType);
        }
    }

    public function onStockAltered(ProductStockAlteredEvent $event): void
    {
        if (!$this->config->isConfigured() || !$this->config->isSyncProductsEnabled()) {
            return;
        }

        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $channelContexts = $this->syncService->buildChannelContexts();
        if (empty($channelContexts)) {
            return;
        }

        foreach ($event->getIds() as $productId) {
            $this->queueAvailabilityEvent($productId, $event->getContext(), $channelContexts);
        }
    }

    /**
     * Captures product parent/child relations and association row owners
     * before the delete is executed, afterwards the rows are gone and
     * variants can no longer be distinguished from simple products.
     */
    public function onEntityDelete(EntityDeleteEvent $event): void
    {
        if (!$this->config->isConfigured() || !$this->config->isSyncProductsEnabled()) {
            return;
        }

        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $this->captureProductParents($event);
        $this->captureAssociationProducts($event);
    }

    public function onProductDeleted(EntityDeletedEvent $event): void
    {
        if (!$this->config->isConfigured() || !$this->config->isSyncProductsEnabled()) {
            return;
        }

        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $channelContexts = null;

        foreach ($event->getWriteResults() as $result) {
            $productId = self::primaryKeyId($result->getPrimaryKey());
            if ($productId === null) {
                continue;
            }

            if (isset($this->deletedProductIds[$productId])) {
                continue;
            }
            $this->deletedProductIds[$productId] = true;

            $parentId = $this->pendingDeleteParents[$productId] ?? null;

            $events = [];
            if ($parentId !== null) {
                $events[] = [
                    'type' => 'product.deleted',
                    'data' => ['identification_number' => 'variation-' . $productId],
                ];
            } else {
                // Simple product, parent, or unknown id (fallback keeps the
                // previous product- behavior for direct DB deletion edge cases).
                foreach ($this->productFormatter->formatProductDelete($productId) as $deleteData) {
                    $events[] = [
                        'type' => 'product.deleted',
                        'data' => $deleteData,
                    ];
                }

                foreach ($this->pendingDeleteChildren[$productId] ?? [] as $childId) {
                    if (isset($this->deletedProductIds[$childId])) {
                        continue;
                    }
                    $this->deletedProductIds[$childId] = true;
                    $events[] = [
                        'type' => 'product.deleted',
                        'data' => ['identification_number' => 'variation-' . $childId],
                    ];
                }
            }

            if (!empty($events)) {
                try {
                    $this->messageBus->dispatch(new WebhookMessage($events));
                } catch (\Throwable $e) {
                    $this->logger->error('[Emporiqa] Failed to queue product delete webhook.', [
                        'productId' => $productId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // A deleted variant leaves the surviving parent with a changed
            // variant set, refresh its consolidated payload.
            if ($parentId !== null
                && !\array_key_exists($parentId, $this->pendingDeleteParents)
                && !isset($this->deletedProductIds[$parentId])
            ) {
                if ($channelContexts === null) {
                    $channelContexts = $this->syncService->buildChannelContexts();
                }
                if (!empty($channelContexts)) {
                    $this->queueProductUpdate($parentId, $channelContexts);
                }
            }
        }
    }

    public function onProductAssociationWritten(EntityWrittenEvent $event): void
    {
        if (!$this->config->isConfigured() || !$this->config->isSyncProductsEnabled()) {
            return;
        }

        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $channelContexts = $this->syncService->buildChannelContexts();
        if (empty($channelContexts)) {
            return;
        }

        $productIds = [];
        $rowIdsWithoutProduct = [];
        foreach ($event->getWriteResults() as $result) {
            $productId = $result->getPayload()['productId'] ?? null;
            if (\is_string($productId) && $productId !== '') {
                $productIds[] = $productId;
                continue;
            }
            // An update of an existing row carries only the changed fields: a
            // visibility changed to "Hide in listings and search" has no productId.
            $rowId = self::primaryKeyId($result->getPrimaryKey());
            if ($rowId !== null && Uuid::isValid($rowId)) {
                $rowIdsWithoutProduct[] = $rowId;
            }
        }

        $table = $event->getEntityName();
        if ($rowIdsWithoutProduct !== [] && \in_array($table, self::PRODUCT_ASSOCIATION_TABLES, true)) {
            $rows = $this->connection->fetchAllKeyValue(
                \sprintf('SELECT LOWER(HEX(`id`)), LOWER(HEX(`product_id`)) FROM `%s` WHERE `id` IN (:ids)', $table),
                ['ids' => Uuid::fromHexToBytesList($rowIdsWithoutProduct)],
                ['ids' => ArrayParameterType::BINARY],
            );
            foreach ($rows as $mappedProductId) {
                $productIds[] = (string) $mappedProductId;
            }
        }

        $this->rememberWritten($productIds);
        foreach ($productIds as $productId) {
            $this->queueProductUpdate($productId, $channelContexts);
        }
    }

    public function onProductAssociationDeleted(EntityDeletedEvent $event): void
    {
        if (!$this->config->isConfigured() || !$this->config->isSyncProductsEnabled()) {
            return;
        }

        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }

        $mapped = $this->pendingAssociationProducts[$event->getEntityName()] ?? [];
        if ($mapped === []) {
            return;
        }

        $channelContexts = $this->syncService->buildChannelContexts();
        if (empty($channelContexts)) {
            return;
        }

        $productIds = [];
        foreach ($event->getWriteResults() as $result) {
            $productId = $mapped[(string) self::primaryKeyId($result->getPrimaryKey())] ?? null;
            if ($productId !== null) {
                $productIds[] = $productId;
            }
        }

        $this->rememberWritten($productIds);
        foreach ($productIds as $productId) {
            $this->queueProductUpdate($productId, $channelContexts);
        }
    }

    /**
     * The payload is built when a write is seen, so de-duplication must only
     * span one DAL write: its nested entity events (product.written,
     * product_price.written, ...) are dispatched before the container event.
     * A later write to the same product in the same request or CLI run (an
     * import writing the product and then its prices) must send fresh data.
     */
    public function onWriteFinished(EntityWrittenContainerEvent $event): void
    {
        $this->queuedProductIds = [];
        $this->availabilityQueuedIds = [];
        $this->writtenIds = [];
        $this->leftOutVariantIds = [];
    }

    public function reset(): void
    {
        $this->queuedProductIds = [];
        $this->availabilityQueuedIds = [];
        $this->writtenIds = [];
        $this->leftOutVariantIds = [];
        $this->deletedProductIds = [];
        $this->pendingDeleteParents = [];
        $this->pendingDeleteChildren = [];
        $this->pendingAssociationProducts = [];
    }

    /**
     * Shopware reports a write's price, media and sales channel rows before its
     * products, so a main product's message may be on its way before its variants
     * are known to be written. Those it left out are deleted here.
     *
     * @param list<string> $productIds
     */
    private function rememberWritten(array $productIds): void
    {
        $written = array_fill_keys($productIds, true);
        $this->writtenIds += $written;

        $leftOut = array_intersect_key($this->leftOutVariantIds, $written);
        if ($leftOut === []) {
            return;
        }
        $this->leftOutVariantIds = array_diff_key($this->leftOutVariantIds, $leftOut);

        try {
            $this->messageBus->dispatch(new WebhookMessage(array_map(
                static fn (string $id): array => ['type' => 'product.deleted', 'data' => ['identification_number' => 'variation-' . $id]],
                array_keys($leftOut),
            )));
        } catch (\Throwable $e) {
            $this->logger->error('[Emporiqa] Failed to queue variant deactivation webhook.', ['error' => $e->getMessage()]);
        }
    }

    private function isStockOnlyWrite(EntityWriteResult $result): bool
    {
        if ($result->getOperation() === EntityWriteResult::OPERATION_INSERT) {
            return false;
        }

        $changedFields = \array_diff(\array_keys($result->getPayload()), self::IGNORED_PAYLOAD_FIELDS);
        if ($changedFields === []) {
            return false;
        }

        return \array_diff($changedFields, self::STOCK_ONLY_FIELDS) === [];
    }

    /**
     * Queues a lightweight product.availability event. A full update or a
     * delete queued for the same product (or its parent) in this request
     * supersedes the availability event.
     *
     * @param array<string, array<int, array<string, string>>> $channelContexts
     */
    private function queueAvailabilityEvent(string $productId, Context $context, array $channelContexts): void
    {
        if (isset($this->availabilityQueuedIds[$productId])
            || isset($this->queuedProductIds[$productId])
            || isset($this->deletedProductIds[$productId])
            || \array_key_exists($productId, $this->pendingDeleteParents)
        ) {
            return;
        }

        $product = $this->loadAvailabilityProduct($productId, $context);
        if ($product === null) {
            $this->logger->warning('[Emporiqa] Product not found for availability webhook.', ['productId' => $productId]);

            return;
        }

        $parentId = $product->getParentId();
        if ($parentId !== null
            && (isset($this->queuedProductIds[$parentId]) || isset($this->deletedProductIds[$parentId]))
        ) {
            return;
        }

        // null means inherited-from-parent for variants, only skip when
        // the product is explicitly inactive.
        if ($product->getActive() === false) {
            return;
        }

        $this->availabilityQueuedIds[$productId] = true;

        $entries = $this->productFormatter->formatAvailabilityEvents($product, $channelContexts);

        $events = [];
        foreach ($entries as $entry) {
            $events[] = [
                'type' => 'product.availability',
                'data' => $entry,
            ];
        }

        if (empty($events)) {
            return;
        }

        try {
            $this->messageBus->dispatch(new WebhookMessage($events));
        } catch (\Throwable $e) {
            $this->logger->error('[Emporiqa] Failed to queue product availability webhook.', [
                'productId' => $productId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, array<int, array<string, string>>> $channelContexts
     */
    private function queueProductUpdate(string $productId, array $channelContexts): void
    {
        if (isset($this->queuedProductIds[$productId])
            || isset($this->deletedProductIds[$productId])
            || \array_key_exists($productId, $this->pendingDeleteParents)
        ) {
            return;
        }
        $this->queuedProductIds[$productId] = true;

        $this->queueFullProductEvent($productId, $channelContexts, 'product.updated');
    }

    /**
     * @param array<string, array<int, array<string, string>>> $channelContexts
     */
    private function queueFullProductEvent(string $productId, array $channelContexts, string $eventType): void
    {
        // A write reaching this path with a variant (e.g. media/price change
        // on a variant) must refresh the parent's consolidated payload.
        $parentId = $this->connection->fetchOne(
            'SELECT LOWER(HEX(`parent_id`)) FROM `product` WHERE `id` = UNHEX(:id) AND `version_id` = UNHEX(:versionId)',
            ['id' => $productId, 'versionId' => Defaults::LIVE_VERSION],
        );
        if (\is_string($parentId)) {
            if (isset($this->queuedProductIds[$parentId]) || isset($this->deletedProductIds[$parentId])) {
                return;
            }
            $this->queuedProductIds[$parentId] = true;
            $productId = $parentId;
        }

        $fullProduct = $this->loadFullProduct($productId);
        if ($fullProduct === null) {
            $this->logger->warning('[Emporiqa] Product not found for webhook sync.', ['productId' => $productId]);

            return;
        }

        if (!$fullProduct->getActive()) {
            $this->dispatchProductRemoval($productId, $fullProduct, 'Failed to queue product deactivation webhook.');

            return;
        }

        $formatted = $this->productFormatter->formatProduct($fullProduct, $channelContexts);

        // No synced sales channel shows it (no visibility, or "Hide in listings
        // and search"), so it leaves Emporiqa now, as a full sync would remove it.
        if ($formatted === []) {
            $this->dispatchProductRemoval($productId, $fullProduct, 'Failed to queue webhook for a product no sales channel shows.');

            return;
        }

        $postFormatEvent = new PostProductFormatEvent($fullProduct, $formatted, $eventType);
        $this->eventDispatcher->dispatch($postFormatEvent);
        $formatted = $postFormatEvent->getFormattedItems();

        $events = [];
        foreach ($formatted as $item) {
            $events[] = [
                'type' => $eventType,
                'data' => $item,
            ];
        }

        // Emporiqa keeps a variant its parent no longer lists. One this write
        // switched off or took out of every synced sales channel must be removed.
        $sentIds = array_column($formatted, null, 'identification_number');
        foreach ($fullProduct->getChildren() ?? [] as $child) {
            $identificationNumber = 'variation-' . $child->getId();
            if (isset($sentIds[$identificationNumber])) {
                continue;
            }
            if (isset($this->writtenIds[$child->getId()])) {
                $events[] = ['type' => 'product.deleted', 'data' => ['identification_number' => $identificationNumber]];
            } else {
                $this->leftOutVariantIds[$child->getId()] = true;
            }
        }
        unset($this->deletedProductIds[$productId]);

        try {
            $this->messageBus->dispatch(new WebhookMessage($events));
        } catch (\Throwable $e) {
            $this->logger->error('[Emporiqa] Failed to queue product webhook.', [
                'productId' => $productId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Removes a product from Emporiqa: product.deleted for it and for every
     * variant it has, as when the product itself is deleted.
     */
    private function dispatchProductRemoval(string $productId, ProductEntity $product, string $errorMessage): void
    {
        $this->deletedProductIds[$productId] = true;

        $events = [];
        foreach ($this->productFormatter->formatProductDelete($productId) as $deleteData) {
            $events[] = ['type' => 'product.deleted', 'data' => $deleteData];
        }
        foreach ($product->getChildren() ?? [] as $child) {
            $events[] = ['type' => 'product.deleted', 'data' => ['identification_number' => 'variation-' . $child->getId()]];
        }
        if ($events === []) {
            return;
        }

        try {
            $this->messageBus->dispatch(new WebhookMessage($events));
        } catch (\Throwable $e) {
            $this->logger->error('[Emporiqa] ' . $errorMessage, [
                'productId' => $productId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Always in the shop's default language, as in a full sync: a text missing
     * in one language must not be filled with the language of the person who saves.
     */
    private function loadFullProduct(string $productId): ?ProductEntity
    {
        $criteria = new Criteria([$productId]);
        $criteria->addAssociation('children.options.group.translations');
        $criteria->addAssociation('children.options.translations');
        $criteria->addAssociation('children.media.media');
        $criteria->addAssociation('children.cover.media');
        $criteria->addAssociation('children.seoUrls');
        $criteria->addAssociation('children.translations');
        $criteria->addAssociation('children.properties.group.translations');
        $criteria->addAssociation('children.properties.translations');
        $criteria->addAssociation('children.unit.translations');
        $criteria->addAssociation('children.visibilities');
        $criteria->addAssociation('translations');
        $criteria->addAssociation('categories.translations');
        $criteria->addAssociation('manufacturer.translations');
        $criteria->addAssociation('media.media');
        $criteria->addAssociation('cover.media');
        $criteria->addAssociation('properties.group.translations');
        $criteria->addAssociation('properties.translations');
        $criteria->addAssociation('unit.translations');
        $criteria->addAssociation('seoUrls');
        $criteria->addAssociation('visibilities');
        // Advanced (rule) prices, needed to build tier_prices. Without these
        // associations getPrices() is null and tier_prices is always empty.
        $criteria->addAssociation('prices');
        $criteria->addAssociation('children.prices');

        $product = $this->productRepository->search($criteria, SystemContext::create())->getEntities()->first();

        return $product instanceof ProductEntity ? $product : null;
    }

    /**
     * Slim load for availability events, formatAvailabilityEvents only
     * needs id/parentId/productNumber/stock/availableStock/active/isCloseout
     * (all scalar, always present) plus the children collection and
     * visibilities association, not the full 15-association payload used
     * for product.created/updated. This path fires on every order (stock
     * writes), so it matters.
     */
    private function loadAvailabilityProduct(string $productId, Context $context): ?ProductEntity
    {
        $criteria = new Criteria([$productId]);
        $criteria->addAssociation('children');
        $criteria->addAssociation('visibilities');

        // A variant usually inherits its visibilities. Read without inheritance
        // (an admin or CLI write) they are empty, which reads as "in no sales
        // channel" and would drop every stock change of a variant.
        $search = fn (Context $ctx) => $this->productRepository->search($criteria, $ctx)->getEntities()->first();
        $product = $context->considerInheritance() ? $search($context) : $context->enableInheritance($search);

        return $product instanceof ProductEntity ? $product : null;
    }

    private function captureProductParents(EntityDeleteEvent $event): void
    {
        $ids = $this->extractIds($event->getIds('product'));
        if ($ids === []) {
            return;
        }

        $liveVersion = Uuid::fromHexToBytes(Defaults::LIVE_VERSION);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`id`)) AS `id`, LOWER(HEX(`parent_id`)) AS `parent_id`
             FROM `product`
             WHERE `id` IN (:ids) AND `version_id` = :versionId',
            ['ids' => Uuid::fromHexToBytesList($ids), 'versionId' => $liveVersion],
            ['ids' => ArrayParameterType::BINARY],
        );

        foreach ($rows as $row) {
            $this->pendingDeleteParents[(string) $row['id']] = isset($row['parent_id'])
                ? (string) $row['parent_id']
                : null;
        }

        // Children cascade with the parent but the DB rows vanish before the
        // deleted event fires, remember them for variation- delete payloads.
        $childRows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`id`)) AS `id`, LOWER(HEX(`parent_id`)) AS `parent_id`
             FROM `product`
             WHERE `parent_id` IN (:ids) AND `version_id` = :versionId',
            ['ids' => Uuid::fromHexToBytesList($ids), 'versionId' => $liveVersion],
            ['ids' => ArrayParameterType::BINARY],
        );

        foreach ($childRows as $row) {
            $childId = (string) $row['id'];
            $parentId = (string) $row['parent_id'];
            $this->pendingDeleteParents[$childId] = $parentId;
            $this->pendingDeleteChildren[$parentId][] = $childId;
        }
    }

    private function captureAssociationProducts(EntityDeleteEvent $event): void
    {
        foreach (self::PRODUCT_ASSOCIATION_TABLES as $table) {
            $ids = $this->extractIds($event->getIds($table));
            if ($ids === []) {
                continue;
            }

            $rows = $this->connection->fetchAllKeyValue(
                \sprintf('SELECT LOWER(HEX(`id`)), LOWER(HEX(`product_id`)) FROM `%s` WHERE `id` IN (:ids)', $table),
                ['ids' => Uuid::fromHexToBytesList($ids)],
                ['ids' => ArrayParameterType::BINARY],
            );

            foreach ($rows as $rowId => $mappedProductId) {
                $this->pendingAssociationProducts[$table][(string) $rowId] = (string) $mappedProductId;
            }
        }
    }

    /**
     * @param array<array<string, string>|string> $primaryKeys
     * @return list<string>
     */
    private function extractIds(array $primaryKeys): array
    {
        $ids = [];
        foreach ($primaryKeys as $primaryKey) {
            $id = \is_array($primaryKey) ? ($primaryKey['id'] ?? null) : $primaryKey;
            if (\is_string($id) && Uuid::isValid($id)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
