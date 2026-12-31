<?php

declare(strict_types=1);

namespace Emporiqa\ShopwarePlugin\Tests\Controller;

use Emporiqa\ShopwarePlugin\Controller\CartController;
use Emporiqa\ShopwarePlugin\Service\ConfigServiceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Emporiqa\ShopwarePlugin\Tests\Support\EntityCollectionHelper;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\LineItemFactoryRegistry;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItem\LineItemCollection;

class CartControllerTest extends TestCase
{
    use EntityCollectionHelper;

    private CartService&MockObject $cartService;
    private LineItemFactoryRegistry&MockObject $lineItemFactory;
    private RequestStack&MockObject $requestStack;
    private ConfigServiceInterface&MockObject $config;
    private EntityRepository&MockObject $productRepository;
    private CartController $controller;
    private int $limit = 9999;
    private int $step = 1;

    protected function setUp(): void
    {
        $this->cartService = $this->createMock(CartService::class);
        $this->lineItemFactory = $this->createMock(LineItemFactoryRegistry::class);
        $this->requestStack = $this->createMock(RequestStack::class);
        $this->config = $this->createMock(ConfigServiceInterface::class);
        $this->productRepository = $this->createMock(EntityRepository::class);

        $this->controller = new CartController(
            $this->cartService,
            $this->lineItemFactory,
            $this->requestStack,
            $this->config,
            $this->productRepository,
        );
    }

    public function testGetCartReturnsStandardEnvelopeWhenCartDisabled(): void
    {
        $context = $this->createSalesChannelContext('channel-1');
        $this->config->method('isCartEnabled')->with('channel-1')->willReturn(false);

        $response = $this->controller->getCart($context);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Cart operations are disabled.', $data['error']);
        $this->assertNull($data['checkoutUrl']);
        $this->assertNull($data['cart']);
    }

