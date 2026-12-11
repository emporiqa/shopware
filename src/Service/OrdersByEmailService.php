<?php

declare(strict_types=1);

namespace Emporiqa\ShopwarePlugin\Service;

use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

/**
 * The `orders_by_email` action: the newest orders placed with one email
 * address, so a store's team sees a customer's orders next to their email.
 *
 * Exactly the orders Order status opens with this email: the order's own
 * email equal to it, case aside, never a partial match; guest and account
 * orders alike; only the sales channels Order status searches for the
 * signing store. Each order is answered as customer_info lists it, never a
 * name, address, id or the email itself.
 *
 * Read-only. The email comes from Emporiqa inside the signed request.
 */
class OrdersByEmailService
{
    public const MAX_ORDERS = 10;

    /**
     * Rows read for at most MAX_ORDERS answers: a row the database calls
     * equal but Order status would refuse (an accent, a trailing space, an
     * order number with a space) must not push a real order out.
     */
    public const MAX_CANDIDATES = 20;

    /** Emporiqa asks for two years; older orders are never answered, whatever date it sends. */
    public const MAX_LOOKBACK_YEARS = 2;

    private const MAX_EMAIL_LENGTH = 254;

    /**
     * @param EntityRepository<OrderCollection> $orderRepository
     */
    public function __construct(
        private readonly EntityRepository $orderRepository,
        private readonly OrderStatusService $orderStatus,
        private readonly CustomerInfoService $customerInfo,
    ) {
    }

    /**
     * The request's email for the rate limit, '' when absent or not a string.
     *
     * @param array<string, mixed> $payload
     */
    public static function email(array $payload): string
    {
        $value = $payload['email'] ?? null;

        return \is_string($value) ? trim($value) : '';
    }

    /**
     * @param array<string, mixed> $payload decoded, signature-verified request body
     * @param string $storeId the Emporiqa store that signed the request
     *
     * @return array<string, mixed> response envelope
     */
    public function handle(array $payload, Context $context, string $storeId, ?\DateTimeImmutable $now = null): array
    {
        $rawEmail = $payload['email'] ?? null;
        $rawDate = $payload['placed_after'] ?? null;
        if (self::isBlank($rawEmail) || self::isBlank($rawDate)) {
            return ['status' => 'rejected', 'message_code' => 'missing_field'];
        }
        $email = self::email($payload);
        $placedAfter = \is_string($rawDate) ? self::date($rawDate) : null;
        $limit = self::limit($payload['limit'] ?? null);
        if (
            !\is_string($rawEmail)
            || \strlen($email) > self::MAX_EMAIL_LENGTH
            || filter_var($email, \FILTER_VALIDATE_EMAIL) === false
            || $placedAfter === null
            || $limit === null
        ) {
            return ['status' => 'rejected', 'message_code' => 'invalid_field'];
        }

        $today = ($now ?? new \DateTimeImmutable())->setTimezone(new \DateTimeZone('UTC'))->setTime(0, 0);
        if ($placedAfter > $today) {
            return ['status' => 'not_found'];
        }
        $from = max($placedAfter, self::yearsBefore($today, self::MAX_LOOKBACK_YEARS));

        $salesChannelIds = $this->orderStatus->salesChannelIds($storeId);
        if ($salesChannelIds === []) {
            return ['status' => 'not_found'];
        }

        $orders = $this->orders($email, $salesChannelIds, $from, $limit, $context);
        if ($orders->count() === 0) {
            return ['status' => 'not_found'];
        }

        return ['status' => 'found', 'data' => ['orders' => $this->customerInfo->orderSummaries($orders)]];
    }

    /**
     * The orders placed with this email, newest first.
     *
     * An equality on order_customer.email, so `%` or `_` in an address is a
     * character, not a wildcard. MySQL's collation compares it case- and
     * accent-insensitively; every row is then checked as Order status checks
     * it. The live version only (the repository's default), so a draft of
     * an order being edited is never listed.
     *
     * @param list<string> $salesChannelIds
     */
    private function orders(string $email, array $salesChannelIds, \DateTimeImmutable $from, int $limit, Context $context): OrderCollection
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('orderCustomer.email', $email));
        $criteria->addFilter(new EqualsAnyFilter('salesChannelId', $salesChannelIds));
        $criteria->addFilter(new RangeFilter('orderDateTime', [RangeFilter::GTE => $from->format(Defaults::STORAGE_DATE_TIME_FORMAT)]));
        $criteria->addSorting(new FieldSorting('orderDateTime', FieldSorting::DESCENDING));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));
        $criteria->setLimit(self::MAX_CANDIDATES);
        $criteria->addAssociation('orderCustomer');
        CustomerInfoService::addSummaryAssociations($criteria);

        $candidates = $this->orderRepository->search($criteria, $context)->getEntities();
        $kept = new OrderCollection();
        foreach ($candidates as $order) {
            if (
                OrderStatusService::emailMatches($order, $email)
                && \in_array($order->getSalesChannelId(), $salesChannelIds, true)
                && OrderStatusService::isValidOrderNumber(trim((string) $order->getOrderNumber()))
            ) {
                $kept->add($order);
                if ($kept->count() >= $limit) {
                    break;
                }
            }
        }

        return $kept;
    }

    private static function isBlank(mixed $value): bool
    {
        return $value === null || (\is_string($value) && trim($value) === '');
    }

    /**
     * A calendar date (YYYY-MM-DD) as its first second in UTC, the zone
     * Shopware keeps order dates in. Null when it is not one.
     */
    private static function date(string $value): ?\DateTimeImmutable
    {
        $value = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * 1 to MAX_ORDERS, MAX_ORDERS when absent; null when not a whole number.
     */
    private static function limit(mixed $value): ?int
    {
        if ($value === null) {
            return self::MAX_ORDERS;
        }
        $limit = \is_bool($value) ? false : filter_var($value, \FILTER_VALIDATE_INT);
        if (!\is_int($limit)) {
            return null;
        }

        return max(1, min(self::MAX_ORDERS, $limit));
    }

    /**
     * The same day $years earlier; 29 February falls back to the 28th, as
     * Emporiqa computes the date it sends.
     */
    private static function yearsBefore(\DateTimeImmutable $day, int $years): \DateTimeImmutable
    {
        $year = (int) $day->format('Y') - $years;
        $month = (int) $day->format('n');
        $firstOfMonth = $day->setDate($year, $month, 1);

        return $firstOfMonth->setDate($year, $month, min((int) $day->format('j'), (int) $firstOfMonth->format('t')));
    }
}
