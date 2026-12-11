<?php

declare(strict_types=1);

namespace Emporiqa\ShopwarePlugin\Tests\Service;

use Doctrine\DBAL\Connection;
use Emporiqa\ShopwarePlugin\Service\ChannelResolverInterface;
use Emporiqa\ShopwarePlugin\Service\ConfigServiceInterface;
use Emporiqa\ShopwarePlugin\Service\CustomerInfoService;
use Emporiqa\ShopwarePlugin\Service\OrdersByEmailService;
use Emporiqa\ShopwarePlugin\Service\OrderStatusService;
use Emporiqa\ShopwarePlugin\Service\SyncServiceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Order\Aggregate\OrderCustomer\OrderCustomerEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderDelivery\OrderDeliveryCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionCollection;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Pricing\CashRoundingConfig;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\Currency\CurrencyEntity;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateEntity;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * The repository here applies the service's own criteria to in-memory orders
 * and compares emails as MySQL's utf8mb4_unicode_ci does (case, accents and
 * trailing spaces aside), so what is checked is what the shop would answer,
 * including rows the database calls equal that Order status refuses.
 */
class OrdersByEmailServiceTest extends TestCase
{
    private const STORE = 'st_1';
    private const ANNA = '0190aaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const BEN = '0190bbbbbbbbbbbbbbbbbbbbbbbbbbbb';
    private const EN = '2fbb5fe2e29a4d70aa5854ce7ce3e20b';
    private const NOW = '2026-12-11 15:00:00';

    /** @var list<OrderEntity> */
    private array $orders = [];

    /** @var list<Criteria> */
    private array $searches = [];

    private OrdersByEmailService $service;

    protected function setUp(): void
    {
        $config = $this->createMock(ConfigServiceInterface::class);
        $config->method('getEnabledSalesChannels')->willReturn([]);
        $config->method('getStoreId')->willReturnCallback(fn (?string $id) => $id === 'sc-other-store' ? 'st_2' : self::STORE);
        $resolver = $this->createMock(ChannelResolverInterface::class);
        $resolver->method('getMapping')->willReturn(['sc-1' => 'storefront', 'sc-b2b' => 'b2b', 'sc-other-store' => 'other']);
        $repository = $this->repository();

        $orderStatus = new OrderStatusService($repository, $config, $resolver, $this->createMock(EventDispatcherInterface::class));
        $customerInfo = new CustomerInfoService(
            $this->createMock(EntityRepository::class),
            $repository,
            $config,
            $this->createMock(SyncServiceInterface::class),
            $this->createMock(EventDispatcherInterface::class),
            $this->translations(),
        );
        $this->service = new OrdersByEmailService($repository, $orderStatus, $customerInfo);
    }

    public function testGuestAndAccountOrdersAreListedNewestFirst(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00', customerId: null);
        $this->orders[] = $this->order('10002', '2026-11-01 09:00:00', customerId: self::ANNA);

        $result = $this->handle();

        $this->assertSame('found', $result['status']);
        $this->assertSame(['10002', '10001'], array_column($result['data']['orders'], 'order_number'));
    }

    public function testAnotherCustomersOrdersAreNeverListed(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00');
        $this->orders[] = $this->order('10002', '2026-10-02 09:00:00', email: 'ben@example.com', customerId: self::BEN);
        // Ben's account, but the order was placed with Anna's address: Order status opens it with hers.
        $this->orders[] = $this->order('10003', '2026-10-03 09:00:00', customerId: self::BEN);

        $this->assertSame(['10003', '10001'], array_column($this->handle()['data']['orders'], 'order_number'));
        $this->assertSame(['10002'], array_column($this->handle(['email' => 'ben@example.com'])['data']['orders'], 'order_number'));
    }

    public function testTheEmailMatchesCaseAsideButNeverPartly(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00', email: 'Anna@Example.COM');
        $this->orders[] = $this->order('10002', '2026-10-02 09:00:00', email: 'joanna@example.com');
        $this->orders[] = $this->order('10003', '2026-10-03 09:00:00', email: 'anna@example.com.au');

        $this->assertSame(['10001'], array_column($this->handle()['data']['orders'], 'order_number'));
    }

