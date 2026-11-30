<?php

namespace HiEvents\Services\Application\Handlers\Team;

use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Repository\Interfaces\TeamRepositoryInterface;
use HiEvents\Services\Domain\Team\TeamService;
use Illuminate\Support\Collection;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

/**
 * « Équipes » for the organizer: every team of the event with its members, to rename, take a
 * member out or delete.
 */
class EventTeamsHandler
{
    public function __construct(
        private readonly TeamRepositoryInterface    $teamRepository,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly TeamService                $teamService,
    )
    {
    }

    /**
     * @return Collection<int, TeamDomainObject>
     */
    public function forEvent(int $eventId): Collection
    {
        $teams = $this->teamRepository->findWhere([TeamDomainObject::EVENT_ID => $eventId]);
        $products = $teams->isEmpty()
            ? collect()
            : $this->productRepository
                ->findWhereIn(ProductDomainObject::ID, $teams->map(fn(TeamDomainObject $team) => $team->getProductId())->unique()->values()->all())
                ->keyBy(fn(ProductDomainObject $product) => $product->getId());

        return $teams
            ->map(fn(TeamDomainObject $team) => $team
                ->setProduct($products->get($team->getProductId()))
                ->setMembers($this->teamService->members($team->getId())))
            ->sortBy(fn(TeamDomainObject $team) => mb_strtolower($team->getName()))
            ->values();
    }

    /**
     * @throws TeamMembershipException
     */
    public function rename(int $eventId, int $teamId, string $name): TeamDomainObject
    {
        $team = $this->find($eventId, $teamId);

        return $this->teamService->rename($team, $name)
            ->setProduct($this->productRepository->findById($team->getProductId()));
    }

    /**
     * @throws TeamMembershipException
     */
    public function removeMember(int $eventId, int $teamId, int $attendeeId): void
    {
        $this->teamService->removeMember($this->find($eventId, $teamId), $attendeeId);
    }

    public function delete(int $eventId, int $teamId): void
    {
        $this->teamService->delete($this->find($eventId, $teamId));
    }

    private function find(int $eventId, int $teamId): TeamDomainObject
    {
        $team = $this->teamRepository->findFirstWhere([
            TeamDomainObject::ID => $teamId,
            TeamDomainObject::EVENT_ID => $eventId,
        ]);

        if (!$team) {
            throw new ResourceNotFoundException(__('Team not found'));
        }

        return $team;
    }
}
