<?php

declare(strict_types=1);

namespace HiEvents\Repository\Eloquent;

use Carbon\Carbon;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Generated\OrderDomainObjectAbstract;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\OrderItemDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\DomainObjects\Status\OrderPaymentStatus;
use HiEvents\DomainObjects\Status\OrderRefundStatus;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\Http\DTO\QueryParamsDTO;
use HiEvents\Models\Order;
use HiEvents\Models\OrderItem;
use HiEvents\Repository\DTO\AffiliateSalesSummaryDTO;
use HiEvents\Repository\DTO\RecentTicketSalesDTO;
use HiEvents\Repository\Eloquent\Value\Relationship;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\AccountDomainObject;

/**
 * @extends BaseRepository<OrderDomainObject>
 */
class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function findByEventId(int $eventId, QueryParamsDTO $params): LengthAwarePaginator
    {
        $where = [
            [OrderDomainObjectAbstract::EVENT_ID, '=', $eventId],
            [OrderDomainObjectAbstract::STATUS, '!=', OrderStatus::RESERVED->name],
            [OrderDomainObjectAbstract::STATUS, '!=', OrderStatus::ABANDONED->name],
        ];

        if ($params->query) {
            $where[] = static function (Builder $builder) use ($params) {
                $builder
                    ->where(
                        DB::raw(
                            sprintf(
                                "(%s||' '||%s)",
                                OrderDomainObjectAbstract::FIRST_NAME,
                                OrderDomainObjectAbstract::LAST_NAME
                            )
                        ), 'ilike', '%' . $params->query . '%')
                    ->orWhere(OrderDomainObjectAbstract::LAST_NAME, 'ilike', '%' . $params->query . '%')
                    ->orWhere(OrderDomainObjectAbstract::PUBLIC_ID, 'ilike', '%' . $params->query . '%')
                    ->orWhere(OrderDomainObjectAbstract::EMAIL, 'ilike', '%' . $params->query . '%');
            };
        }

        if (!empty($params->filter_fields)) {
            $this->applyFilterFields($params, OrderDomainObject::getAllowedFilterFields());

            $displayStatuses = $this->displayStatusesFilter($params);
            if ($displayStatuses !== []) {
                $where[] = static fn(Builder $builder) => self::whereDisplayStatusIn($builder, $displayStatuses);
            }

            $productIds = $this->productIdsFilter($params);
            if ($productIds !== []) {
                $where[] = static fn(Builder $builder) => self::whereHasProduct($builder, $productIds, 'orders.id');
            }
        }

        $this->model = $this->model->orderBy(
            column: $this->validateSortColumn($params->sort_by, OrderDomainObject::class),
            direction: $this->validateSortDirection($params->sort_direction, OrderDomainObject::class),
        );

        return $this->paginateWhere(
            where: $where,
            limit: $params->per_page,
            page: $params->page,
        );
    }

    /**
     * The « Statut » filter of the event's Commandes page: several of Complétée, En attente,
     * Remboursée and Annulée at once (filter_fields[display_status][in]). A refunded order counts as
     * Remboursée whatever its status; the others are the orders with that status and no refund.
     *
     * @return string[]
     */
    private function displayStatusesFilter(QueryParamsDTO $params): array
    {
        return $params->filter_fields
            ?->filter(static fn($field) => $field->field === 'display_status')
            ->flatMap(static fn($field) => explode(',', (string)$field->value))
            ->map(static fn($status) => trim($status))
            ->intersect(['COMPLETED', 'AWAITING_OFFLINE_PAYMENT', 'REFUNDED', 'CANCELLED'])
            ->unique()
            ->values()
            ->all() ?? [];
    }

    /**
     * The « Billets » filter of the event's Commandes page: the orders holding one of these
     * products (filter_fields[product_id][in]).
     *
     * @return int[]
     */
    private function productIdsFilter(QueryParamsDTO $params): array
    {
        return $params->filter_fields
            ?->filter(static fn($field) => $field->field === 'product_id')
            ->flatMap(static fn($field) => explode(',', (string)$field->value))
            ->map(static fn($id) => (int)trim($id))
            ->filter(static fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all() ?? [];
    }

    private static function whereHasProduct(Builder $builder, array $productIds, string $orderIdColumn): void
    {
        $builder->whereExists(static fn($query) => $query
            ->select(DB::raw(1))
            ->from('order_items')
            ->whereColumn('order_items.order_id', $orderIdColumn)
            ->whereIn('order_items.product_id', $productIds)
            ->whereNull('order_items.deleted_at'));
    }

    private static function whereDisplayStatusIn(Builder $builder, array $statuses, string $prefix = ''): void
    {
        foreach ($statuses as $status) {
            if ($status === 'REFUNDED') {
                $builder->orWhereNotNull($prefix . OrderDomainObjectAbstract::REFUND_STATUS);
                continue;
            }

            $builder->orWhere(static fn(Builder $query) => $query
                ->where($prefix . OrderDomainObjectAbstract::STATUS, $status)
                ->whereNull($prefix . OrderDomainObjectAbstract::REFUND_STATUS));
        }
    }

    public function findByOrganizerId(int $organizerId, int $accountId, QueryParamsDTO $params): LengthAwarePaginator
    {
        $where = [
            ['orders.status', '!=', OrderStatus::RESERVED->name],
            ['orders.status', '!=', OrderStatus::ABANDONED->name],
        ];

        if ($params->query) {
            $where[] = static function (Builder $builder) use ($params) {
                $builder
                    ->where(
                        DB::raw(
                            sprintf(
                                "(%s||' '||%s)",
                                OrderDomainObjectAbstract::FIRST_NAME,
                                OrderDomainObjectAbstract::LAST_NAME
                            )
                        ), 'ilike', '%' . $params->query . '%')
                    ->orWhere(OrderDomainObjectAbstract::LAST_NAME, 'ilike', '%' . $params->query . '%')
                    ->orWhere(OrderDomainObjectAbstract::PUBLIC_ID, 'ilike', '%' . $params->query . '%')
                    ->orWhere(OrderDomainObjectAbstract::EMAIL, 'ilike', '%' . $params->query . '%');
            };
        }

        if (!empty($params->filter_fields)) {
            // Joined with events, which has a status too: the filters name the orders' columns.
            $this->applyFilterFields($params, OrderDomainObject::getAllowedFilterFields(), 'orders');

            // The CSV of an event's Commandes page, with its « Statut » filter.
            $displayStatuses = $this->displayStatusesFilter($params);
            if ($displayStatuses !== []) {
                $where[] = static fn(Builder $builder) => self::whereDisplayStatusIn($builder, $displayStatuses, 'orders.');
            }

            $productIds = $this->productIdsFilter($params);
            if ($productIds !== []) {
                $where[] = static fn(Builder $builder) => self::whereHasProduct($builder, $productIds, 'orders.id');
            }
        }

        $this->model = $this->model
            ->select('orders.*')
            ->join('events', 'orders.event_id', '=', 'events.id')
            ->where('events.organizer_id', $organizerId)
            ->where('events.account_id', $accountId);

        $sortBy = $this->validateSortColumn($params->sort_by, OrderDomainObject::class);
        $this->model = $this->model->orderBy(
            column: 'orders.' . $sortBy,
            direction: $this->validateSortDirection($params->sort_direction, OrderDomainObject::class),
        );

        return $this->paginateWhere(
            where: $where,
            limit: $params->per_page,
            page: $params->page,
        );
    }

    public function getOrderItems(int $orderId)
    {
        return $this->handleResults(
            $this->model->find($orderId)->orderItems,
            OrderItemDomainObject::class
        );
    }

    public function getAttendees(int $orderId)
    {
        return $this->handleResults(
            $this->model->find($orderId)->attendees,
            AttendeeDomainObject::class
        );
    }

    public function addOrderItem(array $data): OrderItemDomainObject
    {
        $orderItem = $this->initModel(OrderItem::class)->create($data);

        return $this->handleSingleResult($orderItem, OrderItemDomainObject::class);
    }

    /**
     * @param string $orderShortId
     * @return OrderDomainObject|null
     */
    public function findByShortId(string $orderShortId): ?OrderDomainObject
    {
        return $this->findFirstByField('short_id', $orderShortId);
    }

    public function getDomainObject(): string
    {
        return OrderDomainObject::class;
    }

    protected function getModel(): string
    {
        return Order::class;
    }

    public function findOrdersAssociatedWithProducts(int $eventId, array $productIds, array $orderStatuses): Collection
    {
        return $this->handleResults(
            $this->model
                ->whereHas('order_items', static function (Builder $query) use ($productIds) {
                    $query->whereIn('product_id', $productIds);
                })
                ->whereIn('status', $orderStatuses)
                ->where('event_id', $eventId)
                ->get()
        );
    }

    public function countOrdersAssociatedWithProducts(int $eventId, array $productIds, array $orderStatuses): int
    {
        $count = $this->model
            ->whereHas('order_items', static function (Builder $query) use ($productIds) {
                $query->whereIn('product_id', $productIds);
            })
            ->whereIn('status', $orderStatuses)
            ->where('event_id', $eventId)
            ->count();

        $this->resetModel();

        return $count;
    }

    public function countActivePromoCodeUsage(int $promoCodeId): int
    {
        $count = $this->model
            ->where('promo_code_id', $promoCodeId)
            ->where(static function (Builder $query) {
                $query->whereIn('status', [
                    OrderStatus::COMPLETED->name,
                    OrderStatus::AWAITING_OFFLINE_PAYMENT->name,
                ])->orWhere(static function (Builder $reserved) {
                    $reserved->where('status', OrderStatus::RESERVED->name)
                        ->where('reserved_until', '>', now());
                });
            })
            ->count();

        $this->resetModel();

        return $count;
    }

    public function getAffiliateSalesSummary(int $eventId, int $affiliateId, ?int $promoCodeId): AffiliateSalesSummaryDTO
    {
        $orders = DB::table('orders')
            ->where('event_id', $eventId)
            ->where('status', OrderStatus::COMPLETED->name)
            ->whereNull('deleted_at')
            ->where(static function ($query) use ($affiliateId, $promoCodeId) {
                $query->where('affiliate_id', $affiliateId);

                if ($promoCodeId !== null) {
                    $query->orWhere('promo_code_id', $promoCodeId);
                }
            });

        $totals = (clone $orders)
            ->selectRaw('COUNT(*) AS orders_count, COALESCE(SUM(total_gross - total_refunded), 0) AS total_gross')
            ->first();

        $ticketsCount = DB::table('attendees')
            ->whereIn('order_id', (clone $orders)->select('id'))
            ->where('status', '!=', AttendeeStatus::CANCELLED->name)
            ->whereNull('deleted_at')
            ->count();

        return new AffiliateSalesSummaryDTO(
            ordersCount: (int)$totals->orders_count,
            ticketsCount: $ticketsCount,
            totalGross: round((float)$totals->total_gross, 2),
        );
    }

    public function getAllOrdersForAdmin(
        ?string $search = null,
        int $perPage = 20,
        ?string $sortBy = 'created_at',
        ?string $sortDirection = 'desc'
    ): LengthAwarePaginator {
        $this->model = $this->model
            ->select('orders.*')
            ->join('events', 'orders.event_id', '=', 'events.id')
            ->join('accounts', 'events.account_id', '=', 'accounts.id');

        if ($search) {
            $this->model = $this->model->where(function ($q) use ($search) {
                $q->where(OrderDomainObjectAbstract::EMAIL, 'ilike', '%' . $search . '%')
                    ->orWhere(OrderDomainObjectAbstract::FIRST_NAME, 'ilike', '%' . $search . '%')
                    ->orWhere(OrderDomainObjectAbstract::LAST_NAME, 'ilike', '%' . $search . '%')
                    ->orWhere(OrderDomainObjectAbstract::PUBLIC_ID, 'ilike', '%' . $search . '%')
                    ->orWhere(OrderDomainObjectAbstract::SHORT_ID, 'ilike', '%' . $search . '%');
            });
        }

        $this->model = $this->model->where('orders.status', '!=', OrderStatus::RESERVED->name)
            ->where('orders.status', '!=', OrderStatus::ABANDONED->name);

        $allowedSortColumns = ['created_at', 'total_gross', 'email', 'first_name', 'last_name'];
        $sortColumn = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortDir = in_array(strtolower($sortDirection), ['asc', 'desc']) ? $sortDirection : 'desc';

        $this->model = $this->model->orderBy('orders.' . $sortColumn, $sortDir);

        $this->loadRelation(new Relationship(EventDomainObject::class, nested: [
            new Relationship(AccountDomainObject::class, name: 'account')
        ], name: 'event'));

        return $this->paginate($perPage);
    }

    public function hasCompletedPaidOrderForAccount(int $accountId): bool
    {
        $exists = $this->model
            ->join('events', 'orders.event_id', '=', 'events.id')
            ->join('stripe_payments', 'orders.id', '=', 'stripe_payments.order_id')
            ->where('events.account_id', $accountId)
            ->where('orders.payment_status', OrderPaymentStatus::PAYMENT_RECEIVED->name)
            ->whereNotNull('stripe_payments.payment_intent_id')
            ->exists();

        $this->resetModel();

        return $exists;
    }

    public function getRecentTicketSales(array $eventIds, Carbon $since, Carbon $latestSince): Collection
    {
        return $this->db->table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.event_id', $eventIds)
            ->where('orders.status', OrderStatus::COMPLETED->name)
            ->whereRaw('orders.is_manually_created = FALSE')
            ->where('orders.created_at', '>=', $since)
            ->where(static fn($query) => $query
                ->whereNull('orders.refund_status')
                ->orWhere('orders.refund_status', '!=', OrderRefundStatus::REFUNDED->name))
            ->whereNull('orders.deleted_at')
            ->whereNull('order_items.deleted_at')
            ->where('order_items.product_type', ProductType::TICKET->name)
            ->groupBy('orders.event_id', 'order_items.product_id')
            ->select('orders.event_id', 'order_items.product_id')
            ->selectRaw('SUM(order_items.quantity) AS quantity')
            ->selectRaw('COUNT(DISTINCT LOWER(orders.email)) AS buyers')
            ->selectRaw('SUM(CASE WHEN orders.created_at >= ? THEN order_items.quantity ELSE 0 END) AS latest_quantity', [$latestSince])
            ->get()
            ->map(static fn(object $row) => new RecentTicketSalesDTO(
                event_id: (int)$row->event_id,
                product_id: (int)$row->product_id,
                quantity: (int)$row->quantity,
                buyers: (int)$row->buyers,
                latest_quantity: (int)$row->latest_quantity,
            ));
    }
}
