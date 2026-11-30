<?php

namespace HiEvents\Services\Domain\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\TeamType;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\TeamRepositoryInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;

/**
 * The teams of a ticket offered in teams (free team or relay): a participant creates one from their
 * ticket and the others join it with its invite code, each with their own ticket. In a relay, every
 * member runs one leg, and the team has as many spots as legs.
 */
class TeamService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const CODE_LENGTH = 8;

    public function __construct(
        private readonly TeamRepositoryInterface     $teamRepository,
        private readonly AttendeeRepositoryInterface $attendeeRepository,
        private readonly DatabaseManager             $databaseManager,
    )
    {
    }

    public static function typeOf(?ProductDomainObject $product): ?TeamType
    {
        return $product?->getTeamType() ? TeamType::tryFrom($product->getTeamType()) : null;
    }

    public function findForAttendee(AttendeeDomainObject $attendee): ?TeamDomainObject
    {
        if (!$attendee->getTeamId()) {
            return null;
        }

        $team = $this->teamRepository->findFirstWhere([TeamDomainObject::ID => $attendee->getTeamId()]);

        return $team ? $team->setMembers($this->members($team->getId())) : null;
    }

    public function findByInviteCode(int $eventId, string $inviteCode): ?TeamDomainObject
    {
        $team = $this->teamRepository->findFirstWhere([
            TeamDomainObject::EVENT_ID => $eventId,
            TeamDomainObject::INVITE_CODE => self::normalizeCode($inviteCode),
        ]);

        return $team ? $team->setMembers($this->members($team->getId())) : null;
    }

    /**
     * The participants of a team, in leg order then in the order they joined. A cancelled ticket
     * no longer counts.
     *
     * @return Collection<int, AttendeeDomainObject>
     */
    public function members(int $teamId): Collection
    {
        return $this->attendeeRepository
            ->findWhere([AttendeeDomainObject::TEAM_ID => $teamId])
            ->filter(fn(AttendeeDomainObject $member) => $member->getStatus() !== AttendeeStatus::CANCELLED->name)
            ->sortBy(fn(AttendeeDomainObject $member) => [$member->getTeamLeg() ?? PHP_INT_MAX, $member->getId()])
            ->values();
    }

    /**
     * @throws TeamMembershipException
     */
    public function create(AttendeeDomainObject $attendee, ProductDomainObject $product, string $name): TeamDomainObject
    {
        $type = $this->assertOffered($product);
        $name = $this->cleanName($name);

        return $this->databaseManager->transaction(function () use ($attendee, $product, $type, $name) {
            $this->leaveCurrentTeam($attendee);

            $team = $this->teamRepository->create([
                TeamDomainObject::EVENT_ID => $attendee->getEventId(),
                TeamDomainObject::PRODUCT_ID => $product->getId(),
                TeamDomainObject::NAME => $name,
                TeamDomainObject::INVITE_CODE => $this->newInviteCode(),
                TeamDomainObject::CAPTAIN_ATTENDEE_ID => $attendee->getId(),
            ]);

            $this->attendeeRepository->updateFromArray($attendee->getId(), [
                AttendeeDomainObject::TEAM_ID => $team->getId(),
                AttendeeDomainObject::TEAM_LEG => $type === TeamType::RELAY ? 1 : null,
            ]);

            return $team->setMembers($this->members($team->getId()));
        });
    }

    /**
     * @throws TeamMembershipException
     */
    public function join(AttendeeDomainObject $attendee, ProductDomainObject $product, string $inviteCode): TeamDomainObject
    {
        $type = $this->assertOffered($product);
        $found = $this->teamRepository->findFirstWhere([
            TeamDomainObject::EVENT_ID => $attendee->getEventId(),
            TeamDomainObject::INVITE_CODE => self::normalizeCode($inviteCode),
        ]);

        if (!$found) {
            throw new TeamMembershipException(__('No team has this code. Check the link the captain sent you.'));
        }
        if ($found->getId() === $attendee->getTeamId()) {
            return $found->setMembers($this->members($found->getId()));
        }
        if ($found->getProductId() !== $product->getId()) {
            throw new TeamMembershipException(__('This team is for another ticket. Only participants with the same ticket can join it.'));
        }

        return $this->databaseManager->transaction(function () use ($attendee, $found, $type, $product) {
            $team = $this->teamRepository->lockForUpdate($found->getId());
            $members = $this->members($team->getId());
            $size = $product->getTeamSize();

            if ($size && $members->count() >= $size) {
                throw new TeamMembershipException(__('This team is full.'));
            }

            $this->leaveCurrentTeam($attendee);

            $this->attendeeRepository->updateFromArray($attendee->getId(), [
                AttendeeDomainObject::TEAM_ID => $team->getId(),
                AttendeeDomainObject::TEAM_LEG => $type === TeamType::RELAY ? $this->firstFreeLeg($members, $size) : null,
            ]);

            if (!$team->getCaptainAttendeeId()) {
                $this->teamRepository->updateFromArray($team->getId(), [TeamDomainObject::CAPTAIN_ATTENDEE_ID => $attendee->getId()]);
            }

            return $this->teamRepository->findById($team->getId())->setMembers($this->members($team->getId()));
        });
    }

    public function leave(AttendeeDomainObject $attendee): void
    {
        $this->databaseManager->transaction(fn() => $this->leaveCurrentTeam($attendee));
    }

    /**
     * The member's leg in a relay. A leg another member has is swapped with theirs.
     *
     * @throws TeamMembershipException
     */
    public function setLeg(AttendeeDomainObject $attendee, ProductDomainObject $product, int $leg): void
    {
        if (self::typeOf($product) !== TeamType::RELAY || !$attendee->getTeamId()) {
            throw new TeamMembershipException(__('Only the members of a relay team choose a leg.'));
        }
        if ($leg < 1 || $leg > (int)$product->getTeamSize()) {
            throw new TeamMembershipException(__('This leg does not exist.'));
        }

        $this->databaseManager->transaction(function () use ($attendee, $leg) {
            $this->teamRepository->lockForUpdate($attendee->getTeamId());
            $holder = $this->members($attendee->getTeamId())
                ->first(fn(AttendeeDomainObject $member) => $member->getTeamLeg() === $leg && $member->getId() !== $attendee->getId());

            if ($holder) {
                $this->attendeeRepository->updateFromArray($holder->getId(), [AttendeeDomainObject::TEAM_LEG => $attendee->getTeamLeg()]);
            }
            $this->attendeeRepository->updateFromArray($attendee->getId(), [AttendeeDomainObject::TEAM_LEG => $leg]);
        });
    }

    /**
     * @throws TeamMembershipException
     */
    public function rename(TeamDomainObject $team, string $name): TeamDomainObject
    {
        return $this->teamRepository
            ->updateFromArray($team->getId(), [TeamDomainObject::NAME => $this->cleanName($name)])
            ->setMembers($this->members($team->getId()));
    }

    /**
     * Takes a participant out of a team (the captain or the organizer removing them).
     *
     * @throws TeamMembershipException
     */
    public function removeMember(TeamDomainObject $team, int $attendeeId): void
    {
        $member = $this->members($team->getId())->first(fn(AttendeeDomainObject $candidate) => $candidate->getId() === $attendeeId);
        if (!$member) {
            throw new TeamMembershipException(__('This participant is not in the team.'));
        }

        $this->leave($member);
    }

    /** The organizer deletes a team: its members keep their ticket, without a team. */
    public function delete(TeamDomainObject $team): void
    {
        $this->databaseManager->transaction(function () use ($team) {
            $this->attendeeRepository->updateWhere(
                [AttendeeDomainObject::TEAM_ID => null, AttendeeDomainObject::TEAM_LEG => null],
                [AttendeeDomainObject::TEAM_ID => $team->getId()],
            );
            $this->teamRepository->deleteById($team->getId());
        });
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[^0-9a-z]/i', '', $code) ?? '');
    }

    /**
     * Out of their team: the next member becomes captain if they were, and an empty team goes.
     */
    private function leaveCurrentTeam(AttendeeDomainObject $attendee): void
    {
        $teamId = $attendee->getTeamId();
        if (!$teamId) {
            return;
        }

        $team = $this->teamRepository->lockForUpdate($teamId);
        $this->attendeeRepository->updateFromArray($attendee->getId(), [
            AttendeeDomainObject::TEAM_ID => null,
            AttendeeDomainObject::TEAM_LEG => null,
        ]);
        $attendee->setTeamId(null)->setTeamLeg(null);

        if (!$team) {
            return;
        }

        $remaining = $this->members($teamId);
        if ($remaining->isEmpty()) {
            $this->attendeeRepository->updateWhere(
                [AttendeeDomainObject::TEAM_ID => null, AttendeeDomainObject::TEAM_LEG => null],
                [AttendeeDomainObject::TEAM_ID => $teamId],
            );
            $this->teamRepository->deleteById($teamId);

            return;
        }

        if ($team->getCaptainAttendeeId() === $attendee->getId()) {
            $this->teamRepository->updateFromArray($teamId, [
                TeamDomainObject::CAPTAIN_ATTENDEE_ID => $remaining->sortBy(fn(AttendeeDomainObject $member) => $member->getId())->first()->getId(),
            ]);
        }
    }

    /**
     * @throws TeamMembershipException
     */
    private function assertOffered(ProductDomainObject $product): TeamType
    {
        $type = self::typeOf($product);
        if (!$type) {
            throw new TeamMembershipException(__('This ticket is not offered in teams.'));
        }

        return $type;
    }

    /**
     * @throws TeamMembershipException
     */
    private function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)) ?? '');
        if ($name === '') {
            throw new TeamMembershipException(__('Give your team a name.'));
        }

        return mb_substr($name, 0, 80);
    }

    private function firstFreeLeg(Collection $members, ?int $size): ?int
    {
        $taken = $members->map(fn(AttendeeDomainObject $member) => $member->getTeamLeg())->filter()->all();
        for ($leg = 1; $leg <= (int)$size; $leg++) {
            if (!in_array($leg, $taken, true)) {
                return $leg;
            }
        }

        return null;
    }

    private function newInviteCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while ($this->teamRepository->findFirstWhere([TeamDomainObject::INVITE_CODE => $code]));

        return $code;
    }
}
