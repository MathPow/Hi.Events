<?php

namespace HiEvents\Services\Application\Handlers\CheckInList\Public;

use HiEvents\Exceptions\DoorSalesNotEnabledException;
use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Services\Domain\DayLicence\AttendeeDayLicenceService;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\DoorSale\DoorSaleListService;
use Illuminate\Support\Collection;

class GetDoorSaleProductsPublicHandler
{
    public function __construct(
        private readonly DoorSaleListService       $doorSaleListService,
        private readonly AttendeeDayLicenceService $attendeeDayLicenceService,
        private readonly DayLicencePricingService  $dayLicencePricingService,
    )
    {
    }

    /**
     * @throws DoorSalesNotEnabledException
     * @throws ResourceNotFoundException
     */
    public function handle(string $checkInListShortId): Collection
    {
        return $this->doorSaleListService->getSellableProducts(
            $this->doorSaleListService->getSellableCheckInList($checkInListShortId)
        );
    }

    /**
     * What each paying participant owes on top of their ticket, taxes included, or null when the
     * event sells no day licence.
     *
     * @throws DoorSalesNotEnabledException
     * @throws ResourceNotFoundException
     */
    public function dayLicencePrice(string $checkInListShortId): ?float
    {
        $checkInList = $this->doorSaleListService->getSellableCheckInList($checkInListShortId);

        return $this->attendeeDayLicenceService->isEnabledForEvent($checkInList->getEventId())
            ? $this->dayLicencePricingService->unitTotal()
            : null;
    }
}
