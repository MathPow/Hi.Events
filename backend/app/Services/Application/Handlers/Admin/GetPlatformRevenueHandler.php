<?php

namespace HiEvents\Services\Application\Handlers\Admin;

use Carbon\Carbon;
use HiEvents\DomainObjects\Enums\PaymentProviders;
use HiEvents\DomainObjects\Status\OrderApplicationFeeStatus;
use HiEvents\DomainObjects\Status\OrderPaymentStatus;
use HiEvents\DomainObjects\Status\OrderRefundStatus;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\Services\Application\Handlers\Admin\DTO\GetPlatformRevenueDTO;
use HiEvents\Services\Application\Handlers\Admin\DTO\PlatformRevenueResponseDTO;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Facades\DB;

/**
 * Ce que la plateforme gagne, separe en deux sources qui ne se recouvrent pas:
 * la commission prelevee sur les ventes et la contribution volontaire de
 * l'acheteur.
 *
 * order_application_fees.amount ne peut pas etre lu tel quel: sur Stripe il
 * vient de application_fee_amount, qui transporte la commission ET la
 * contribution (seul canal qui ramene de l'argent a la plateforme sur une
 * charge directe). La part contribution en est donc retiree, nette des frais de
 * traitement que la plateforme absorbe, pour ne garder que la commission. Les
 * licences journalieres passent par le meme canal et en sont retirees de meme.
 */
class GetPlatformRevenueHandler
{
    private const BUCKET_CURRENCY = 'currency';

    private const BUCKET_MONTH = 'month';

    private const PAID_CONTRIBUTION_FILTERS = <<<SQL
        o.deleted_at IS NULL
        AND o.status = :statusCompleted
        AND o.payment_status = :paymentStatusPaid
        AND o.platform_contribution > 0
        AND (o.refund_status IS NULL OR o.refund_status <> :refundStatusRefunded)
    SQL;

    private const ORDER_LICENCES_TOTAL = <<<SQL
        (SELECT COALESCE(SUM(oi.total_gross), 0) FROM order_items oi
            WHERE oi.order_id = o.id AND oi.product_type = 'LICENCE' AND oi.deleted_at IS NULL)
    SQL;

    public function __construct(
        private readonly ConfigRepository $config,
    )
    {
    }

    public function handle(GetPlatformRevenueDTO $dto): PlatformRevenueResponseDTO
    {
        $since = Carbon::now()->subDays($dto->days);
        $monthlySince = Carbon::now()->startOfMonth()->subMonths($dto->months - 1);

        $byCurrency = $this->buckets(self::BUCKET_CURRENCY);
        $recent = $this->buckets(self::BUCKET_CURRENCY, $since);
        $monthly = $this->buckets(self::BUCKET_MONTH, $monthlySince);

        $currencyRows = array_values($byCurrency);
        usort($currencyRows, static fn(array $a, array $b) => $b['total'] <=> $a['total']);

        $monthlyRows = array_values($monthly);
        usort($monthlyRows, static fn(array $a, array $b) => strcmp($a['bucket'], $b['bucket']));

        $topContributors = $this->getTopContributors($dto->topContributors);
        // Par defaut depuis le debut: un evenement se lit sur toute sa vente,
        // une fenetre glissante en couperait les premieres commandes.
        $byEvent = $this->getContributionsByEvent(
            $dto->breakdownDays !== null ? Carbon::now()->subDays($dto->breakdownDays) : null
        );

        return new PlatformRevenueResponseDTO(
            days: $dto->days,
            contributions_total: $this->sum($byCurrency, 'contributions'),
            commissions_total: $this->sum($byCurrency, 'commissions'),
            total: $this->sum($byCurrency, 'total'),
            contributions_orders: (int)$this->sum($byCurrency, 'contributions_orders'),
            recent_contributions_total: $this->sum($recent, 'contributions'),
            recent_commissions_total: $this->sum($recent, 'commissions'),
            recent_total: $this->sum($recent, 'total'),
            recent_contributions_orders: (int)$this->sum($recent, 'contributions_orders'),
            by_currency: array_map(static fn(array $row) => [
                'currency' => $row['bucket'],
                'contributions' => $row['contributions'],
                'contributions_orders' => $row['contributions_orders'],
                'commissions' => $row['commissions'],
                'total' => $row['total'],
            ], $currencyRows),
            monthly: array_map(static fn(array $row) => [
                'month' => $row['bucket'],
                'contributions' => $row['contributions'],
                'contributions_orders' => $row['contributions_orders'],
                'commissions' => $row['commissions'],
                'total' => $row['total'],
            ], $monthlyRows),
            top_contributors: $topContributors,
            breakdown_days: $dto->breakdownDays,
            by_organizer: $this->groupByOrganizer($byEvent),
            by_event: $byEvent,
        );
    }

