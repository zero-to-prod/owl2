<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Rdf\Iri;
use Zerotoprod\Rdf\Literal;
use Zerotoprod\Rdf\LiteralKind;
use Zerotoprod\Owl2\OwlIndividual;

/**
 * The individuals annotation channel (moved from zero-to-prod/ontology's RuntimeTest with the code):
 * the values are the zero-to-prod/rdf term value objects, so a literal's language tag and datatype IRI
 * survive the generator (representing-rdf-concepts-in-php.md §2.9 wiring), and the xsd cast reads them.
 */
class IndividualAnnotationsTest extends TestCase
{
    public function testAnnotationTermsCarryKindLanguageAndDatatype(): void
    {
        // The values are the zero-to-prod/rdf term value objects (representing-rdf-concepts-in-php.md §2.9 wiring):
        // a literal's datatype IRI and language tag survive, so no parallel `datatypes` array re-derives them.
        $owl = new OwlIndividual('urn:ind', 'Individual', annotations: [
            'urn:label' => [
                new Literal('English label', language: 'en'),          // language-tagged: datatype is rdf:langString (the §3.3 iff rule)
                new Literal('18', datatype: 'http://www.w3.org/2001/XMLSchema#integer'),
                new Literal('plain'),                                  // simple literal: no datatype IRI is asserted
                new Iri('urn:linked'),                                 // IRI values stay IRIs, never conflated with a literal of the same string
            ],
        ]);
        $values = $owl->annotation('urn:label');
        self::assertEquals([
            new Literal('English label', language: 'en'),
            new Literal('18', datatype: 'http://www.w3.org/2001/XMLSchema#integer'),
            new Literal('plain'),
            new Iri('urn:linked'),
        ], $values, 'asserted order without inherited values');
        self::assertSame(LiteralKind::LanguageTagged, $values[0]->kind);
        self::assertSame('http://www.w3.org/1999/02/22-rdf-syntax-ns#langString', $values[0]->datatype);
        self::assertSame('en', $values[0]->language);
        self::assertSame(LiteralKind::Simple, $values[2]->kind);
        self::assertNull($values[2]->datatype, 'the xsd:string sugar is not minted into an asserted IRI');
        self::assertSame('urn:linked', $values[3]->value);

        // RDF terms are "distinct and distinguishable" (§3.1): the IRI and the plain literal of the same
        // string stay distinct terms, and the merge with inherited values deduplicates within one kind only.
        $merged = (new OwlIndividual('urn:ind2', 'Individual',
            annotations: ['urn:label' => [new Literal('plain'), new Iri('urn:linked')]],
            inherited: ['urn:label' => [new Literal('plain'), new Literal('x', language: 'en')]]))->annotation('urn:label');
        self::assertSame(['plain', 'urn:linked', 'x'], array_map(
            static fn (Iri|Literal $t): string => $t->value, $merged));
        self::assertCount(3, $merged, 'the duplicate plain literal collapsed; the IRI and language-tagged literal stayed');
    }

    public function testTypedAnnotationReadsTheLiteralDatatype(): void
    {
        $owl = new OwlIndividual('urn:ind', 'Individual', annotations: [
            'urn:flag' => [
                new Literal('true', datatype: 'http://www.w3.org/2001/XMLSchema#boolean'),
                new Literal('0', datatype: 'http://www.w3.org/2001/XMLSchema#boolean'),
            ],
            'urn:when' => [
                new Literal('2024-01-02T03:04:05Z', datatype: 'http://www.w3.org/2001/XMLSchema#dateTime'),
                new Literal('2024-01-02', datatype: 'http://www.w3.org/2001/XMLSchema#date'),
            ],
            'urn:linked' => [new Iri('urn:z')],
            'urn:label' => [new Literal('text', language: 'en')],
        ]);
        self::assertSame([true, false], $owl->typedAnnotation('urn:flag'));
        self::assertEquals([new \DateTimeImmutable('2024-01-02T03:04:05Z'), new \DateTimeImmutable('2024-01-02')], $owl->typedAnnotation('urn:when'));
        self::assertSame(['urn:z'], $owl->typedAnnotation('urn:linked'));
        self::assertSame(['text'], $owl->typedAnnotation('urn:label'), 'language-tagged strings stay lexical');
    }
}