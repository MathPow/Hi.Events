<?php

namespace HiEvents\Resources\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Resources\BaseResource;
use Illuminate\Http\Request;

/**
 * A team as the organizer sees it, with its members.
 *
 * @mixin TeamDomainObject
 */
class TeamResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getId(),
            'name' => $this->getName(),
            'invite_code' => $this->getInviteCode(),
            'product_id' => $this->getProductId(),
            'product_title' => $this->getProduct()?->getTitle(),
            'team_type' => $this->getProduct()?->getTeamType(),
            'team_size' => $this->getProduct()?->getTeamSize(),
            'captain_attendee_id' => $this->getCaptainAttendeeId(),
            'created_at' => $this->getCreatedAt(),
            'members' => $this->getMembers()->map(fn(AttendeeDomainObject $member) => [
                'id' => $member->getId(),
                'public_id' => $member->getPublicId(),
                'first_name' => $member->getFirstName(),
                'last_name' => $member->getLastName(),
                'email' => $member->getEmail(),
                'team_leg' => $member->getTeamLeg(),
                'status' => $member->getStatus(),
            ])->values()->all(),
        ];
    }
}
