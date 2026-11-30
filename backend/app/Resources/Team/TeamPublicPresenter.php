<?php

namespace HiEvents\Resources\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Services\Application\Handlers\Team\DTO\AttendeeTeamDTO;

/**
 * What the participants see of a team: first names and the initial of the last name, never an email.
 */
class TeamPublicPresenter
{
    public static function forAttendee(AttendeeTeamDTO $result): array
    {
        $team = $result->team;

        return [
            'team_type' => $result->product->getTeamType(),
            'team_size' => $result->product->getTeamSize(),
            'product_title' => $result->product->getTitle(),
            'team' => $team ? [
                ...self::team($team, $result->product->getTeamSize()),
                'invite_code' => $team->getInviteCode(),
                'is_captain' => $team->getCaptainAttendeeId() === $result->attendee->getId(),
                'members' => $team->getMembers()->map(fn(AttendeeDomainObject $member) => [
                    ...self::member($member, $team),
                    'is_you' => $member->getId() === $result->attendee->getId(),
                ])->values()->all(),
            ] : null,
        ];
    }

    public static function invite(TeamDomainObject $team, EventDomainObject $event): array
    {
        $size = $team->getProduct()?->getTeamSize();

        return [
            ...self::team($team, $size),
            'team_type' => $team->getProduct()?->getTeamType(),
            'team_size' => $size,
            'product_id' => $team->getProductId(),
            'product_title' => $team->getProduct()?->getTitle(),
            'event_id' => $event->getId(),
            'event_title' => $event->getTitle(),
            'members' => $team->getMembers()->map(fn(AttendeeDomainObject $member) => self::member($member, $team))->values()->all(),
        ];
    }

    private static function team(TeamDomainObject $team, ?int $size): array
    {
        $count = $team->getMembers()->count();

        return [
            'id' => $team->getId(),
            'name' => $team->getName(),
            'members_count' => $count,
            'spots_left' => $size ? max(0, $size - $count) : null,
        ];
    }

    private static function member(AttendeeDomainObject $member, TeamDomainObject $team): array
    {
        $initial = mb_substr(trim((string)$member->getLastName()), 0, 1);

        return [
            'id' => $member->getId(),
            'name' => trim($member->getFirstName() . ($initial !== '' ? ' ' . mb_strtoupper($initial) . '.' : '')),
            'team_leg' => $member->getTeamLeg(),
            'is_captain' => $team->getCaptainAttendeeId() === $member->getId(),
        ];
    }
}
