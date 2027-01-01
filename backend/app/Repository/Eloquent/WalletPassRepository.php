<?php

namespace HiEvents\Repository\Eloquent;

use HiEvents\DomainObjects\Enums\WalletPlatform;
use HiEvents\DomainObjects\WalletPassDomainObject;
use HiEvents\Models\WalletPass;
use HiEvents\Repository\Interfaces\WalletPassRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * @extends BaseRepository<WalletPassDomainObject>
 */
class WalletPassRepository extends BaseRepository implements WalletPassRepositoryInterface
{
    // The organizer can still correct an event that just ended.
    private const DAYS_AFTER_EVENT = 2;

    protected function getModel(): string
    {
        return WalletPass::class;
    }

    public function getDomainObject(): string
    {
        return WalletPassDomainObject::class;
    }

    public function findToCheck(int $limit): Collection
    {
        $results = $this->model
            ->select('wallet_passes.*')
            ->join('events', 'events.id', '=', 'wallet_passes.event_id')
            ->whereNull('events.deleted_at')
            ->whereRaw(
                '(COALESCE(events.end_date, events.start_date) IS NULL OR COALESCE(events.end_date, events.start_date) > ?)',
                [now()->subDays(self::DAYS_AFTER_EVENT)->toDateTimeString()],
            )
            ->where(fn (Builder $query) => $query
                ->where('wallet_passes.platform', WalletPlatform::GOOGLE->name)
                ->orWhereHas('wallet_pass_devices'))
            ->orderBy('wallet_passes.checked_at')
            ->orderBy('wallet_passes.id')
            ->limit($limit)
            ->get();
        $this->resetModel();

        return $this->handleResults($results);
    }

    public function findForDevice(string $deviceLibraryIdentifier, ?string $updatedSince): Collection
    {
        $results = $this->model
            ->where('platform', WalletPlatform::APPLE->name)
            ->whereHas('wallet_pass_devices', fn (Builder $query) => $query
                ->where('device_library_identifier', $deviceLibraryIdentifier))
            ->when($updatedSince, fn (Builder $query) => $query->where('content_updated_at', '>=', $updatedSince))
            ->get();
        $this->resetModel();

        return $this->handleResults($results);
    }
}