    /**
     * `%` and `_` are characters of an address, not wildcards: the filter is
     * an equality, never LIKE or contains.
     */
    public function testAPercentSignMatchesNothing(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00', email: 'anna@x.com');
        $this->orders[] = $this->order('10002', '2026-10-01 09:00:00', email: 'a@x.com');

        $this->assertSame(['status' => 'not_found'], $this->handle(['email' => 'a%@x.com']));
        $this->assertSame(['status' => 'not_found'], $this->handle(['email' => 'a_@x.com']));

        $email = array_values(array_filter($this->searches[0]->getFilters(), fn ($f) => $f instanceof EqualsFilter && $f->getField() === 'orderCustomer.email'));
        $this->assertCount(1, $email);
        $this->assertSame('a%@x.com', $email[0]->getValue());
    }

    /**
     * MySQL's collation calls "anna@exämple.com" equal to the address; Order
     * status does not open it, so it is dropped, and such rows do not push a
     * real order out of the answer.
     */
    public function testRowsOnlyTheCollationCallsEqualAreDropped(): void
    {
        for ($i = 1; $i <= 12; ++$i) {
            $this->orders[] = $this->order((string) (20000 + $i), \sprintf('2026-11-%02d 09:00:00', $i + 10), email: 'anna@exämple.com');
        }
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00');

        $this->assertSame(['10001'], array_column($this->handle()['data']['orders'], 'order_number'));
    }

    /**
     * Order status trims the order's email, so an order saved with a trailing
     * space opens there and is listed here.
     */
    public function testAnOrderEmailWithATrailingSpaceIsListedAsOrderStatusOpensIt(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00', email: 'anna@example.com ');

        $this->assertSame(['10001'], array_column($this->handle()['data']['orders'], 'order_number'));
    }

    /**
     * Order status refuses such a number, so the team could not open it.
     */
    public function testAnOrderNumberOrderStatusRefusesIsNotListed(): void
    {
        $this->orders[] = $this->order('10 01', '2026-10-01 09:00:00');
        $this->orders[] = $this->order('10002', '2026-10-02 09:00:00');

        $this->assertSame(['10002'], array_column($this->handle()['data']['orders'], 'order_number'));
    }

    public function testOnlyTheSalesChannelsOrderStatusSearchesForTheSigningStore(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00', salesChannelId: 'sc-1');
        $this->orders[] = $this->order('20001', '2026-10-02 09:00:00', salesChannelId: 'sc-b2b');
        $this->orders[] = $this->order('30001', '2026-10-03 09:00:00', salesChannelId: 'sc-other-store');
        $this->orders[] = $this->order('40001', '2026-10-04 09:00:00', salesChannelId: 'sc-headless');

        $this->assertSame(['20001', '10001'], array_column($this->handle()['data']['orders'], 'order_number'));
        $this->assertSame(['30001'], array_column($this->handle([], 'st_2')['data']['orders'], 'order_number'));
    }

    public function testAStoreWithoutSalesChannelsAnswersNotFoundWithoutALookup(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00');

        $this->assertSame(['status' => 'not_found'], $this->handle([], 'st_unknown'));
        $this->assertSame([], $this->searches);
    }

    public function testNothingButTheContractFieldsAndNeverTheEmail(): void
    {
        $this->orders[] = $this->order('10001', '2026-10-01 09:00:00', total: 1234.567, currency: 'CHF');

        $result = $this->handle();

        $this->assertSame(['orders'], array_keys($result['data']));
        $this->assertSame([
            'order_number' => '10001',
            'placed_at' => '2026-10-01T09:00:00+00:00',
            'status_code' => 'pending',
            'status_label' => 'Open',
            'total' => 1234.57,
            'currency' => 'CHF',
        ], $result['data']['orders'][0]);
        $this->assertStringNotContainsString('anna', (string) json_encode($result));
    }

    // --- limit ---

    /**
     * @return iterable<string, array{0: mixed, 1: int}>
     */
    public static function limits(): iterable
    {
        yield 'absent' => [null, 10];
        yield 'zero' => [0, 1];
        yield 'negative' => [-5, 1];
        yield 'three' => [3, 3];
        yield 'too many' => [50, 10];
        yield 'numeric string' => ['4', 4];
    }

