<?php

namespace Tests\Unit\Services\Domain\Organizer\PageImport;

use Carbon\CarbonImmutable;
use HiEvents\Services\Domain\Assistant\AssistantModelService;
use HiEvents\Services\Domain\Assistant\AssistantUsageService;
use HiEvents\Services\Domain\Organizer\PageImport\PageTextWriter;
use HiEvents\Services\Infrastructure\Anthropic\AnthropicClientFactory;
use Mockery as m;
use Psr\Log\LoggerInterface;
use ReflectionMethod;
use Tests\TestCase;

class PageTextWriterTest extends TestCase
{
    private function event(array $json): ?array
    {
        $writer = new PageTextWriter(
            m::mock(AnthropicClientFactory::class),
            m::mock(AssistantModelService::class),
            m::mock(AssistantUsageService::class),
            m::mock(LoggerInterface::class),
        );

        return (new ReflectionMethod($writer, 'event'))->invoke($writer, $json);
    }

    private function found(array $overrides = []): array
    {
        return array_merge([
            'found' => true,
            'title' => 'Backyard 24H',
            'category' => 'SPORTS',
            'start' => '2027-11-20 11:00',
            'end' => '2027-11-21 11:30',
            'venue' => 'Centre UFit',
            'address' => '8340, rue Bombardier',
            'city' => 'Montréal',
            'postal' => 'H1J 1A6',
            'description' => ['Une boucle de 6,7 km.', ''],
            'tickets' => [['title' => 'Coureur', 'price' => '95,50 $', 'description' => ''], ['title' => 'Bénévole', 'price' => '', 'description' => '']],
            'options' => [['title' => 'T-shirt', 'price' => '67', 'description' => 'Noir']],
        ], $overrides);
    }

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 10:00', 'America/Toronto'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function testAnUpcomingEventIsKeptAsIs(): void
    {
        $event = $this->event($this->found());

        $this->assertSame('2027-11-20 11:00', $event['start']);
        $this->assertSame('2027-11-21 11:30', $event['end']);
        $this->assertFalse($event['moved_to_next_year']);
        $this->assertSame('SPORTS', $event['category']);
        $this->assertSame('<p>Une boucle de 6,7 km.</p>', $event['description']);
        $this->assertSame(['venue' => 'Centre UFit', 'address' => '8340, rue Bombardier', 'city' => 'Montréal', 'postal' => 'H1J 1A6'], $event['location']);
        $this->assertSame(95.5, $event['tickets'][0]['price']);
        $this->assertNull($event['tickets'][1]['price']);
        $this->assertSame(67.0, $event['options'][0]['price']);
    }

    public function testAPastEventMovesToTheSameWeekdayNextYear(): void
    {
        $event = $this->event($this->found(['start' => '2026-11-21 11:00', 'end' => '2026-11-22 11:00']));

        $this->assertSame('2027-11-20 11:00', $event['start']);
        $this->assertSame('2027-11-21 11:00', $event['end']);
        $this->assertTrue($event['moved_to_next_year']);
    }

    public function testNoEventWithoutATitleOrADate(): void
    {
        $this->assertNull($this->event($this->found(['found' => false])));
        $this->assertNull($this->event($this->found(['start' => 'samedi'])));
        $this->assertNull($this->event($this->found(['title' => ' '])));
    }

    public function testAnUnknownCategoryAndABadEndAreDropped(): void
    {
        $event = $this->event($this->found(['category' => 'RACE', 'end' => '2027-11-20 10:00']));

        $this->assertSame('OTHER', $event['category']);
        $this->assertNull($event['end']);
    }
}
