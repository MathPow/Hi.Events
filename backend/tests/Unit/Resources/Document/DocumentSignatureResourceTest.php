<?php

namespace Tests\Unit\Resources\Document;

use HiEvents\DomainObjects\DocumentSignatureDomainObject;
use HiEvents\Resources\Document\DocumentSignatureResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class DocumentSignatureResourceTest extends TestCase
{
    public function test_it_includes_what_the_attendee_filled_in(): void
    {
        $blocks = [
            ['id' => 'b1', 'type' => 'field', 'label' => 'Contact', 'required' => true],
            ['id' => 'b2', 'type' => 'checkbox', 'required' => false],
        ];

        $copy = (new DocumentSignatureDomainObject())
            ->setId(5)
            ->setAttendeeId(9)
            ->setOrderId(3)
            ->setTitle('Fiche')
            ->setSigningMode('ONLINE')
            ->setBlocks($blocks)
            ->setAnswers(['b1' => 'Sylvain', 'b2' => true])
            ->setAutoValues(['participant_name' => 'Mathys']);

        $resource = (new DocumentSignatureResource($copy))->toArray(Request::create('/'));

        $this->assertSame($blocks, $resource['blocks']);
        $this->assertEquals((object) ['b1' => 'Sylvain', 'b2' => true], $resource['answers']);
        $this->assertEquals((object) ['participant_name' => 'Mathys'], $resource['auto_values']);
    }

    public function test_an_unsigned_copy_has_empty_answers(): void
    {
        $copy = (new DocumentSignatureDomainObject())
            ->setId(6)
            ->setAttendeeId(9)
            ->setOrderId(3)
            ->setTitle('A imprimer')
            ->setSigningMode('PRINT')
            ->setBlocks([]);

        $resource = (new DocumentSignatureResource($copy))->toArray(Request::create('/'));

        $this->assertEquals(new \stdClass(), $resource['answers']);
    }
}
