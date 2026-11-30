<?php

namespace Tests\Unit\Services\Domain\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\TeamType;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Exceptions\OrderTeamException;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Services\Application\Handlers\Order\DTO\CompleteOrderProductDataDTO;
use HiEvents\Services\Application\Handlers\Order\DTO\CreatedProductDataDTO;
use HiEvents\Services\Domain\Team\OrderTeamAssignmentService;
use HiEvents\Services\Domain\Team\TeamService;
use Mockery as m;
use Mockery\MockInterface;
use Tests\TestCase;

class OrderTeamAssignmentServiceTest extends TestCase
{
    private TeamService&MockInterface $teams;
    private OrderTeamAssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teams = m::mock(TeamService::class);
        $attendees = m::mock(AttendeeRepositoryInterface::class);
        $attendees->shouldReceive('findFirstWhere')->andReturnUsing(fn(array $where) => (new AttendeeDomainObject())
            ->setId((int)substr($where['short_id'], 2))->setProductId(7)->setEventId(1)->setShortId($where['short_id']));
        $products = m::mock(ProductRepositoryInterface::class);
        $products->shouldReceive('findById')->andReturn((new ProductDomainObject())->setId(7)->setTeamType(TeamType::RELAY->value)->setTeamSize(3));

        $this->service = new OrderTeamAssignmentService($this->teams, $attendees, $products);
    }

    private function created(?string $shortId, ?array $team): CreatedProductDataDTO
    {
        return new CreatedProductDataDTO(
            productRequestData: new CompleteOrderProductDataDTO(product_price_id: 1, first_name: 'A', last_name: 'B', email: 'a@b.c', team: $team),
            shortId: $shortId,
        );
    }

    private function team(string $code): TeamDomainObject
    {
        return (new TeamDomainObject())->setId(30)->setInviteCode($code);
    }

    public function testTheNextTicketsJoinTheTeamTheFirstOneCreated(): void
    {
        $this->teams->shouldReceive('create')->once()
            ->withArgs(fn($attendee, $product, $name) => $attendee->getId() === 1 && $name === 'Les Lents')
            ->andReturn($this->team('ABCD2345'));
        $this->teams->shouldReceive('join')->once()
            ->withArgs(fn($attendee, $product, $code) => $attendee->getId() === 3 && $code === 'ABCD2345')
            ->andReturn($this->team('ABCD2345'));

        $this->service->assign(collect([
            $this->created('a_1', ['mode' => 'create', 'name' => 'Les Lents']),
            $this->created(null, null),
            $this->created('a_3', ['mode' => 'same', 'same_as' => 0]),
        ]));
    }

    public function testATicketWithoutAChoiceIsLeftForLater(): void
    {
        $this->teams->shouldNotReceive('create');
        $this->teams->shouldNotReceive('join');

        $this->service->assign(collect([$this->created('a_1', null)]));
    }

    public function testARefusedCodeNamesItsTicket(): void
    {
        $this->teams->shouldReceive('join')->andThrow(new TeamMembershipException('This team is full.'));

        try {
            $this->service->assign(collect([
                $this->created('a_1', null),
                $this->created('a_2', ['mode' => 'join', 'invite_code' => 'FULL0000']),
            ]));
            $this->fail('The refused code should stop the order.');
        } catch (OrderTeamException $exception) {
            $this->assertSame(1, $exception->productIndex);
            $this->assertSame('This team is full.', $exception->getMessage());
        }
    }

    public function testJoiningTheTeamOfATicketWithoutOneIsRefused(): void
    {
        $this->expectException(OrderTeamException::class);

        $this->service->assign(collect([$this->created('a_1', ['mode' => 'same', 'same_as' => 4])]));
    }
}
