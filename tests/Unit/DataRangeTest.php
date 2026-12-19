<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\DatatypeRestriction;
use Zerotoprod\Owl2\FacetRestriction;
use Zerotoprod\Owl2\Facet;
use Zerotoprod\Owl2\Literal;

class DataRangeTest extends TestCase
{
    public function testDatatypeRestrictionWithConjunctiveFacetPairs(): void
    {
        // §7.5 — https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions —
        // DatatypeRestriction( xsd:integer xsd:minInclusive "5"^^xsd:integer
        // xsd:maxExclusive "10"^^xsd:integer ) "contains exactly the integers
        // 5, 6, 7, 8, and 9"; the RDF block serializes as
        //   _:x owl:onDatatype xsd:integer .
        //   _:x owl:withRestrictions ( _:y _:z ) .
        // with the facet values as triples — the context keys are those
        // predicates.
        $restriction = DatatypeRestriction::from([
            DatatypeRestriction::datatype => ['http://www.w3.org/2001/XMLSchema#integer'],
            DatatypeRestriction::facets => [
                ['http://www.w3.org/2001/XMLSchema#minInclusive' => [['type' => 'literal', 'value' => '5', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer']]],
                ['http://www.w3.org/2001/XMLSchema#maxExclusive' => [['type' => 'literal', 'value' => '10', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer']]],
            ],
        ]);
        self::assertSame('http://www.w3.org/2001/XMLSchema#integer', $restriction->datatype);
        self::assertCount(2, $restriction->facets);
        self::assertInstanceOf(FacetRestriction::class, $restriction->facets[0]);
        self::assertSame(Facet::minInclusive->value, $restriction->facets[0]->facet);
        self::assertSame('5', $restriction->facets[0]->value->lexicalForm);
    }

    public function testFacetRestrictionAcceptsTheRdfBlockShape(): void
    {
        // §7.5's RDF block — the (F, lt) pair surfaces as
        // _:y xsd:minInclusive "5"^^xsd:integer . — the facet IRI is the bag's
        // predicate key.
        $pair = FacetRestriction::from([
            'http://www.w3.org/2001/XMLSchema#minInclusive' => [['type' => 'literal', 'value' => '5', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer']],
        ]);
        self::assertSame(Facet::minInclusive->value, $pair->facet);
        self::assertSame('5', $pair->value->lexicalForm);
        self::assertSame('http://www.w3.org/2001/XMLSchema#integer', $pair->value->datatype);
    }

    public function testFacetRestrictionAcceptsTheStructuralShape(): void
    {
        // §7.5 — constrainingFacet := IRI, restrictionValue := Literal — the
        // structural pair shape hydrates directly, and a Facet case resolves
        // to its IRI.
        $pair = FacetRestriction::from([
            FacetRestriction::facet => Facet::maxExclusive,
            FacetRestriction::value => ['type' => 'literal', 'value' => '10', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer'],
        ]);
        self::assertSame(Facet::maxExclusive->value, $pair->facet);
        self::assertSame('10', $pair->value->lexicalForm);
        self::assertSame('10', Literal::from(['value' => '10', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer'])->lexicalForm);
    }

    public function testMultiplePairsAreInterpretedConjunctively(): void
    {
        // §7.5 — "multiple pairs are interpreted conjunctively"; the pairs
        // association is a set per §2.1 ("states no ordering").
        $restriction = DatatypeRestriction::from([
            DatatypeRestriction::datatype => 'http://www.w3.org/2001/XMLSchema#integer',
            DatatypeRestriction::facets => [
                FacetRestriction::from([FacetRestriction::facet => Facet::minInclusive, FacetRestriction::value => new Literal('5', 'http://www.w3.org/2001/XMLSchema#integer')]),
                FacetRestriction::from([FacetRestriction::facet => Facet::minInclusive, FacetRestriction::value => new Literal('5', 'http://www.w3.org/2001/XMLSchema#integer')]), // duplicate
                FacetRestriction::from([FacetRestriction::facet => Facet::maxExclusive, FacetRestriction::value => new Literal('10', 'http://www.w3.org/2001/XMLSchema#integer')]),
            ],
        ]);
        self::assertCount(2, $restriction->facets);
    }
}