<?php

namespace HiEvents\DomainObjects;

use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Helper\Currency;

class AttendeeDayLicenceDomainObject extends Generated\AttendeeDayLicenceDomainObjectAbstract
{
    private ?AttendeeDomainObject $attendee = null;

    private ?OrderDomainObject $order = null;

    public function getAttendee(): ?AttendeeDomainObject
    {
        return $this->attendee;
    }

    public function setAttendee(?AttendeeDomainObject $attendee): self
    {
        $this->attendee = $attendee;

        return $this;
    }

    public function getOrder(): ?OrderDomainObject
    {
        return $this->order;
    }

    public function setOrder(?OrderDomainObject $order): self
    {
        $this->order = $order;

        return $this;
    }

    public function isMember(): bool
    {
        return $this->getMembershipStatus() === DayLicenceMembershipStatus::MEMBER->name;
    }

    /**
     * What the licence costs beyond what was collected online: owed by the organizer when positive,
     * collected in excess when negative.
     */
    public function getBalance(): float
    {
        return Currency::round($this->getAmount() + $this->getTax() - $this->getCollected());
    }
}