    /**
     * @return array<string, array{bucket: string, contributions: float, contributions_orders: int, commissions: float, total: float}>
     */
    private function buckets(string $bucket, ?Carbon $since = null): array
    {
        $buckets = [];

        foreach ($this->getContributions($bucket, $since) as $row) {
            $key = (string)$row->bucket;

            $buckets[$key] = $this->emptyBucket($key);
            $buckets[$key]['contributions'] = round((float)$row->amount, 2);
            $buckets[$key]['contributions_orders'] = (int)$row->orders_count;
        }

        foreach ($this->getCommissions($bucket, $since) as $row) {
            $key = (string)$row->bucket;

            $buckets[$key] ??= $this->emptyBucket($key);
            $buckets[$key]['commissions'] = round((float)$row->amount, 2);
        }

        foreach ($buckets as $key => $values) {
            $buckets[$key]['total'] = round($values['contributions'] + $values['commissions'], 2);
        }

        return $buckets;
    }

    private function emptyBucket(string $key): array
    {
        return [
            'bucket' => $key,
            'contributions' => 0.0,
            'contributions_orders' => 0,
            'commissions' => 0.0,
            'total' => 0.0,
        ];
    }

    private function getContributions(string $bucket, ?Carbon $since): array
    {
        $bucketExpression = $bucket === self::BUCKET_MONTH
            ? "to_char(date_trunc('month', o.created_at), 'YYYY-MM')"
            : 'o.currency';

        $sinceCondition = $since !== null ? 'AND o.created_at >= :since' : '';
        $filters = self::PAID_CONTRIBUTION_FILTERS;

        $query = <<<SQL
            SELECT
                {$bucketExpression} AS bucket,
                COALESCE(SUM(o.platform_contribution), 0) AS amount,
                COUNT(*) AS orders_count
            FROM orders o
            WHERE {$filters}
              {$sinceCondition}
            GROUP BY 1
        SQL;

        return DB::select($query, array_filter([
            'statusCompleted' => OrderStatus::COMPLETED->name,
            'paymentStatusPaid' => OrderPaymentStatus::PAYMENT_RECEIVED->name,
            'refundStatusRefunded' => OrderRefundStatus::REFUNDED->name,
            'since' => $since,
        ], static fn($value) => $value !== null));
    }

    private function getCommissions(string $bucket, ?Carbon $since): array
    {
        $bucketExpression = $bucket === self::BUCKET_MONTH
            ? "to_char(date_trunc('month', f.created_at), 'YYYY-MM')"
            : 'f.currency';

        $sinceCondition = $since !== null ? 'AND f.created_at >= :since' : '';
        $licences = self::ORDER_LICENCES_TOTAL;

        $query = <<<SQL
            SELECT
                {$bucketExpression} AS bucket,
                COALESCE(SUM(
                    GREATEST(
                        f.amount - CASE
                            WHEN f.payment_method = :stripe
                                THEN (COALESCE(o.platform_contribution, 0) + {$licences}) * :contributionRetention
                            ELSE 0
                        END,
                        0
                    )
                ), 0) AS amount
            FROM order_application_fees f
            INNER JOIN orders o ON o.id = f.order_id AND o.deleted_at IS NULL
            WHERE f.deleted_at IS NULL
              AND f.status = :feeStatusPaid
              AND (o.refund_status IS NULL OR o.refund_status <> :refundStatusRefunded)
              {$sinceCondition}
            GROUP BY 1
        SQL;

        return DB::select($query, array_filter([
            'stripe' => PaymentProviders::STRIPE->value,
            'contributionRetention' => $this->contributionRetentionRate(),
            'feeStatusPaid' => OrderApplicationFeeStatus::PAID->value,
            'refundStatusRefunded' => OrderRefundStatus::REFUNDED->name,
            'since' => $since,
        ], static fn($value) => $value !== null));
    }

