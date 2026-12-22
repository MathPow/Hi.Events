<?php

namespace HiEvents\Services\Domain\Report\OrganizerReports;

use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\Services\Domain\Report\AbstractOrganizerReportService;
use Illuminate\Support\Carbon;

class TaxSummaryReport extends AbstractOrganizerReportService
{
    protected function getSqlQuery(Carbon $startDate, Carbon $endDate, ?string $currency = null): string
    {
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $completedStatus = OrderStatus::COMPLETED->name;
        $licenceType = ProductType::LICENCE->name;
        $currencyFilter = $this->buildCurrencyFilter('o.currency', $currency);
        $eventFilter = $this->buildEventFilter('e.id');

        return <<<SQL
            WITH tax_data AS (
                SELECT
                    o.id AS order_id,
                    FALSE AS is_licence,
                    e.id AS event_id,
                    e.title AS event_name,
                    e.currency AS event_currency,
                    tax_item->>'name' AS tax_name,
                    (tax_item->>'rate')::numeric AS tax_rate,
                    (tax_item->>'value')::numeric AS tax_value
                FROM orders o
                INNER JOIN events e ON o.event_id = e.id
                CROSS JOIN LATERAL jsonb_array_elements(
                    COALESCE(o.taxes_and_fees_rollup->'taxes', '[]'::jsonb)
                ) AS tax_item
                WHERE e.organizer_id = :organizer_id
                    AND o.status = '$completedStatus'
                    AND o.deleted_at IS NULL
                    AND e.deleted_at IS NULL
                    $currencyFilter
                    $eventFilter
                    AND DATE(o.created_at) BETWEEN '$startDateStr' AND '$endDateStr'

                UNION ALL

                -- Les taxes des licences journalieres ne sont pas celles de l'organisateur.
                SELECT
                    o.id,
                    TRUE,
                    e.id,
                    e.title,
                    e.currency,
                    tax_item->>'name',
                    (tax_item->>'rate')::numeric,
                    -(tax_item->>'value')::numeric
                FROM order_items oi
                INNER JOIN orders o ON oi.order_id = o.id
                INNER JOIN events e ON o.event_id = e.id
                CROSS JOIN LATERAL jsonb_array_elements(
                    COALESCE(oi.taxes_and_fees_rollup->'taxes', '[]'::jsonb)
                ) AS tax_item
                WHERE e.organizer_id = :organizer_id
                    AND oi.product_type = '$licenceType'
                    AND oi.deleted_at IS NULL
                    AND o.status = '$completedStatus'
                    AND o.deleted_at IS NULL
                    AND e.deleted_at IS NULL
                    $currencyFilter
                    $eventFilter
                    AND DATE(o.created_at) BETWEEN '$startDateStr' AND '$endDateStr'
            ),
            order_taxes AS (
                SELECT
                    event_id,
                    event_name,
                    event_currency,
                    tax_name,
                    tax_rate,
                    SUM(tax_value) AS tax_value
                FROM tax_data
                GROUP BY order_id, event_id, event_name, event_currency, tax_name, tax_rate
                HAVING NOT BOOL_OR(is_licence) OR ABS(SUM(tax_value)) >= 0.005
            )
            SELECT
                event_id,
                event_name,
                event_currency,
                tax_name,
                tax_rate,
                SUM(tax_value) AS total_collected,
                COUNT(*) AS order_count
            FROM order_taxes
            GROUP BY event_id, event_name, event_currency, tax_name, tax_rate
            ORDER BY event_name, tax_name
SQL;
    }
}
