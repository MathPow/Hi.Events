<?php

namespace Tests\Unit\Services\Domain\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\TeamType;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\TeamRepositoryInterface;
use HiEvents\Services\Domain\Team\TeamService;
use Illuminate\Database\DatabaseManager;
use Mockery as m;
use Mockery\MockInterface;
use Tests\TestCase;

class TeamServiceTest extends TestCase
{
    private TeamRepositoryInterface&MockInterface $teams;
    private AttendeeRepositoryInterface&MockInterface $attendees;
    private TeamService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teams = m::mock(TeamRepositoryInterface::class);
        $this->attendees = m::mock(AttendeeRepositoryInterface::class);
        $database = m::mock(DatabaseManager::class);
        $database->shouldReceive('transaction')->andReturnUsing(fn($callback) => $callback());

        $this->service = new TeamService($this->teams, $this->attendees, $database);
    }

    private function product(?TeamType $type, ?int $size = null, int $id = 7): ProductDomainObject
    {
        return (new ProductDomainObject())->setId($id)->setTitle('Relais 4 x 5 km')->setTeamType($type?->value)->setTeamSize($size);
    }

    private function attendee(int $id, ?int $teamId = null, ?int $leg = null, string $status = 'ACTIVE'): AttendeeDomainObject
    {
        return (new AttendeeDomainObject())
            ->setId($id)->setEventId(1)->setProductId(7)->setFirstName('Membre')->setLastName((string)$id)
            ->setStatus($status)->setTeamId($teamId)->setTeamLeg($leg);
    }

    private function team(int $id = 30, int $productId = 7, ?int $captain = 1): TeamDomainObject
    {
        return (new TeamDomainObject())->setId($id)->setEventId(1)->setProductId($productId)
            ->setName('Les Lents du Plateau')->setInviteCode('ABCD2345')->setCaptainAttendeeId($captain);
    }

    public function testATicketNotOfferedInTeamsRefusesATeam(): void
    {
        $this->expectException(TeamMembershipException::class);

        $this->service->create($this->attendee(1), $this->product(null), 'Les Lents');
    }

    public function testAnEmptyNameIsRefused(): void
    {
        $this->expectException(TeamMembershipException::class);

        $this->service->create($this->attendee(1), $this->product(TeamType::TEAM), '  <b></b> ');
    }

    public function testTheCreatorBecomesCaptainAndRunsTheFirstLegOfARelay(): void
    {
        $this->teams->shouldReceive('findFirstWhere')->andReturnNull();
        $this->teams->shouldReceive('create')->once()
            ->withArgs(fn(array $attributes) => $attributes['name'] === 'Les Lents du Plateau'
                && $attributes['captain_attendee_id'] === 1
                && preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $attributes['invite_code']) === 1)
            ->andReturn($this->team());
        $this->attendees->shouldReceive('updateFromArray')->once()->with(1, ['team_id' => 30, 'team_leg' => 1]);
        $this->attendees->shouldReceive('findWhere')->andReturn(collect([$this->attendee(1, 30, 1)]));

        $team = $this->service->create($this->attendee(1), $this->product(TeamType::RELAY, 4), "  Les   Lents du\nPlateau ");

        $this->assertSame(1, $team->getMembers()->count());
    }

    public function testAnUnknownCodeIsRefused(): void
    {
        $this->teams->shouldReceive('findFirstWhere')->andReturnNull();

        $this->expectException(TeamMembershipException::class);

        $this->service->join($this->attendee(2), $this->product(TeamType::TEAM), 'nope');
    }

    public function testATeamOfAnotherTicketIsRefused(): void
    {
        $this->teams->shouldReceive('findFirstWhere')->andReturn($this->team(productId: 99));

        $this->expectException(TeamMembershipException::class);

        $this->service->join($this->attendee(2), $this->product(TeamType::TEAM), 'abcd-2345');
    }

    public function testAFullTeamIsRefused(): void
    {
        $this->teams->shouldReceive('findFirstWhere')->andReturn($this->team());
        $this->teams->shouldReceive('lockForUpdate')->andReturn($this->team());
        $this->attendees->shouldReceive('findWhere')->andReturn(collect([$this->attendee(1, 30), $this->attendee(3, 30)]));
        $this->attendees->shouldNotReceive('updateFromArray');

        $this->expectException(TeamMembershipException::class);

        $this->service->join($this->attendee(2), $this->product(TeamType::TEAM, 2), 'ABCD2345');
    }

    public function testACancelledTicketFreesItsSpotAndANewMemberGetsTheFirstFreeLeg(): void
    {
        $this->teams->shouldReceive('findFirstWhere')->andReturn($this->team());
        $this->teams->shouldReceive('lockForUpdate')->andReturn($this->team());
        $this->teams->shouldReceive('findById')->andReturn($this->team());
        $this->attendees->shouldReceive('findWhere')->andReturn(collect([
            $this->attendee(1, 30, 1),
            $this->attendee(3, 30, 3),
            $this->attendee(4, 30, 2, AttendeeStatus::CANCELLED->name),
        ]));
        $this->attendees->shouldReceive('updateFromArray')->once()->with(2, ['team_id' => 30, 'team_leg' => 2]);

        $this->service->join($this->attendee(2), $this->product(TeamType::RELAY, 3), 'abcd 2345');
    }

    public function testWhenTheCaptainLeavesTheEarliestMemberLeft(): void
    {
        $this->teams->shouldReceive('lockForUpdate')->andReturn($this->team(captain: 1));
        $this->attendees->shouldReceive('updateFromArray')->once()->with(1, ['team_id' => null, 'team_leg' => null]);
        $this->attendees->shouldReceive('findWhere')->andReturn(collect([$this->attendee(5, 30), $this->attendee(3, 30)]));
        $this->teams->shouldReceive('updateFromArray')->once()->with(30, ['captain_attendee_id' => 3]);

        $this->service->leave($this->attendee(1, 30));
    }

    public function testTheLastMemberLeavingDeletesTheTeam(): void
    {
        $this->teams->shouldReceive('lockForUpdate')->andReturn($this->team(captain: 1));
        $this->attendees->shouldReceive('updateFromArray')->once();
        $this->attendees->shouldReceive('findWhere')->andReturn(collect());
        $this->attendees->shouldReceive('updateWhere')->once();
        $this->teams->shouldReceive('deleteById')->once()->with(30);

        $this->service->leave($this->attendee(1, 30));
    }

    public function testChoosingATakenLegSwapsIt(): void
    {
        $this->teams->shouldReceive('lockForUpdate')->andReturn($this->team());
        $this->attendees->shouldReceive('findWhere')->andReturn(collect([$this->attendee(1, 30, 1), $this->attendee(2, 30, 2)]));
        $this->attendees->shouldReceive('updateFromArray')->once()->with(2, ['team_leg' => 1]);
        $this->attendees->shouldReceive('updateFromArray')->once()->with(1, ['team_leg' => 2]);

        $this->service->setLeg($this->attendee(1, 30, 1), $this->product(TeamType::RELAY, 4), 2);
    }

    public function testALegOutsideTheRelayIsRefused(): void
    {
        $this->expectException(TeamMembershipException::class);

        $this->service->setLeg($this->attendee(1, 30, 1), $this->product(TeamType::RELAY, 4), 5);
    }

    public function testCodesAreReadWithoutSpacesDashesOrCase(): void
    {
        $this->assertSame('ABCD2345', TeamService::normalizeCode(' abcd-23 45 '));
    }
}
