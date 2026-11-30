<?php

namespace HiEvents\Services\Application\Handlers\Team;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Services\Domain\Team\TeamService;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

/**
 * The page the captain's invite link opens: which team, for which ticket, how many spots are left.
 */
class TeamInvitePublicHandler
{
    public function __construct(
        private readonly TeamService                $teamService,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly EventRepositoryInterface   $eventRepository,
    )
    {
    }

    /**
     * @return array{team: TeamDomainObject, event: EventDomainObject}
     */
    public function handle(int $eventId, string $inviteCode): array
    {
        $team = $this->teamService->findByInviteCode($eventId, $inviteCode);
        if (!$team) {
            throw new ResourceNotFoundException(__('No team has this code. Check the link the captain sent you.'));
        }

        $team->setProduct($this->productRepository->findById($team->getProductId()));

        return ['team' => $team, 'event' => $this->eventRepository->findById($eventId)];
    }
}
