<?php

namespace HiEvents\Exports;

use Carbon\Carbon;
use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Helper\Currency;
use HiEvents\Services\Domain\DayLicence\DayLicenceReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DayLicencesExport implements FromCollection, WithHeadings, WithMapping
{
    /** @var Collection<int, AttendeeDayLicenceDomainObject> */
    private Collection $licences;

    public function __construct(
        private readonly DayLicenceReportService $reportService,
    )
    {
    }

    public function withData(Collection $licences): self
    {
        $this->licences = $licences;

        return $this;
    }

    public function collection(): Collection
    {
        return $this->licences;
    }

    public function headings(): array
    {
        return [
            __('First Name'),
            __('Last Name'),
            __('Email'),
            __('Ticket ID'),
            __('Order ID'),
            __('Registration status'),
            __('Licence'),
            __('Membership'),
            __('Membership number'),
            __('Licence price'),
            __('Taxes'),
            __('Total'),
            __('Collected online'),
            __('Owed by the organizer'),
            __('Collected in excess'),
            __('Order refunded'),
            __('Acknowledged on (UTC)'),
            __('Registered on (UTC)'),
        ];
    }

    /**
     * @param AttendeeDayLicenceDomainObject $row
     */
    public function map($row): array
    {
        $attendee = $row->getAttendee();
        $order = $row->getOrder();
        $isActive = $attendee->getStatus() === AttendeeStatus::ACTIVE->name;

        return [
            $attendee->getFirstName(),
            $attendee->getLastName(),
            $attendee->getEmail(),
            $attendee->getPublicId(),
            $order->getPublicId(),
            $isActive ? __('Active') : __('Cancelled'),
            $this->categoryLabel($row->getCategory()),
            $this->membershipLabel($row->getMembershipStatus()),
            $row->getMembershipReference(),
            $this->money($row->getAmount()),
            $this->money($row->getTax()),
            $this->money(Currency::round($row->getAmount() + $row->getTax())),
            $this->money($row->getCollected()),
            $this->money($this->reportService->owed($row)),
            $this->money($isActive ? max(0.0, -$row->getBalance()) : $row->getCollected()),
            (float)$order->getTotalRefunded() > 0 ? __('Yes') : __('No'),
            $this->date($row->getAcknowledgedAt()),
            $this->date($row->getCreatedAt()),
        ];
    }

    private function categoryLabel(string $category): string
    {
        return match ($category) {
            DayLicenceCategory::UNDER_FREE_AGE->name => __('Free (12 and under)'),
            DayLicenceCategory::FREE_REGISTRATION->name => __('Free (free registration)'),
            DayLicenceCategory::MEMBER->name => __('Exempt (member)'),
            default => __('Paid'),
        };
    }

    private function membershipLabel(string $status): string
    {
        return match ($status) {
            DayLicenceMembershipStatus::MEMBER->name => __('Member'),
            DayLicenceMembershipStatus::NOT_MEMBER->name => __('Not a member'),
            default => __('Not verified'),
        };
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private function date(?string $date): string
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i') : '';
    }
}
