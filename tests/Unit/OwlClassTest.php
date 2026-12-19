<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\OwlClass;
use Zerotoprod\Rdfs\ClassKind;

#[OwlClass('urn:a', label: ['A'], annotations: ['urn:note' => ['x'], 'urn:when' => ['2024-01-02T00:00:00Z']])]
interface A {}

class OwlClassTest extends TestCase
{
    public function testOwlClassOfReadsTheAttribute(): void
    {
        $a = OwlClass::of(A::class);
        self::assertSame('urn:a', $a->iri());
        self::assertSame(['A'], $a->label());
        self::assertSame(['x'], $a->annotations()['urn:note']);
        self::assertSame(['2024-01-02T00:00:00Z'], $a->annotations()['urn:when']);
    }

    public function testOwlClassHydratesFromRdfContext(): void
    {
        $iri = 'https://example.org/ontology/CommonCoreOntologies/ArbitraryIdentifier';
        $c = OwlClass::from([
            'iri' => $iri,
            'http://www.w3.org/1999/02/22-rdf-syntax-ns#type' => ['http://www.w3.org/2002/07/owl#Class'],
            'http://www.w3.org/2000/01/rdf-schema#subClassOf' => ['https://example.org/ontology/CommonCoreOntologies/NonNameIdentifier'],
            'http://www.w3.org/2000/01/rdf-schema#label' => ['Arbitrary Identifier'],
            'http://www.w3.org/2004/02/skos/core#altLabel' => ['Arbitrary ID'],
            'http://www.w3.org/2004/02/skos/core#definition' => [
                'A Non-Name Identifier that consists of a string of characters that does not follow an encoding system.',
            ],
        ]);
        self::assertSame(ClassKind::Named, $c->type());
        self::assertSame(['https://example.org/ontology/CommonCoreOntologies/NonNameIdentifier'], $c->subClassOf());
        self::assertSame(['Arbitrary Identifier'], $c->label());
        self::assertSame(
            ['A Non-Name Identifier that consists of a string of characters that does not follow an encoding system.'],
            $c->annotations()['http://www.w3.org/2004/02/skos/core#definition']
        );
        // Disjointness is symmetric (Table 5.9): the sibling term holds the assertion; this term does not.
        $sibling = OwlClass::from([
            'iri' => 'https://example.org/ontology/CommonCoreOntologies/CodeIdentifier',
            'http://www.w3.org/1999/02/22-rdf-syntax-ns#type' => ['http://www.w3.org/2002/07/owl#Class'],
            'http://www.w3.org/2002/07/owl#disjointWith' => [$iri],
            'http://www.w3.org/2000/01/rdf-schema#label' => ['Code Identifier'],
        ]);
        self::assertSame([$iri], $sibling->disjointWith());
        self::assertSame([], $c->disjointWith());
    }

    public function testOwlClassConstructorRoutesThroughDescribe(): void
    {
        $c = new OwlClass(
            iri: 'https://example.org/ontology/CommonCoreOntologies/ArbitraryIdentifier',
            type: ClassKind::Named,
            subClassOf: ['https://example.org/ontology/CommonCoreOntologies/NonNameIdentifier'],
            label: ['Arbitrary Identifier'],
            annotations: [
                'http://www.w3.org/2004/02/skos/core#altLabel' => ['Arbitrary ID'],
                'http://www.w3.org/2004/02/skos/core#definition' => [
                    'A Non-Name Identifier that consists of a string of characters that does not follow an encoding system.',
                ],
            ],
        );
        self::assertSame(ClassKind::Named, $c->type());
        self::assertSame(['https://example.org/ontology/CommonCoreOntologies/NonNameIdentifier'], $c->subClassOf());
        self::assertSame(['Arbitrary Identifier'], $c->label());
        self::assertSame(
            ['A Non-Name Identifier that consists of a string of characters that does not follow an encoding system.'],
            $c->annotations()['http://www.w3.org/2004/02/skos/core#definition']
        );
        self::assertSame(
            ['Arbitrary ID'],
            $c->annotations()['http://www.w3.org/2004/02/skos/core#altLabel']
        );
        // Untyped term: Named = IC fallback (Table 5.2: rdfs:Class = IC); absent subClassOf ⇒ null (open world).
        $untyped = new OwlClass(iri: 'urn:untyped');
        self::assertSame(ClassKind::Named, $untyped->type());
        self::assertNull($untyped->subClassOf());
        self::assertFalse($untyped->deprecated());
    }

    public function testDatatypeAndClassTypingIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        OwlClass::from([
            'iri' => 'urn:both',
            'http://www.w3.org/1999/02/22-rdf-syntax-ns#type' => [
                'http://www.w3.org/2000/01/rdf-schema#Datatype',
                'http://www.w3.org/2002/07/owl#Class',
            ],
        ]);
    }

    public function testRestrictionKind(): void
    {
        // owl:Restriction ⊆ IC (Table 5.2 —
        // https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes;
        // axiomatic parent owl:Class, Table 6.1) — the kind of restriction
        // nodes, more specific than Named = rdfs:Class = IC.
        $restriction = OwlClass::from([
            'iri' => 'urn:anon-restriction',
            'http://www.w3.org/1999/02/22-rdf-syntax-ns#type' => [ClassKind::Restriction->value],
        ]);
        self::assertSame(ClassKind::Restriction, $restriction->type());
    }
}
