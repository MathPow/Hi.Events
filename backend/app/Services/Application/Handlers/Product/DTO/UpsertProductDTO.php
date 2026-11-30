<?php

namespace HiEvents\Services\Application\Handlers\Product\DTO;

use HiEvents\DataTransferObjects\Attributes\CollectionOf;
use HiEvents\DataTransferObjects\BaseDTO;
use HiEvents\DomainObjects\Enums\ProductPriceType;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\Services\Domain\Product\DTO\ProductPriceDTO;
use Illuminate\Support\Collection;

class UpsertProductDTO extends BaseDTO
{
    public function __construct(
        public readonly int              $account_id,
        public readonly int              $event_id,
        public readonly int              $product_category_id,
        public readonly string           $title,
        public readonly ProductPriceType $type,
        public readonly ProductType      $product_type,
        #[CollectionOf(ProductPriceDTO::class)]
        public readonly ?Collection      $prices = null,
        public readonly ?float           $price = 0.00,
        public readonly ?int             $order = 1,
        public readonly ?int             $initial_quantity_available = null,
        public readonly ?int             $quantity_sold = 0,
        public readonly ?string          $sale_start_date = null,
        public readonly ?string          $sale_end_date = null,
        public readonly ?int             $max_per_order = 100,
        public readonly ?string          $description = null,
        public readonly ?int             $min_per_order = 0,
        public readonly ?bool            $is_hidden = false,
        public readonly ?bool            $hide_before_sale_start_date = false,
        public readonly ?bool            $hide_after_sale_end_date = false,
        public readonly ?bool            $hide_when_sold_out = false,
        public readonly ?bool            $start_collapsed = false,
        public readonly ?bool            $show_quantity_remaining = false,
        public readonly ?bool            $is_hidden_without_promo_code = false,
        public readonly ?array           $tax_and_fee_ids = [],
        public readonly ?int             $product_id = null,
        public readonly ?bool            $is_highlighted = false,
        public readonly ?string          $highlight_message = null,
        public readonly ?bool            $waitlist_enabled = null,
        public readonly ?float           $charity_amount = null,
        public readonly ?float           $deposit_amount = null,
        public readonly ?string          $option_heading = null,
        public readonly ?string          $team_type = null,
        public readonly ?int             $team_size = null,
    )
    {
    }

    /**
     * Le titre au-dessus des options, en texte brut : seul un produit avec
     * options en a un, et un titre vide laisse le texte par defaut.
     */
    public function optionHeading(): ?string
    {
        if ($this->type !== ProductPriceType::SIZED) {
            return null;
        }

        $heading = trim(strip_tags((string)$this->option_heading));

        return $heading === '' ? null : $heading;
    }

    /** Only a ticket is offered in teams. */
    public function teamType(): ?string
    {
        return $this->product_type === ProductType::TICKET && $this->team_type ? $this->team_type : null;
    }

    public function teamSize(): ?int
    {
        return $this->teamType() && $this->team_size ? $this->team_size : null;
    }
}