    public function testAddToCartReturnsStandardEnvelopeWhenCartDisabled(): void
    {
        $context = $this->createSalesChannelContext('channel-2');
        $this->config->method('isCartEnabled')->with('channel-2')->willReturn(false);

        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => 'product-abc']));

        $response = $this->controller->addToCart($request, $context);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Cart operations are disabled.', $data['error']);
    }

    public function testUpdateCartReturnsStandardEnvelopeWhenCartDisabled(): void
    {
        $context = $this->createSalesChannelContext('channel-upd-disabled');
        $this->config->method('isCartEnabled')->willReturn(false);

        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => 'product-abc', 'quantity' => 2]));

        $response = $this->controller->updateCart($request, $context);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Cart operations are disabled.', $data['error']);
        $this->assertNull($data['checkoutUrl']);
        $this->assertNull($data['cart']);
    }

    public function testRemoveFromCartReturnsStandardEnvelopeWhenCartDisabled(): void
    {
        $context = $this->createSalesChannelContext('channel-rem-disabled');
        $this->config->method('isCartEnabled')->willReturn(false);

        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => 'product-abc']));

        $response = $this->controller->removeFromCart($request, $context);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Cart operations are disabled.', $data['error']);
    }

    public function testClearCartReturnsStandardEnvelopeWhenCartDisabled(): void
    {
        $context = $this->createSalesChannelContext('channel-clear-disabled');
        $this->config->method('isCartEnabled')->willReturn(false);

        $response = $this->controller->clearCart($context);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Cart operations are disabled.', $data['error']);
    }

    public function testGetCheckoutUrlReturnsStandardEnvelopeWhenCartDisabled(): void
    {
        $context = $this->createSalesChannelContext('channel-checkout-disabled');
        $this->config->method('isCartEnabled')->willReturn(false);

        $response = $this->controller->getCheckoutUrl($context);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Cart operations are disabled.', $data['error']);
        $this->assertNull($data['checkoutUrl']);
        $this->assertNull($data['cart']);
    }

    // --- Quantity ceiling (J2) ---

    public function testAddToCartRejectsQuantityAboveMaximum(): void
    {
        $context = $this->createSalesChannelContext('channel-qty-add');
        $this->config->method('isCartEnabled')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode([
            'product_id' => 'product-abc',
            'quantity' => 10000,
        ]));

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Quantity exceeds the allowed maximum.', $data['error']);
    }

    public function testUpdateCartRejectsQuantityAboveMaximum(): void
    {
        $context = $this->createSalesChannelContext('channel-qty-update');
        $this->config->method('isCartEnabled')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode([
            'product_id' => 'product-abc',
            'quantity' => 10000,
        ]));

        $response = $this->controller->updateCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Quantity exceeds the allowed maximum.', $data['error']);
    }

    public function testAddToCartReturnsErrorForEmptyProductId(): void
    {
        $context = $this->createSalesChannelContext('channel-3');
        $this->config->method('isCartEnabled')->with('channel-3')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => '']));

        $response = $this->controller->addToCart($request, $context);

        $this->assertInstanceOf(JsonResponse::class, $response);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('No product ID provided.', $data['error']);
        $this->assertNull($data['cart']);
    }

    public function testAddToCartReturnsErrorForMissingProductId(): void
    {
        $context = $this->createSalesChannelContext('channel-4');
        $this->config->method('isCartEnabled')->with('channel-4')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode([]));

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('No product ID provided.', $data['error']);
    }

    public function testAddToCartReturnsErrorForInvalidUuid(): void
    {
        $context = $this->createSalesChannelContext('channel-5');
        $this->config->method('isCartEnabled')->with('channel-5')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode([
            'product_id' => 'not-a-valid-uuid',
        ]));

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Invalid product ID.', $data['error']);
    }

    public function testAddToCartReturnsErrorForInvalidUuidWithPrefix(): void
    {
        $context = $this->createSalesChannelContext('channel-6');
        $this->config->method('isCartEnabled')->with('channel-6')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode([
            'product_id' => 'product-not-a-uuid',
        ]));

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Invalid product ID.', $data['error']);
    }

    public function testAddToCartResolvesProductPrefix(): void
    {
        $context = $this->createSalesChannelContext('channel-7');
        $this->config->method('isCartEnabled')->with('channel-7')->willReturn(true);

        $request = new Request([], [], [], [], [], [], json_encode([
            'product_id' => 'product-invalid',
        ]));

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Invalid product ID.', $data['error']);
    }

    public function testAddToCartWithEmptyBody(): void
    {
        $context = $this->createSalesChannelContext('channel-8');
        $this->config->method('isCartEnabled')->with('channel-8')->willReturn(true);

        $request = new Request([], [], [], [], [], [], '');

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('No product ID provided.', $data['error']);
    }

    public function testAddToCartWithInvalidJsonBody(): void
    {
        $context = $this->createSalesChannelContext('channel-9');
        $this->config->method('isCartEnabled')->with('channel-9')->willReturn(true);

        $request = new Request([], [], [], [], [], [], 'not-json');

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('No product ID provided.', $data['error']);
    }

    // --- Fail-closed variant selection (J3) ---

    public function testAddToCartRejectsAmbiguousParentWithMultipleActiveChildren(): void
    {
        $context = $this->createSalesChannelContext('channel-ambiguous');
        $this->config->method('isCartEnabled')->willReturn(true);

        $parentId = Uuid::randomHex();

        $child1Id = Uuid::randomHex();
        $child1 = $this->createMock(ProductEntity::class);
        $child1->method('getUniqueIdentifier')->willReturn($child1Id);
        $child1->method('getId')->willReturn($child1Id);
        $child1->method('getActive')->willReturn(true);

        $child2Id = Uuid::randomHex();
        $child2 = $this->createMock(ProductEntity::class);
        $child2->method('getUniqueIdentifier')->willReturn($child2Id);
        $child2->method('getId')->willReturn($child2Id);
        $child2->method('getActive')->willReturn(true);

        $parent = $this->createMock(ProductEntity::class);
        $parent->method('getChildren')->willReturn(new ProductCollection([$child1, $child2]));

        $searchResult = $this->createMock(EntitySearchResult::class);
        $searchResult->method('first')->willReturn($parent);
        $searchResult->method('getEntities')->willReturn(self::entityCollection($parent));
        $this->productRepository->method('search')->willReturn($searchResult);

        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => 'product-' . $parentId]));

        $response = $this->controller->addToCart($request, $context);

        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Please select a product variation.', $data['error']);
    }

    public function testAddToCartResolvesSingleActiveChildAutomatically(): void
    {
        $context = $this->createSalesChannelContext('channel-single-active');
        $this->config->method('isCartEnabled')->willReturn(true);

        $parentId = Uuid::randomHex();
        $childId = Uuid::randomHex();

        $child = $this->createMock(ProductEntity::class);
        $child->method('getUniqueIdentifier')->willReturn($childId);
        $child->method('getId')->willReturn($childId);
        $child->method('getActive')->willReturn(true);

        $inactiveChildId = Uuid::randomHex();
        $inactiveChild = $this->createMock(ProductEntity::class);
        $inactiveChild->method('getUniqueIdentifier')->willReturn($inactiveChildId);
        $inactiveChild->method('getId')->willReturn($inactiveChildId);
        $inactiveChild->method('getActive')->willReturn(false);

        $parent = $this->createMock(ProductEntity::class);
        $parent->method('getChildren')->willReturn(new ProductCollection([$inactiveChild, $child]));

        $searchResult = $this->createMock(EntitySearchResult::class);
        $searchResult->method('first')->willReturn($parent);
        $searchResult->method('getEntities')->willReturn(self::entityCollection($parent));
        $this->productRepository->method('search')->willReturn($searchResult);

        $this->lineItemFactory->method('create')->willThrowException(new \RuntimeException('stop before cart service'));

        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => 'product-' . $parentId]));

        $response = $this->controller->addToCart($request, $context);

        // Reaches the line-item creation step (rather than the ambiguous-
        // variation error) — confirms the single active child was resolved.
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame('Failed to add item to cart.', $data['error']);
    }

    /**
     * The shop's own button uses the product ID as the line ID. With any other
     * ID the shopper gets two lines of the same product.
     */
    public function testAddToCartUsesTheLineOfTheShopsOwnButton(): void
    {
        $productId = Uuid::randomHex();
        $cart = $this->shopCart(new LineItem($productId, 'product', $productId, 1));
        $data = $this->cartCall('addToCart', $productId, 2);

        $this->assertTrue($data['success']);
        $this->assertSame([$productId => 3], $this->quantities($cart));
    }

    /**
     * Carts filled by 1.6.0 are still open during the update: the chat's line
     * has a random ID there and the shop's button made a second one.
     */
    public function testUpdateAndRemoveCoverTheLinesOfTheOldVersion(): void
    {
        $productId = Uuid::randomHex();
        $cart = $this->shopCart(
            (new LineItem('chat-1-6-0', 'product', $productId, 1))->setRemovable(true)->setPayload(['productNumber' => 'A', 'options' => []]),
            (new LineItem($productId, 'product', $productId, 1))->setRemovable(true),
        );

        $this->assertTrue($this->cartCall('updateCart', $productId, 3)['success']);
        $this->assertSame([$productId => 3], $this->quantities($cart));

        $this->assertTrue($this->cartCall('removeFromCart', $productId)['success']);
        $this->assertSame([], $this->quantities($cart));
    }

    public function testUpdateAndRemoveLeaveLinesOfOtherPluginsAlone(): void
    {
        $productId = Uuid::randomHex();
        $set = (new LineItem('set', 'product', $productId, 1))->setRemovable(true);
        $set->addChild(new LineItem('part', 'product', Uuid::randomHex(), 1));
        $cart = $this->shopCart(
            (new LineItem('engraved', 'product', $productId, 1))->setRemovable(true)->setPayload(['productNumber' => 'A', 'engraving' => 'Hello']),
            (new LineItem('custom', 'customized-products', $productId, 1))->setRemovable(true),
            (new LineItem('discount', 'promotion', $productId, 1))->setRemovable(true),
            new LineItem('gift', 'product', $productId, 1),
            $set,
        );
        $before = $this->quantities($cart);

        $this->assertSame('Item not found in cart.', $this->cartCall('updateCart', $productId, 3)['error']);
        $this->assertSame('Item not found in cart.', $this->cartCall('removeFromCart', $productId)['error']);
        $this->assertSame($before, $this->quantities($cart));
    }

    /**
     * Shopware does not refuse an amount above the stock or the maximum, or
     * between two pack sizes: it takes the nearest one. The chat must not
     * answer "done" to that, and the shopper keeps what was in the cart.
     */
    #[DataProvider('amountsTheShopChanges')]
    public function testARefusedAmountLeavesTheOldOneInPlace(int $limit, int $step, int $wanted): void
    {
        $productId = Uuid::randomHex();
        $cart = $this->shopCart(new LineItem($productId, 'product', $productId, 6));
        $this->limit = $limit;
        $this->step = $step;

        foreach (['updateCart' => $wanted, 'addToCart' => $wanted - 6] as $action => $quantity) {
            $data = $this->cartCall($action, $productId, $quantity);

            $this->assertSame('The product is not available in this quantity.', $data['error']);
            $this->assertSame([$productId => 6], $this->quantities($cart));
        }
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function amountsTheShopChanges(): array
    {
        return ['above the stock' => [10, 1, 50], 'above the maximum' => [100, 1, 150], 'between two packs' => [100, 6, 10]];
    }

    /**
     * Chats of today send "make it 50" as a remove and an add. The add finds an
     * empty cart, and undoing it would take the product away from the shopper.
     */
    public function testRemoveThenAddAboveTheStockKeepsWhatTheShopPutIn(): void
    {
        $productId = Uuid::randomHex();
        $cart = $this->shopCart((new LineItem($productId, 'product', $productId, 5))->setRemovable(true));
        $this->limit = 10;

        $this->assertTrue($this->cartCall('removeFromCart', $productId)['success']);
        $this->assertTrue($this->cartCall('addToCart', $productId, 50)['success']);

        $this->assertSame([$productId => 10], $this->quantities($cart));
    }

    private function shopCart(LineItem ...$lineItems): Cart
    {
        $cart = new Cart('token');
        $cart->setLineItems(new LineItemCollection($lineItems));

        $this->config->method('isCartEnabled')->willReturn(true);
        $searchResult = $this->createMock(EntitySearchResult::class);
        $searchResult->method('getEntities')->willReturn(self::entityCollection());
        $this->productRepository->method('search')->willReturn($searchResult);

        $limit = function (string $id) use ($cart): Cart {
            $lineItem = $cart->get($id);
            if ($lineItem !== null) {
                $quantity = min($lineItem->getQuantity(), $this->limit);
                $lineItem->setQuantity($quantity - $quantity % $this->step);
            }

            return $cart;
        };
        $this->lineItemFactory->method('create')
            ->willReturnCallback(fn (array $data) => (new LineItem($data['id'] ?? Uuid::randomHex(), $data['type'], $data['referencedId'], $data['quantity']))->setStackable(true)->setRemovable(true));
        $this->cartService->method('getCart')->willReturn($cart);
        $this->cartService->method('add')->willReturnCallback(function (Cart $cart, LineItem $lineItem) use ($limit) {
            $old = $cart->get($lineItem->getId());
            $old !== null ? $old->setStackable(true)->setQuantity($old->getQuantity() + $lineItem->getQuantity()) : $cart->add($lineItem);

            return $limit($lineItem->getId());
        });
        $this->cartService->method('changeQuantity')->willReturnCallback(function (Cart $cart, string $id, int $quantity) use ($limit) {
            $cart->get($id)?->setStackable(true)->setQuantity($quantity);

            return $limit($id);
        });
        $removeItems = function (Cart $cart, array|string $ids) {
            foreach ((array) $ids as $id) {
                $cart->getLineItems()->remove($id);
            }

            return $cart;
        };
        $this->cartService->method('remove')->willReturnCallback($removeItems);
        $this->cartService->method('removeItems')->willReturnCallback($removeItems);

        return $cart;
    }

    /**
     * @return array<string, mixed>
     */
    private function cartCall(string $action, string $productId, ?int $quantity = null): array
    {
        $request = new Request([], [], [], [], [], [], json_encode(['product_id' => 'product-' . $productId, 'quantity' => $quantity]));

        return json_decode($this->controller->$action($request, $this->createSalesChannelContext('sc-1'))->getContent(), true);
    }

    /**
     * @return array<string, int>
     */
    private function quantities(Cart $cart): array
    {
        return array_map(fn (LineItem $lineItem) => $lineItem->getQuantity(), $cart->getLineItems()->getElements());
    }

    /**
     * @return SalesChannelContext&MockObject
     */
    private function createSalesChannelContext(string $salesChannelId): SalesChannelContext&MockObject
    {
        $context = $this->createMock(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn($salesChannelId);

        return $context;
    }
}