    #[DataProvider('limits')]
    public function testTheLimitIsClampedToOneToTen(mixed $limit, int $expected): void
    {
        for ($i = 1; $i <= 12; ++$i) {
            $this->orders[] = $this->order((string) (10000 + $i), \sprintf('2026-11-%02d 09:00:00', $i));
        }
        $payload = $this->payload();
        if ($limit === null) {
            unset($payload['limit']);
        } else {
            $payload['limit'] = $limit;
        }

        $orders = $this->service->handle($payload, Context::createDefaultContext(), self::STORE, new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')))['data']['orders'];

        $this->assertCount($expected, $orders);
        $this->assertSame('10012', $orders[0]['order_number']);
    }

    public function testALimitThatIsNotAWholeNumberIsInvalid(): void
    {
        foreach (['ten', 2.5, true, []] as $limit) {
            $this->assertSame(['status' => 'rejected', 'message_code' => 'invalid_field'], $this->handle(['limit' => $limit]));
        }
        $this->assertSame([], $this->searches);
    }

    // --- placed_after ---

    public function testPlacedAfterIsInclusive(): void
    {
        $this->orders[] = $this->order('10001', '2026-09-30 23:59:59');
        $this->orders[] = $this->order('10002', '2026-10-01 00:00:00');

        $this->assertSame(['10002'], array_column($this->handle(['placed_after' => '2026-10-01'])['data']['orders'], 'order_number'));
    }

    /**
     * A date further back than two years is read as today two years ago (UTC).
     */
    public function testPlacedAfterIsNeverMoreThanTwoYearsBack(): void
    {
        $this->orders[] = $this->order('10001', '2024-12-10 23:59:59');
        $this->orders[] = $this->order('10002', '2024-12-11 00:00:00');

        $this->assertSame(['10002'], array_column($this->handle(['placed_after' => '2015-01-01'])['data']['orders'], 'order_number'));
    }

    public function testTwoYearsBeforeTheTwentyNinthOfFebruaryIsTheTwentyEighth(): void
    {
        $this->orders[] = $this->order('10001', '2026-02-27 23:00:00');
        $this->orders[] = $this->order('10002', '2026-02-28 01:00:00');

        $result = $this->service->handle($this->payload(['placed_after' => '2000-01-01']), Context::createDefaultContext(), self::STORE, new \DateTimeImmutable('2028-02-29 12:00:00', new \DateTimeZone('UTC')));

        $this->assertSame(['10002'], array_column($result['data']['orders'], 'order_number'));
    }

    public function testAFutureDateIsNotFoundWithoutALookup(): void
    {
        $this->orders[] = $this->order('10001', '2026-12-11 08:00:00');

        $this->assertSame(['status' => 'not_found'], $this->handle(['placed_after' => '2026-12-12']));
        $this->assertSame([], $this->searches);
        // Today, in UTC, is not the future.
        $this->assertSame('found', $this->handle(['placed_after' => '2026-12-11'])['status']);
    }

    // --- rejected before the lookup ---

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function rejected(): iterable
    {
        yield 'no email' => [['email' => null], 'missing_field'];
        yield 'blank email' => [['email' => '  '], 'missing_field'];
        yield 'no date' => [['placed_after' => null], 'missing_field'];
        yield 'not an email' => [['email' => 'anna'], 'invalid_field'];
        yield 'email not a string' => [['email' => ['anna@example.com']], 'invalid_field'];
        yield 'email too long' => [['email' => str_repeat('a', 64) . '@' . str_repeat('b', 186) . '.com'], 'invalid_field'];
        yield 'date not a date' => [['placed_after' => '2026-02-30'], 'invalid_field'];
        yield 'date with time' => [['placed_after' => '2026-01-01T00:00:00'], 'invalid_field'];
    }

    /**
     * @param array<string, mixed> $override
     */
    #[DataProvider('rejected')]
    public function testMissingOrMalformedFieldsAreRejectedBeforeAnyLookup(array $override, string $code): void
    {
        $payload = $this->payload($override);
        $payload = array_filter($payload, static fn (mixed $value): bool => $value !== null);

        $this->assertSame(
            ['status' => 'rejected', 'message_code' => $code],
            $this->service->handle($payload, Context::createDefaultContext(), self::STORE, new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC'))),
        );
        $this->assertSame([], $this->searches);
    }

    public function testNoOrdersIsNotFound(): void
    {
        $this->assertSame(['status' => 'not_found'], $this->handle());
    }

    /**
     * Bounded: one query, at most MAX_CANDIDATES rows, sorted newest first.
     */
    public function testTheQueryIsBounded(): void
    {
        $this->handle();

        $this->assertCount(1, $this->searches);
        $this->assertSame(OrdersByEmailService::MAX_CANDIDATES, $this->searches[0]->getLimit());
        $this->assertSame('orderDateTime', $this->searches[0]->getSorting()[0]->getField());
        $this->assertSame(Criteria::TOTAL_COUNT_MODE_NONE, $this->searches[0]->getTotalCountMode());
    }

    // --- helpers ---

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private function handle(array $override = [], string $storeId = self::STORE): array
    {
        return $this->service->handle($this->payload($override), Context::createDefaultContext(), $storeId, new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')));
    }

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'rule' => 'orders_by_email',
            'request_id' => 'r-1',
            'email' => 'anna@example.com',
            'limit' => 10,
            'placed_after' => '2024-12-11',
        ], $override);
    }

