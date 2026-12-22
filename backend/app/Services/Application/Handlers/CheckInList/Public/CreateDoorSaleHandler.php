<?php

namespace HiEvents\Services\Application\Handlers\CheckInList\Public;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\AttendeeCheckInActionType;
use HiEvents\Exceptions\CannotCheckInException;
use HiEvents\Exceptions\DoorSalesNotEnabledException;
use HiEvents\Exceptions\InvalidProductPriceId;
use HiEvents\Exceptions\NoTicketsAvailableException;
use HiEvents\Exceptions\ProductNotOnCheckInListException;
use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Services\Application\Handlers\Attendee\CreateAttendeeHandler;
use HiEvents\Services\Application\Handlers\Attendee\DTO\CreateAttendeeDTO;
use HiEvents\Services\Application\Handlers\CheckInList\Public\DTO\AttendeeAndActionDTO;
use HiEvents\Services\Application\Handlers\CheckInList\Public\DTO\CreateDoorSaleDTO;
use HiEvents\Services\Domain\Account\OrganizerEmailQuotaService;
use HiEvents\Services\Domain\CheckInList\CreateAttendeeCheckInService;
use HiEvents\Services\Domain\DayLicence\AttendeeDayLicenceService;
use HiEvents\Services\Domain\DayLicence\DTO\ManualDayLicenceParticipantDTO;
use HiEvents\Services\Domain\DoorSale\DoorSaleListService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Sells a ticket at the door: the volunteer takes the money on the organiser's own terminal (Square,
 * cash, whatever they already use), and this records the ticket and, by default, walks the buyer
 * straight in.
 */
class CreateDoorSaleHandler
{
    public function __construct(
        private readonly DoorSaleListService          $doorSaleListService,
        private readonly CreateAttendeeHandler        $createAttendeeHandler,
        private readonly CreateAttendeeCheckInService $createAttendeeCheckInService,
        private readonly OrganizerEmailQuotaService   $emailQuotaService,
        private readonly AttendeeDayLicenceService    $attendeeDayLicenceService,
    )
    {
    }

    /**
     * @return Collection<int, AttendeeDomainObject>
     * @throws DoorSalesNotEnabledException
     * @throws ResourceNotFoundException
     * @throws ProductNotOnCheckInListException
     * @throws InvalidProductPriceId
     * @throws NoTicketsAvailableException
     * @throws CannotCheckInException
     * @throws ValidationException
     * @throws Throwable
     */
    public function handle(CreateDoorSaleDTO $doorSale): Collection
    {
        $checkInList = $this->doorSaleListService->getSellableCheckInList($doorSale->checkInListShortId);
        $product = $this->doorSaleListService->verifyProductIsOnCheckInList($checkInList, $doorSale->productId);
        $price = $this->doorSaleListService->resolveProductPrice($product, $doorSale->productPriceId);

        $this->validateDayLicence($doorSale, $checkInList->getEventId());

        $remaining = $this->doorSaleListService->getQuantityRemaining($checkInList->getEventId(), $price->getId());

        if ($remaining < $doorSale->quantity) {
            throw new NoTicketsAvailableException(
                trans_choice(
                    '{0} That ticket is sold out.|{1} Only one of those tickets is left.|[2,*] Only :count of those tickets are left.',
                    $remaining,
                    ['count' => $remaining],
                )
            );
        }

        $taxesAndFees = $this->doorSaleListService->resolveTaxesAndFees($product, $price->getPrice());

        $attendees = collect();

        // Each ticket becomes its own order, matching how the dashboard issues tickets by hand.
        for ($issued = 0; $issued < $doorSale->quantity; ++$issued) {
            try {
                $attendees->push($this->createAttendeeHandler->handle(new CreateAttendeeDTO(
                    first_name: $doorSale->firstName,
                    last_name: $doorSale->lastName,
                    email: $doorSale->email ?? $this->placeholderEmail(),
                    product_id: $product->getId(),
                    event_id: $checkInList->getEventId(),
                    // Passe le plafond du compte, la vente se fait quand meme, sans courriel.
                    send_confirmation_email: $doorSale->email !== null
                        && $this->emailQuotaService->tryConsumeForEvent($checkInList->getEventId()),
                    amount_paid: $price->getPrice(),
                    locale: $doorSale->locale,
                    product_price_id: $price->getId(),
                    taxes_and_fees: $taxesAndFees,
                    date_of_birth: $doorSale->dateOfBirth,
                    city: $doorSale->city,
                    postal_code: $doorSale->postalCode,
                )));
            } catch (NoTicketsAvailableException $exception) {
                // Another door took the last ticket between our check and this write. Tickets
                // already issued are real and paid for, so hand them back rather than discarding
                // them - emails for them have gone out and cannot be unsent.
                if ($attendees->isEmpty()) {
                    throw $exception;
                }

                break;
            }
        }

        if ($doorSale->checkInImmediately) {
            $this->checkIn($doorSale, $attendees);
        }

        return $attendees;
    }

    /**
     * Each licence covers one person by name, so a sanctioned event sells one ticket at a time.
     *
     * @throws ValidationException
     */
    private function validateDayLicence(CreateDoorSaleDTO $doorSale, int $eventId): void
    {
        if (!$this->attendeeDayLicenceService->isEnabledForEvent($eventId)) {
            return;
        }

        if ($doorSale->quantity > 1) {
            throw ValidationException::withMessages([
                'quantity' => __('With the day licence, sell one ticket at a time: each participant must be identified.'),
            ]);
        }

        $this->attendeeDayLicenceService->validateManualParticipant($eventId, new ManualDayLicenceParticipantDTO(
            lastName: $doorSale->lastName,
            email: $doorSale->email,
            dateOfBirth: $doorSale->dateOfBirth,
            city: $doorSale->city,
            postalCode: $doorSale->postalCode,
        ));
    }

    /**
     * @param Collection<int, AttendeeDomainObject> $attendees
     * @throws CannotCheckInException
     * @throws Throwable
     */
    private function checkIn(CreateDoorSaleDTO $doorSale, Collection $attendees): void
    {
        $this->createAttendeeCheckInService->checkInAttendees(
            checkInListUuid: $doorSale->checkInListShortId,
            checkInUserIpAddress: $doorSale->checkInUserIpAddress,
            attendeesAndActions: $attendees->map(fn(AttendeeDomainObject $attendee) => new AttendeeAndActionDTO(
                public_id: $attendee->getPublicId(),
                action: AttendeeCheckInActionType::CHECK_IN,
            )),
        );
    }

    /**
     * Nobody wants to type an email address with a queue behind them. When one is not given the
     * ticket is simply not emailed, and the address stays unroutable so nothing is ever sent to it.
     */
    private function placeholderEmail(): string
    {
        return sprintf('door-sale-%s@invalid', Str::lower(Str::random(12)));
    }
}
