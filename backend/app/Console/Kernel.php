<?php

namespace HiEvents\Console;

use HiEvents\Jobs\Event\LocateEventsJob;
use HiEvents\Jobs\LiveTrack\PollLiveTracksJob;
use HiEvents\Jobs\LiveTrack\PurgeOldLiveTracksJob;
use HiEvents\Jobs\Message\SendScheduledMessagesJob;
use HiEvents\Jobs\Order\AnonymizeAbandonedOrdersJob;
use HiEvents\Jobs\Question\PurgeSensitiveAnswersJob;
use HiEvents\Jobs\Waitlist\OfferReleasedReservationsJob;
use HiEvents\Jobs\Waitlist\ProcessExpiredWaitlistOffersJob;
use HiEvents\Jobs\Wallet\RefreshWalletPassesJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job(new SendScheduledMessagesJob)->everyMinute()->withoutOverlapping();
        $schedule->job(new ProcessExpiredWaitlistOffersJob)->everyMinute()->withoutOverlapping();
        $schedule->job(new OfferReleasedReservationsJob)->everyMinute()->withoutOverlapping();
        $schedule->job(new AnonymizeAbandonedOrdersJob)->dailyAt('04:00')->withoutOverlapping();
        $schedule->job(new PurgeSensitiveAnswersJob)->dailyAt('04:30')->withoutOverlapping();
        $schedule->job(new LocateEventsJob)->everyTenMinutes()->withoutOverlapping();
        $schedule->job(new PollLiveTracksJob)->everyMinute()->withoutOverlapping();
        $schedule->job(new RefreshWalletPassesJob)->everyMinute()->withoutOverlapping();
        $schedule->job(new PurgeOldLiveTracksJob)->dailyAt('04:45')->withoutOverlapping();
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        include base_path('routes/console.php');
    }
}
