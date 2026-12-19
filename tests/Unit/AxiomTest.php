<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\SubClassOf;
use Zerotoprod\Owl2\SubObjectPropertyOf;
use Zerotoprod\Owl2\ObjectPropertyChain;
use Zerotoprod\Owl2\HasKey;
use Zerotoprod\Owl2\DifferentIndividuals;
use Zerotoprod\Owl2\NegativeObjectPropertyAssertion;
use Zerotoprod\Owl2\AxiomFactory;
use Zerotoprod\Owl2\Vocabulary;

class AxiomTest extends TestCase
{
    public function testSubClassOfHydratesFromItsRdfPredicateKey(): void
    {
        // §9.1.1 — https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms —
        // SubClassOf( a:Man a:Person ); the context key for the sub-class
        // expression is the RDF predicate rdfs:subClassOf.
        $axiom = SubClassOf::from([
            SubClassOf::subClass => ['a:Man'],
            SubClassOf::superClass => ['a:Person'],
        ]);
        self::assertSame('a:Man', $axiom->subClass);
        self::assertSame('a:Person', $axiom->superClass);
        self::assertSame([], $axiom->annotations);
    }

    public function testSubObjectPropertyOfChainFormPreservesTheCompositionOrder(): void
    {
        // §9.2.1 — https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
        // — SubObjectPropertyOf( ObjectPropertyChain( a:hasFather a:hasBrother )
        // a:hasUncle ); the RDF block serializes the chain with
        // owl:propertyChainAxiom, and the chain is an {ordered,nonunique}
        // association (§2.1) — the order IS the composition order.
        $axiom = SubObjectPropertyOf::from([
            'http://www.w3.org/2002/07/owl#propertyChainAxiom' => ['a:hasFather', 'a:hasBrother'],
            SubObjectPropertyOf::superProperty => ['a:hasUncle'],
        ]);
        self::assertInstanceOf(ObjectPropertyChain::class, $axiom->subProperty);
        self::assertSame(['a:hasFather', 'a:hasBrother'], $axiom->subProperty->properties);
        self::assertSame('a:hasUncle', $axiom->superProperty);
        // Fewer than two components violates the production.
        $this->expectException(\DomainException::class);
        ObjectPropertyChain::from([ObjectPropertyChain::properties => ['a:hasFather']]);
    }

    public function testHasKeyRequiresAtLeastOnePropertyExpression(): void
    {
        // §9.5 — https://www.w3.org/TR/owl2-syntax/#Keys — HasKey( owl:Thing
        // () ( a:hasSSN ) ): "In each such axiom in an OWL ontology, m or n
        // (or both) MUST be larger than zero."
        $axiom = HasKey::from([
            HasKey::classExpression => [Vocabulary::Thing],
            HasKey::objectProperties => [],
            HasKey::dataProperties => ['a:hasSSN'],
        ]);
        self::assertSame(Vocabulary::Thing, $axiom->class);
        self::assertSame([], $axiom->objectProperties);
        self::assertSame(['a:hasSSN'], $axiom->dataProperties);
        // The m-or-n MUST is enforced against both lists together.
        $this->expectException(\DomainException::class);
        HasKey::from([
            HasKey::classExpression => [Vocabulary::Thing],
            HasKey::objectProperties => [],
            HasKey::dataProperties => [],
        ]);
    }

    public function testDifferentIndividualsFromTheAllDifferentBag(): void
    {
        // §9.6.2 — https://www.w3.org/TR/owl2-syntax/#Individual_Inequality —
        // DifferentIndividuals( a:Peter a:Paul a:Mary ); the RDF block:
        // _:x rdf:type owl:AllDifferent . _:x owl:members ( a:Peter a:Paul
        // a:Mary ) . — the owl:members-keyed bag hydrates as an alternative
        // shape.
        $axiom = DifferentIndividuals::from([
            'rdf:type' => ['http://www.w3.org/2002/07/owl#AllDifferent'],
            'http://www.w3.org/2002/07/owl#members' => ['a:Peter', 'a:Paul', 'a:Mary'],
        ]);
        self::assertSame(['a:Peter', 'a:Paul', 'a:Mary'], $axiom->individuals);
    }

    public function testNegativeObjectPropertyAssertionFromItsReifiedBag(): void
    {
        // §9.6.5 — https://www.w3.org/TR/owl2-syntax/#Negative_Object_Property_Assertions
        // — the RDF block:
        //   _:x rdf:type owl:NegativePropertyAssertion .
        //   _:x owl:sourceIndividual a:Peter .
        //   _:x owl:assertionProperty a:hasDaughter .
        //   _:x owl:targetIndividual a:Meg .
        $axiom = NegativeObjectPropertyAssertion::from([
            'rdf:type' => ['http://www.w3.org/2002/07/owl#NegativePropertyAssertion'],
            'http://www.w3.org/2002/07/owl#sourceIndividual' => ['a:Peter'],
            'http://www.w3.org/2002/07/owl#assertionProperty' => ['a:hasDaughter'],
            'http://www.w3.org/2002/07/owl#targetIndividual' => ['a:Meg'],
        ]);
        self::assertSame('a:hasDaughter', $axiom->property);
        self::assertSame('a:Peter', $axiom->sourceIndividual);
        self::assertSame('a:Meg', $axiom->targetIndividual);
    }

    public function testTheFactoryResolvesAxiomKindsByPredicateAndDiscriminator(): void
    {
        // §2.9 — AxiomFactory::from resolves the family via the explicit
        // discriminator key or shape inference over the unambiguous predicates.
        $inferred = AxiomFactory::from([
            'axiom' => 'SubClassOf',
            SubClassOf::subClass => ['a:Man'],
            SubClassOf::superClass => ['a:Person'],
        ]);
        self::assertInstanceOf(SubClassOf::class, $inferred);
        self::assertInstanceOf(
            DifferentIndividuals::class,
            AxiomFactory::from([
                'rdf:type' => ['http://www.w3.org/2002/07/owl#AllDifferent'],
                'http://www.w3.org/2002/07/owl#members' => ['a:Peter', 'a:Paul'],
            ])
        );
        $this->expectException(\DomainException::class);
        AxiomFactory::from(['rdf:type' => ['http://www.w3.org/2002/07/owl#Restriction']]);
    }
}