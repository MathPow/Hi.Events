<?php

namespace HiEvents\Services\Domain\Team;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\Exceptions\OrderTeamException;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Services\Application\Handlers\Order\DTO\CreatedProductDataDTO;
use Illuminate\Support\Collection;

/**
 * The teams chosen at checkout, once the order's attendees exist: each ticket offered in teams
 * creates its team, joins one with the captain's code, or joins the team of an earlier ticket of the
 * same order (« With Marie »). A ticket without a choice gets its team later, from the ticket.
 */
class OrderTeamAssignmentService
{
    public function __construct(
        private readonly TeamService                 $teamService,
        private readonly AttendeeRepositoryInterface $attendeeRepository,
        private readonly ProductRepositoryInterface  $productRepository,
    )
    {
    }

    /**
     * @param Collection<int, CreatedProductDataDTO> $createdProducts in the order of the request's products
     * @throws OrderTeamException
     */
    public function assign(Collection $createdProducts): void
    {
        $codes = [];

        foreach ($createdProducts->values() as $index => $created) {
            $choice = $created->productRequestData->team;
            if (!$created->shortId || !is_array($choice) || empty($choice['mode'])) {
                continue;
            }

            /** @var AttendeeDomainObject|null $attendee */
            $attendee = $this->attendeeRepository->findFirstWhere([AttendeeDomainObject::SHORT_ID => $created->shortId]);
            $product = $attendee ? $this->productRepository->findById($attendee->getProductId()) : null;
            if (!$attendee || !TeamService::typeOf($product)) {
                continue;
            }

            try {
                $team = match ($choice['mode']) {
                    'create' => $this->teamService->create($attendee, $product, (string)($choice['name'] ?? '')),
                    'join' => $this->join($attendee, $product, (string)($choice['invite_code'] ?? '')),
                    'same' => $this->join($attendee, $product, $codes[(int)($choice['same_as'] ?? -1)] ?? ''),
                    default => null,
                };
            } catch (TeamMembershipException $exception) {
                throw new OrderTeamException($exception->getMessage(), $index);
            }

            if ($team) {
                $codes[$index] = $team->getInviteCode();
            }
        }
    }

    /**
     * @throws TeamMembershipException
     */
    private function join(AttendeeDomainObject $attendee, $product, string $code)
    {
        if (trim($code) === '') {
            throw new TeamMembershipException(__('Enter the team code.'));
        }

        return $this->teamService->join($attendee, $product, $code);
    }
}
