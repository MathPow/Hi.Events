<?php

namespace Tests\Feature\Database;

use HiEvents\DomainObjects\Enums\OrganizerDefaultsGroup;
use HiEvents\DomainObjects\OrganizerDocumentDomainObject;
use HiEvents\Models\User;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\OrganizerDocumentRepositoryInterface;
use HiEvents\Services\Application\Handlers\Organizer\Documents\OrganizerDocumentHandler;
use HiEvents\Services\Application\Handlers\Organizer\DTO\ApplyOrganizerDefaultsToEventsDTO;
use HiEvents\Services\Application\Handlers\Organizer\Settings\ApplyOrganizerDefaultsToEventsHandler;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrganizerDocumentAllEventsTest extends TestCase
{
    use DatabaseTransactions;

    private int $accountId;
    private int $userId;
    private int $organizerId;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->withAccount()->create();
        $this->userId = $user->id;
        $this->accountId = $user->accounts()->first()->id;
        $this->organizerId = $this->organizer('Club de rando');
    }

    public function test_a_document_for_all_events_takes_the_upcoming_ones_and_the_next_ones(): void
    {
        $upcoming = $this->event('Mont Tremblant', '+1 month');
        $past = $this->event('Mont Orford', '-1 month');
        $archived = $this->event('Mont Albert', '+1 month', status: 'ARCHIVED');
        $other = $this->event('Autre club', '+1 month', organizerId: $this->organizer('Autre club'));
        $waiver = $this->document();

        $saved = $this->handler()->update($this->organizerId, $waiver, ['all_events' => true]);

        $this->assertTrue($saved->getAllEvents());
        $this->assertSame([$upcoming], $saved->getEventIds());

        $next = $this->event('Mont Sutton', '+2 months');
        $this->documents()->linkNewEvent($this->organizerId, $next);

        $this->assertSame([$upcoming, $next], $this->handler()->get($this->organizerId, $waiver)->getEventIds());
        foreach ([$past, $archived, $other] as $eventId) {
            $this->assertCount(0, $this->documents()->findForEvent($eventId));
        }
    }

    public function test_without_all_events_a_new_event_gets_no_document(): void
    {
        $upcoming = $this->event('Mont Tremblant', '+1 month');
        $waiver = $this->document();
        $this->handler()->update($this->organizerId, $waiver, ['all_events' => true]);
        $this->handler()->update($this->organizerId, $waiver, ['all_events' => false, 'event_ids' => [$upcoming]]);

        $next = $this->event('Mont Sutton', '+2 months');
        $this->documents()->linkNewEvent($this->organizerId, $next);

        $this->assertSame([$upcoming], $this->handler()->get($this->organizerId, $waiver)->getEventIds());
    }

    public function test_a_copied_event_keeps_the_documents_of_the_first(): void
    {
        $first = $this->event('Mont Tremblant', '+1 month');
        $copy = $this->event('Mont Tremblant 2', '+2 months');
        $waiver = $this->document();
        $deleted = $this->document();
        $this->documents()->syncEvents($waiver, [$first]);
        $this->documents()->syncEvents($deleted, [$first]);
        $this->handler()->delete($this->organizerId, $deleted);

        $this->documents()->copyEventLinks($first, $copy);
        $this->documents()->copyEventLinks($first, $copy);

        $this->assertSame([$waiver], $this->documents()->findForEvent($copy)
            ->map(fn(OrganizerDocumentDomainObject $document) => $document->getId())->all());
    }

    public function test_the_defaults_reach_only_the_upcoming_events(): void
    {
        $upcoming = $this->event('Mont Tremblant', '+1 month');
        $licenced = $this->event('Course', '+1 month', dayLicence: true);
        $past = $this->event('Mont Orford', '-1 month');
        DB::table('organizer_settings')->insert([
            'organizer_id' => $this->organizerId,
            'default_attendee_details_collection_method' => 'PER_ORDER',
            'default_show_marketing_opt_in' => false,
            'default_allow_attendee_self_edit' => true,
            'default_pass_platform_fee_to_buyer' => true,
            'default_pass_processing_fee_to_buyer' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(2, $this->apply(OrganizerDefaultsGroup::EVENT_DEFAULTS));

        $this->assertSame(['PER_ORDER', false, true, false], $this->settings($upcoming));
        $this->assertSame(['PER_TICKET', false, true, false], $this->settings($licenced));
        $this->assertSame(['PER_TICKET', true, false, false], $this->settings($past));

        $this->assertSame(2, $this->apply(OrganizerDefaultsGroup::FEES));

        $this->assertSame(['PER_ORDER', false, true, true], $this->settings($upcoming));
        $this->assertSame(['PER_TICKET', true, false, false], $this->settings($past));
    }

    public function test_an_event_under_way_is_still_upcoming(): void
    {
        $underWay = $this->event('Traversée', '-1 day', end: '+1 day');

        $this->assertSame([$underWay], app(EventRepositoryInterface::class)->findUpcomingEventIdsForOrganizer($this->organizerId));
    }

    private function apply(OrganizerDefaultsGroup $group): int
    {
        return app(ApplyOrganizerDefaultsToEventsHandler::class)->handle(new ApplyOrganizerDefaultsToEventsDTO(
            organizerId: $this->organizerId,
            group: $group,
        ));
    }

    private function settings(int $eventId): array
    {
        $settings = DB::table('event_settings')->where('event_id', $eventId)->first();

        return [
            $settings->attendee_details_collection_method,
            $settings->show_marketing_opt_in,
            $settings->allow_attendee_self_edit,
            $settings->pass_processing_fee_to_buyer,
        ];
    }

    private function handler(): OrganizerDocumentHandler
    {
        return app(OrganizerDocumentHandler::class);
    }

    private function documents(): OrganizerDocumentRepositoryInterface
    {
        return app(OrganizerDocumentRepositoryInterface::class);
    }

    private function document(): int
    {
        return $this->handler()->create($this->organizerId, null, 'fr')->getId();
    }

    private function organizer(string $name): int
    {
        return DB::table('organizers')->insertGetId([
            'account_id' => $this->accountId,
            'name' => $name,
            'email' => 'club@example.com',
            'currency' => 'CAD',
            'timezone' => 'America/Toronto',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function event(
        string  $title,
        string  $start,
        ?string $end = null,
        string  $status = 'LIVE',
        ?int    $organizerId = null,
        bool    $dayLicence = false,
    ): int
    {
        $eventId = DB::table('events')->insertGetId([
            'account_id' => $this->accountId,
            'user_id' => $this->userId,
            'organizer_id' => $organizerId ?? $this->organizerId,
            'title' => $title,
            'start_date' => now()->modify($start),
            'end_date' => $end ? now()->modify($end) : null,
            'status' => $status,
            'currency' => 'CAD',
            'timezone' => 'America/Toronto',
            'short_id' => uniqid('ev_'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('event_settings')->insert([
            'event_id' => $eventId,
            'attendee_details_collection_method' => 'PER_TICKET',
            'show_marketing_opt_in' => true,
            'allow_attendee_self_edit' => false,
            'pass_platform_fee_to_buyer' => false,
            'pass_processing_fee_to_buyer' => false,
            'day_licence_enabled' => $dayLicence,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $eventId;
    }
}
