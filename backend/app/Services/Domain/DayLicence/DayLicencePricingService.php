<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Enums\TaxCalculationType;
use HiEvents\Helper\Currency;
use Illuminate\Config\Repository;

/**
 * What a day licence costs. A member is exempt; a child and a free registration get the licence
 * at zero; everyone else pays the federation's price plus its taxes. Taxes are rounded per
 * licence, so a line of several licences is exactly the sum of what each participant owes.
 */
class DayLicencePricingService
{
    public function __construct(
        private readonly Repository $config,
    )
    {
    }

    public function category(bool $isMember, bool $isUnderFreeAge, bool $isFreeRegistration): DayLicenceCategory
    {
        return match (true) {
            $isMember => DayLicenceCategory::MEMBER,
            $isUnderFreeAge => DayLicenceCategory::UNDER_FREE_AGE,
            $isFreeRegistration => DayLicenceCategory::FREE_REGISTRATION,
            default => DayLicenceCategory::STANDARD,
        };
    }

    public function unitPrice(DayLicenceCategory $category = DayLicenceCategory::STANDARD): float
    {
        return $category->isCharged() ? (float)$this->config->get('day_licence.price') : 0.0;
    }

    public function unitTax(DayLicenceCategory $category = DayLicenceCategory::STANDARD): float
    {
        return Currency::round(array_sum(array_column($this->unitTaxes($category), 'value')));
    }

    public function unitTotal(DayLicenceCategory $category = DayLicenceCategory::STANDARD): float
    {
        return Currency::round($this->unitPrice($category) + $this->unitTax($category));
    }

    /**
     * The age someone must be under, on the event's day, to get the licence free.
     */
    public function freeUnderAge(): int
    {
        return (int)$this->config->get('day_licence.free_age') + 1;
    }

    public function currency(): string
    {
        return (string)$this->config->get('day_licence.currency');
    }

    /**
     * The taxes of a line of $quantity licences, in the shape of an order item's rollup.
     */
    public function taxRollup(DayLicenceCategory $category, int $quantity): array
    {
        $taxes = array_map(
            static fn(array $tax) => [...$tax, 'value' => Currency::round($tax['value'] * $quantity)],
            $this->unitTaxes($category),
        );

        return $taxes === [] ? [] : ['taxes' => $taxes];
    }

    private function unitTaxes(DayLicenceCategory $category): array
    {
        $price = $this->unitPrice($category);

        if ($price <= 0) {
            return [];
        }

        return array_map(
            static fn(array $tax) => [
                'name' => $tax['name'],
                'rate' => $tax['rate'],
                'type' => TaxCalculationType::PERCENTAGE->name,
                'value' => Currency::round($price * $tax['rate'] / 100),
            ],
            (array)$this->config->get('day_licence.taxes', []),
        );
    }
}
