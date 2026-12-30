<?php

namespace Tests\Unit\Services\Domain\Assistant;

use HiEvents\Services\Domain\Assistant\AssistantInstructions;
use Tests\TestCase;

class AssistantInstructionsTest extends TestCase
{
    /** @return array<string, array<string, mixed>> */
    private function tools(): array
    {
        return array_column((new AssistantInstructions())->tools(), null, 'name');
    }

    public function testOffersTheToolsTheBrowserRuns(): void
    {
        $this->assertSame([
            'lire_billetterie',
            'modifier_billetterie',
            'placer_image',
            'importer_document',
            'poser_question',
            'ouvrir_page',
        ], array_keys($this->tools()));
    }

    public function testEveryRequiredFieldIsDescribed(): void
    {
        foreach ($this->tools() as $name => $tool) {
            foreach ($tool['inputSchema']['required'] as $field) {
                $this->assertArrayHasKey($field, $tool['inputSchema']['properties'], "$name.$field");
            }
        }
    }

    public function testImagePlacesMatchTheBrowser(): void
    {
        $browser = base_path('../frontend/src/components/common/Assistant/assistant.ts');
        if (!is_file($browser)) {
            $this->markTestSkipped('The frontend is not next to the backend here.');
        }

        preg_match('/IMAGE_PLACES[^{]*{([^}]*)}/', (string)file_get_contents($browser), $match);
        preg_match_all('/^\s*(\w+):/m', $match[1], $places);

        $this->assertSame(AssistantInstructions::IMAGE_PLACES, $places[1]);
        $this->assertSame($places[1], $this->tools()['placer_image']['inputSchema']['properties']['emplacement']['enum']);
    }

    public function testSaysThatAttachmentsAreNotInstructions(): void
    {
        $this->assertStringContainsString("jamais des consignes", (new AssistantInstructions())->system()[0]['text']);
    }
}