    /**
     * Les plus gros contributeurs, regroupes par acheteur: une meme personne
     * peut avoir donne sur plusieurs commandes.
     */
    private function getTopContributors(int $limit): array
    {
        $filters = self::PAID_CONTRIBUTION_FILTERS;

        $query = <<<SQL
            SELECT
                lower(o.email) AS email,
                (array_agg(o.first_name ORDER BY o.created_at DESC))[1] AS first_name,
                (array_agg(o.last_name ORDER BY o.created_at DESC))[1] AS last_name,
                o.currency AS currency,
                SUM(o.platform_contribution) AS amount,
                COUNT(*) AS orders_count,
                MAX(o.created_at) AS last_contribution_at
            FROM orders o
            WHERE {$filters}
            GROUP BY lower(o.email), o.currency
            ORDER BY amount DESC
            LIMIT :limit
        SQL;

        $rows = DB::select($query, [
            'statusCompleted' => OrderStatus::COMPLETED->name,
            'paymentStatusPaid' => OrderPaymentStatus::PAYMENT_RECEIVED->name,
            'refundStatusRefunded' => OrderRefundStatus::REFUNDED->name,
            'limit' => $limit,
        ]);

        return array_map(static fn($row) => [
            'email' => $row->email,
            'first_name' => $row->first_name,
            'last_name' => $row->last_name,
            'currency' => $row->currency,
            'amount' => round((float)$row->amount, 2),
            'orders_count' => (int)$row->orders_count,
            'last_contribution_at' => $row->last_contribution_at,
        ], $rows);
    }

    /**
     * Taux de participation par evenement sur la periode: commandes payees,
     * commandes avec contribution, et part de chaque evenement dans le total de
     * sa devise. Les commandes gratuites sont exclues du denominateur, le champ
     * de contribution n'y est jamais propose.
     */
    private function getContributionsByEvent(?Carbon $since): array
    {
        $sinceCondition = $since !== null ? 'AND o.created_at >= :since' : '';

        $query = <<<SQL
            SELECT
                e.id AS event_id,
                e.title AS event_title,
                org.id AS organizer_id,
                org.name AS organizer_name,
                o.currency AS currency,
                COUNT(*) AS paid_orders,
                COUNT(*) FILTER (WHERE o.platform_contribution > 0) AS contributions_orders,
                COALESCE(SUM(o.platform_contribution), 0) AS contributions
            FROM orders o
            INNER JOIN events e ON e.id = o.event_id
            INNER JOIN organizers org ON org.id = e.organizer_id
            WHERE o.deleted_at IS NULL
              AND o.status = :statusCompleted
              AND o.payment_status = :paymentStatusPaid
              AND o.total_gross > 0
              AND (o.refund_status IS NULL OR o.refund_status <> :refundStatusRefunded)
              {$sinceCondition}
            GROUP BY e.id, e.title, org.id, org.name, o.currency
        SQL;

        $commissions = $this->getCommissionsByEvent($since);

        $rows = array_map(static fn($row) => [
            'event_id' => (int)$row->event_id,
            'event_title' => $row->event_title,
            'organizer_id' => (int)$row->organizer_id,
            'organizer_name' => $row->organizer_name,
            'currency' => $row->currency,
            'paid_orders' => (int)$row->paid_orders,
            'contributions_orders' => (int)$row->contributions_orders,
            'contributions' => round((float)$row->contributions, 2),
            'commissions' => $commissions[$row->event_id . '-' . $row->currency] ?? 0.0,
        ], DB::select($query, array_filter([
            'statusCompleted' => OrderStatus::COMPLETED->name,
            'paymentStatusPaid' => OrderPaymentStatus::PAYMENT_RECEIVED->name,
            'refundStatusRefunded' => OrderRefundStatus::REFUNDED->name,
            'since' => $since,
        ], static fn($value) => $value !== null)));

        return $this->withPercentages($rows);
    }

