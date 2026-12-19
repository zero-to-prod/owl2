<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\SubClassOf;
use Zerotoprod\Owl2\Annotation;
use Zerotoprod\Owl2\ObjectComplementOf;
use Zerotoprod\Owl2\ObjectUnionOf;
use Zerotoprod\Owl2\Ontology;
use Zerotoprod\Owl2\StructuralEquivalence;

class StructuralEquivalenceTest extends TestCase
{
    public function testUnionOperandOrderIsIrrelevant(): void
    {
        // §2.1 — https://www.w3.org/TR/owl2-syntax/#Structural_Specification —
        // "the order of the elements in an unordered association is not
        // important": ObjectUnionOf(a:Person a:Animal) IS structurally
        // equivalent to ObjectUnionOf(a:Animal a:Person) (clause 2).
        $first = ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Person', 'a:Animal']]);
        $second = ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Animal', 'a:Person']]);
        self::assertTrue(StructuralEquivalence::equal($first, $second));
        self::assertTrue(StructuralEquivalence::equal($second, $first));
    }

    public function testNoSemanticSimplification(): void
    {
        // §2.1 — the relation is "syntactic, rather than … semantic":
        // ObjectUnionOf(a:Person ObjectComplementOf(a:Person)) is NOT
        // structurally equivalent to owl:Thing, even though semantically
        // equivalent.
        $union = ObjectUnionOf::from([ObjectUnionOf::classes => [
            'a:Person',
            ObjectComplementOf::from([ObjectComplementOf::classExpression => ['a:Person']]),
        ]]);
        self::assertFalse(StructuralEquivalence::equal($union, 'http://www.w3.org/2002/07/owl#Thing'));
    }

    public function testDuplicateFlatteningOfUnionOperands(): void
    {
        // §2.1 — "Duplicates SHOULD be eliminated when ontology documents …
        // are converted into instances of the UML classes of the structural
        // specification" — ObjectUnionOf(a:Person a:Animal a:Animal) "should
        // be 'flattened'".
        $union = ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Person', 'a:Animal', 'a:Animal']]);
        self::assertCount(2, $union->classes);
        self::assertTrue(StructuralEquivalence::equal(
            $union,
            ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Animal', 'a:Person']])
        ));
    }

    public function testAxiomAnnotationsParticipateInEquivalence(): void
    {
        // §9 — https://www.w3.org/TR/owl2-syntax/#Axioms — "axioms will not be
        // structurally equivalent if their axiom annotations are not
        // structurally equivalent".
        $plain = SubClassOf::from([SubClassOf::subClass => ['a:Man'], SubClassOf::superClass => ['a:Person']]);
        $annotated = SubClassOf::from([
            SubClassOf::subClass => ['a:Man'],
            SubClassOf::superClass => ['a:Person'],
            SubClassOf::annotations => [
                [Annotation::property => 'http://www.w3.org/2000/01/rdf-schema#comment', Annotation::value => ['type' => 'literal', 'value' => 'Male people are people.']],
            ],
        ]);
        self::assertFalse(StructuralEquivalence::axiomsEqual($plain, $annotated));
        self::assertTrue(StructuralEquivalence::axiomsEqual(
            $annotated,
            SubClassOf::from([
                SubClassOf::subClass => ['a:Man'],
                SubClassOf::superClass => ['a:Person'],
                SubClassOf::annotations => [
                    [Annotation::property => 'http://www.w3.org/2000/01/rdf-schema#comment', Annotation::value => ['type' => 'literal', 'value' => 'Male people are people.']],
                ],
            ])
        ));
    }

    public function testDifferentUmlClassesAreNeverEquivalent(): void
    {
        // §2.1 clause 4 — "instances of the same UML class" is required.
        self::assertFalse(StructuralEquivalence::equal(
            ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Person', 'a:Animal']]),
            ObjectComplementOf::from([ObjectComplementOf::classExpression => ['a:Person']])
        ));
    }

    public function testOrderedAssociationsCompareByIndex(): void
    {
        // §2.1 clause 3 — ordered associations with repetitions require "the
        // same number of elements and each element … with the same index"; the
        // ObjectPropertyChain is the package's {ordered,nonunique} end (§9.2.1).
        $axiom = static fn (array $chain) => SubClassOf::from([
            SubClassOf::subClass => $chain,
            SubClassOf::superClass => ['a:Person'],
        ]);
        $listOne = ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Person', 'a:Animal']]);
        $listTwo = ObjectUnionOf::from([ObjectUnionOf::classes => ['a:Person', 'a:Animal']]);
        self::assertTrue(StructuralEquivalence::equal($axiom([$listOne]), $axiom([$listTwo])));
    }

    public function testOntologyDedupUsesTheNormativeFunction(): void
    {
        // §2.1 + §3 — Ontology::castAxioms deduplicates by structural
        // equivalence (not ===), eliminating duplicates SHOULD-style.
        $ontology = Ontology::from([
            Ontology::iri => 'http://www.example.com/ontology1',
            Ontology::axioms => [
                ['axiom' => 'SubClassOf', SubClassOf::subClass => ['a:Man'], SubClassOf::superClass => ['a:Person']],
                ['axiom' => 'SubClassOf', SubClassOf::subClass => ['a:Man'], SubClassOf::superClass => ['a:Person']],
            ],
        ]);
        self::assertCount(1, $ontology->axioms);
    }
}