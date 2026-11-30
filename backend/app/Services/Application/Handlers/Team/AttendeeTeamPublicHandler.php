<?php

namespace HiEvents\Services\Application\Handlers\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Services\Application\Handlers\Team\DTO\AttendeeTeamDTO;
use HiEvents\Services\Domain\Team\TeamService;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

/**
 * « Mon équipe » on the ticket's page: the participant creates their team, joins one with its code,
 * picks their relay leg or leaves. The captain renames the team and takes a member out.
 */
class AttendeeTeamPublicHandler
{
    public function __construct(
        private readonly AttendeeRepositoryInterface $attendeeRepository,
        private readonly ProductRepositoryInterface  $productRepository,
        private readonly TeamService                 $teamService,
    )
    {
    }

    public function get(int $eventId, string $attendeeShortId): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);

        return $this->result($attendee, $this->product($attendee));
    }

    /**
     * @throws TeamMembershipException
     */
    public function create(int $eventId, string $attendeeShortId, string $name): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);
        $product = $this->product($attendee);
        $this->teamService->create($attendee, $product, $name);

        return $this->fresh($attendee, $product);
    }

    /**
     * @throws TeamMembershipException
     */
    public function join(int $eventId, string $attendeeShortId, string $inviteCode): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);
        $product = $this->product($attendee);
        $this->teamService->join($attendee, $product, $inviteCode);

        return $this->fresh($attendee, $product);
    }

    /**
     * @throws TeamMembershipException
     */
    public function setLeg(int $eventId, string $attendeeShortId, int $leg): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);
        $product = $this->product($attendee);
        $this->teamService->setLeg($attendee, $product, $leg);

        return $this->fresh($attendee, $product);
    }

    public function leave(int $eventId, string $attendeeShortId): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);
        $product = $this->product($attendee);
        $this->teamService->leave($attendee);

        return $this->fresh($attendee, $product);
    }

    /**
     * @throws TeamMembershipException
     */
    public function rename(int $eventId, string $attendeeShortId, string $name): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);
        $this->teamService->rename($this->captainsTeam($attendee), $name);

        return $this->fresh($attendee, $this->product($attendee));
    }

    /**
     * @throws TeamMembershipException
     */
    public function removeMember(int $eventId, string $attendeeShortId, int $memberId): AttendeeTeamDTO
    {
        $attendee = $this->findAttendee($eventId, $attendeeShortId);
        if ($memberId === $attendee->getId()) {
            throw new TeamMembershipException(__('To leave the team, use « Leave the team ».'));
        }
        $this->teamService->removeMember($this->captainsTeam($attendee), $memberId);

        return $this->fresh($attendee, $this->product($attendee));
    }

    /**
     * @throws TeamMembershipException
     */
    private function captainsTeam(AttendeeDomainObject $attendee): TeamDomainObject
    {
        $team = $this->teamService->findForAttendee($attendee);
        if (!$team || $team->getCaptainAttendeeId() !== $attendee->getId()) {
            throw new TeamMembershipException(__('Only the team captain can do this.'));
        }

        return $team;
    }

    private function fresh(AttendeeDomainObject $attendee, ProductDomainObject $product): AttendeeTeamDTO
    {
        return $this->result($this->attendeeRepository->findById($attendee->getId()), $product);
    }

    private function result(AttendeeDomainObject $attendee, ProductDomainObject $product): AttendeeTeamDTO
    {
        return new AttendeeTeamDTO(
            attendee: $attendee,
            product: $product,
            team: TeamService::typeOf($product) ? $this->teamService->findForAttendee($attendee) : null,
        );
    }

    private function product(AttendeeDomainObject $attendee): ProductDomainObject
    {
        return $this->productRepository->findById($attendee->getProductId());
    }

    private function findAttendee(int $eventId, string $attendeeShortId): AttendeeDomainObject
    {
        $attendee = $this->attendeeRepository->findFirstWhere([
            AttendeeDomainObject::SHORT_ID => $attendeeShortId,
            AttendeeDomainObject::EVENT_ID => $eventId,
        ]);

        if (!$attendee || $attendee->getStatus() === AttendeeStatus::CANCELLED->name) {
            throw new ResourceNotFoundException(__('Attendee not found'));
        }

        return $attendee;
    }
}