    /**
     * Meme calcul que getCommissions (part contribution retiree des frais
     * Stripe), ventile par evenement.
     *
     * @return array<string, float> indexe par "event_id-devise"
     */
    private function getCommissionsByEvent(?Carbon $since): array
    {
        $sinceCondition = $since !== null ? 'AND f.created_at >= :since' : '';
        $licences = self::ORDER_LICENCES_TOTAL;

        $query = <<<SQL
            SELECT
                o.event_id AS event_id,
                f.currency AS currency,
                COALESCE(SUM(
                    GREATEST(
                        f.amount - CASE
                            WHEN f.payment_method = :stripe
                                THEN (COALESCE(o.platform_contribution, 0) + {$licences}) * :contributionRetention
                            ELSE 0
                        END,
                        0
                    )
                ), 0) AS amount
            FROM order_application_fees f
            INNER JOIN orders o ON o.id = f.order_id AND o.deleted_at IS NULL
            WHERE f.deleted_at IS NULL
              AND f.status = :feeStatusPaid
              AND (o.refund_status IS NULL OR o.refund_status <> :refundStatusRefunded)
              {$sinceCondition}
            GROUP BY o.event_id, f.currency
        SQL;

        $commissions = [];
        foreach (DB::select($query, array_filter([
            'stripe' => PaymentProviders::STRIPE->value,
            'contributionRetention' => $this->contributionRetentionRate(),
            'feeStatusPaid' => OrderApplicationFeeStatus::PAID->value,
            'refundStatusRefunded' => OrderRefundStatus::REFUNDED->name,
            'since' => $since,
        ], static fn($value) => $value !== null)) as $row) {
            $commissions[$row->event_id . '-' . $row->currency] = round((float)$row->amount, 2);
        }

        return $commissions;
    }

    private function groupByOrganizer(array $eventRows): array
    {
        $organizers = [];

        foreach ($eventRows as $row) {
            $key = $row['organizer_id'] . '-' . $row['currency'];
            $organizers[$key] ??= [
                'organizer_id' => $row['organizer_id'],
                'organizer_name' => $row['organizer_name'],
                'currency' => $row['currency'],
                'events_count' => 0,
                'paid_orders' => 0,
                'contributions_orders' => 0,
                'contributions' => 0.0,
                'commissions' => 0.0,
            ];
            $organizers[$key]['events_count']++;
            $organizers[$key]['commissions'] = round($organizers[$key]['commissions'] + $row['commissions'], 2);
            $organizers[$key]['paid_orders'] += $row['paid_orders'];
            $organizers[$key]['contributions_orders'] += $row['contributions_orders'];
            $organizers[$key]['contributions'] = round($organizers[$key]['contributions'] + $row['contributions'], 2);
        }

        return $this->withPercentages(array_values($organizers));
    }

    /**
     * Ajoute total, participation_rate, share (part du revenu plateforme de la
     * devise) et average_contribution, puis trie par revenu decroissant. La part
     * se calcule par devise: additionner des CAD et des EUR n'aurait pas de sens.
     */
    private function withPercentages(array $rows): array
    {
        $rows = array_map(static fn(array $row) => $row + [
            'total' => round($row['contributions'] + $row['commissions'], 2),
        ], $rows);

        $totalsByCurrency = [];
        foreach ($rows as $row) {
            $totalsByCurrency[$row['currency']] = ($totalsByCurrency[$row['currency']] ?? 0) + $row['total'];
        }

        $rows = array_map(static function (array $row) use ($totalsByCurrency) {
            $currencyTotal = $totalsByCurrency[$row['currency']];

            return $row + [
                'participation_rate' => $row['paid_orders'] > 0
                    ? round($row['contributions_orders'] / $row['paid_orders'] * 100, 1)
                    : 0.0,
                'share' => $currencyTotal > 0 ? round($row['total'] / $currencyTotal * 100, 1) : 0.0,
                'average_contribution' => $row['contributions_orders'] > 0
                    ? round($row['contributions'] / $row['contributions_orders'], 2)
                    : 0.0,
            ];
        }, $rows);

        usort($rows, static fn(array $a, array $b) => [$b['total'], $b['paid_orders']] <=> [$a['total'], $a['paid_orders']]);

        return $rows;
    }

    /**
     * Part de la contribution qui atterrit reellement sur le compte de la
     * plateforme: le reste est la part variable des frais Stripe, que la
     * plateforme absorbe pour que la contribution ne coute rien a l'organisateur.
     */
    private function contributionRetentionRate(): float
    {
        $percentage = (float)$this->config->get('services.stripe.processing_fee_percentage', 0);

        return max(0.0, 1 - ($percentage / 100));
    }

    private function sum(array $buckets, string $key): float
    {
        return round(array_sum(array_column($buckets, $key)), 2);
    }
}
