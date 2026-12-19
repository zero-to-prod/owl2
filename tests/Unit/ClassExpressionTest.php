<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\AxiomFactory;
use Zerotoprod\Owl2\Declaration;
use Zerotoprod\Owl2\DataSomeValuesFrom;
use Zerotoprod\Owl2\ObjectMinCardinality;
use Zerotoprod\Owl2\ObjectSomeValuesFrom;
use Zerotoprod\Owl2\DatatypeRestriction;
use Zerotoprod\Owl2\EntityType;
use Zerotoprod\Owl2\InverseObjectProperty;
use Zerotoprod\Owl2\Vocabulary;

class ClassExpressionTest extends TestCase
{
    public function testObjectSomeValuesFromAndItsRdfBlock(): void
    {
        // §8.2.1 — https://www.w3.org/TR/owl2-syntax/#Existential_Quantification
        // — ObjectSomeValuesFrom( a:fatherOf a:Man ) with its RDF block:
        // _:x rdf:type owl:Restriction . _:x owl:onProperty a:fatherOf .
        // _:x owl:someValuesFrom a:Man . (Figure 8).
        $expr = ObjectSomeValuesFrom::from([
            'rdf:type' => ['http://www.w3.org/2002/07/owl#Restriction'],
            'http://www.w3.org/2002/07/owl#onProperty' => ['a:fatherOf'],
            'http://www.w3.org/2002/07/owl#someValuesFrom' => ['a:Man'],
        ]);
        self::assertSame('a:fatherOf', $expr->property);
        self::assertSame('a:Man', $expr->class);
        // The inverse object property expression hydrates from its bag shape.
        $inverse = ObjectSomeValuesFrom::from([
            'http://www.w3.org/2002/07/owl#onProperty' => [['http://www.w3.org/2002/07/owl#inverseOf' => ['a:fatherOf']]],
            'http://www.w3.org/2002/07/owl#someValuesFrom' => ['a:Man'],
        ]);
        self::assertInstanceOf(InverseObjectProperty::class, $inverse->property);
        self::assertSame('a:fatherOf', $inverse->property->objectProperty);
    }

    public function testObjectMinCardinalityAppliesTheOwlThingDefault(): void
    {
        // §8.3.1 — https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality —
        // ObjectMinCardinality( 2 a:fatherOf a:Man ); "If CE is missing, it is
        // taken to be owl:Thing" — the cast applies the default, so a hydrated
        // unqualified restriction has owl:Thing as its qualifier.
        $qualified = ObjectMinCardinality::from([
            ObjectMinCardinality::cardinality => '2',
            ObjectMinCardinality::property => ['a:fatherOf'],
            ObjectMinCardinality::classExpression => ['a:Man'],
        ]);
        self::assertSame(2, $qualified->cardinality);
        self::assertSame('a:fatherOf', $qualified->property);
        self::assertSame('a:Man', $qualified->class);
        $unqualified = ObjectMinCardinality::from([
            ObjectMinCardinality::cardinality => '2',
            ObjectMinCardinality::property => ['a:fatherOf'],
        ]);
        self::assertSame(Vocabulary::Thing, $unqualified->class);
    }

    public function testDataSomeValuesFromPreservesTheOrderedDpeList(): void
    {
        // §8.4.1 — https://www.w3.org/TR/owl2-syntax/#Existential_Quantification_2
        // — n-ary existential quantification: the data property expressions
        // form an {ordered,nonunique} association (§2.1) whose positions pair
        // with the tuple arity of the data range, so the order is preserved.
        $nary = DataSomeValuesFrom::from([
            DataSomeValuesFrom::properties => ['a:hasAge', 'a:hasWeight'],
            DataSomeValuesFrom::dataRange => 'http://www.w3.org/2001/XMLSchema#integer',
        ]);
        self::assertSame(['a:hasAge', 'a:hasWeight'], $nary->properties);
        self::assertSame('http://www.w3.org/2001/XMLSchema#integer', $nary->dataRange);
    }

    public function testUnaryDataSomeValuesFromWithADatatypeRestriction(): void
    {
        // §8.4.1's example — DataSomeValuesFrom( a:hasAge
        // DatatypeRestriction( xsd:integer xsd:maxExclusive "20"^^xsd:integer ) )
        // — "contains exactly those individuals that are connected by a:hasAge
        // to literals whose data value is less than 20".
        $expr = DataSomeValuesFrom::from([
            DataSomeValuesFrom::properties => ['a:hasAge'],
            DataSomeValuesFrom::dataRange => [
                DatatypeRestriction::datatype => ['http://www.w3.org/2001/XMLSchema#integer'],
                DatatypeRestriction::facets => [
                    ['http://www.w3.org/2001/XMLSchema#maxExclusive' => [['type' => 'literal', 'value' => '20', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer']]],
                ],
            ],
        ]);
        self::assertInstanceOf(DatatypeRestriction::class, $expr->dataRange);
        self::assertSame('http://www.w3.org/2001/XMLSchema#integer', $expr->dataRange->datatype);
        self::assertCount(1, $expr->dataRange->facets);
    }

    public function testTheFactoryRoutesRestrictionBagsToTheClassExpressionFamily(): void
    {
        // §2.9 — rdf:type owl:Restriction-shaped bags are class expressions,
        // not axioms, and route to the ClassExpression family.
        $expression = AxiomFactory::classExpression([
            'rdf:type' => ['http://www.w3.org/2002/07/owl#Restriction'],
            'http://www.w3.org/2002/07/owl#onProperty' => ['a:fatherOf'],
            'http://www.w3.org/2002/07/owl#someValuesFrom' => ['a:Man'],
        ]);
        self::assertInstanceOf(ObjectSomeValuesFrom::class, $expression);
    }

    public function testDeclarationPairsTheEntityTypeWithTheEntity(): void
    {
        // §5.8 — https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
        // — Declaration( Class( a:Person ) ); the RDF block: a:Person
        // rdf:type owl:Class .
        $declaration = Declaration::from([
            Declaration::entityType => 'Class',
            Declaration::entity => ['a:Person'],
        ]);
        self::assertSame(EntityType::Class_, $declaration->entityType);
        self::assertSame('a:Person', $declaration->entity);
    }
}