    private function order(
        string $number,
        string $placedAt,
        string $email = 'anna@example.com',
        ?string $customerId = self::ANNA,
        string $salesChannelId = 'sc-1',
        float $total = 49.9,
        string $currency = 'EUR',
    ): OrderEntity {
        $orderCustomer = new OrderCustomerEntity();
        $orderCustomer->setId('oc-' . $number);
        $orderCustomer->setEmail($email);
        if ($customerId !== null) {
            $orderCustomer->setCustomerId($customerId);
        }

        $currencyEntity = new CurrencyEntity();
        $currencyEntity->setId('cur-' . $currency);
        $currencyEntity->setIsoCode($currency);

        $state = new StateMachineStateEntity();
        $state->setId(md5('state-open'));
        $state->setTechnicalName('open');
        $state->setName('Open');

        $order = new OrderEntity();
        $order->setId('order-' . $number . '-' . $salesChannelId);
        $order->setOrderNumber($number);
        $order->setOrderDateTime(new \DateTimeImmutable($placedAt, new \DateTimeZone('UTC')));
        $order->setCreatedAt(new \DateTimeImmutable($placedAt, new \DateTimeZone('UTC')));
        $order->setSalesChannelId($salesChannelId);
        $order->setLanguageId(self::EN);
        $order->setOrderCustomer($orderCustomer);
        $order->setAmountTotal($total);
        $order->setCurrency($currencyEntity);
        $order->setItemRounding(new CashRoundingConfig(2, 0.01, true));
        $order->setStateMachineState($state);
        $order->setTransactions(new OrderTransactionCollection([]));
        $order->setDeliveries(new OrderDeliveryCollection([]));

        return $order;
    }

    private function translations(): Connection
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchAllAssociative')->willReturnCallback(fn (string $sql, array $params): array => array_map(
            static fn (string $bytes): array => ['state' => bin2hex($bytes), 'language' => self::EN, 'name' => 'Open'],
            $params['ids'],
        ));

        return $connection;
    }

    private function repository(): EntityRepository
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('search')->willReturnCallback(function (Criteria $criteria) {
            $this->searches[] = $criteria;
            $matches = array_values(array_filter($this->orders, function (OrderEntity $order) use ($criteria): bool {
                foreach ($criteria->getFilters() as $filter) {
                    $ok = match (true) {
                        $filter instanceof EqualsFilter && $filter->getField() === 'orderCustomer.email' => self::collationEquals((string) $order->getOrderCustomer()?->getEmail(), (string) $filter->getValue()),
                        $filter instanceof EqualsAnyFilter && $filter->getField() === 'salesChannelId' => \in_array($order->getSalesChannelId(), $filter->getValue(), true),
                        $filter instanceof RangeFilter && $filter->getField() === 'orderDateTime' => $order->getOrderDateTime()->format('Y-m-d H:i:s.v') >= $filter->getParameter(RangeFilter::GTE),
                        default => throw new \LogicException('Filter not modelled in this test: ' . $filter::class . ' ' . $filter->getFields()[0]),
                    };
                    if (!$ok) {
                        return false;
                    }
                }

                return true;
            }));
            usort($matches, function (OrderEntity $a, OrderEntity $b) use ($criteria): int {
                foreach ($criteria->getSorting() as $sorting) {
                    $getter = 'get' . ucfirst($sorting->getField());
                    $cmp = $a->$getter() <=> $b->$getter();
                    if ($cmp !== 0) {
                        return $sorting->getDirection() === FieldSorting::DESCENDING ? -$cmp : $cmp;
                    }
                }

                return 0;
            });
            if ($criteria->getLimit() !== null) {
                $matches = \array_slice($matches, 0, $criteria->getLimit());
            }

            $result = $this->createMock(EntitySearchResult::class);
            $result->method('getEntities')->willReturn(new OrderCollection($matches));

            return $result;
        });

        return $repository;
    }

    /**
     * utf8mb4_unicode_ci: case and accents aside, trailing spaces ignored.
     */
    private static function collationEquals(string $a, string $b): bool
    {
        $fold = static fn (string $value): string => mb_strtolower(rtrim(strtr($value, ['ä' => 'a', 'Ä' => 'a', 'é' => 'e'])));

        return $fold($a) === $fold($b);
    }
}
