<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The DatatypeRestriction data range (§7.5): "restricts the value space of a
 * datatype by a constraining facet" (§7). The spec's own example —
 * DatatypeRestriction( xsd:integer xsd:minInclusive "5"^^xsd:integer
 * xsd:maxExclusive "10"^^xsd:integer ) — "contains exactly the integers 5, 6,
 * 7, 8, and 9", serializing as _:x owl:onDatatype xsd:integer . _:x
 * owl:withRestrictions ( _:y _:z ) . with the facet values as triples.
 *
 * "In an OWL 2 DL ontology, each pair (Fi, vi) MUST be contained in the facet
 * space of DT" (§7.5) — facet-space membership is validated per-datatype in
 * the validation layer (§4), not here.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
 * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
 */
final readonly class DatatypeRestriction implements \Zerotoprod\Owl2\DataRange
{
    use DataModel;

    public function __construct(?string $datatype = null, ?array $facets = null)
    {
        if ($datatype === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([self::datatype => $datatype, self::facets => $facets]);
        $this->datatype = $self->datatype;
        $this->facets = $self->facets;
    }

    /** The context key for the restricted datatype IRI; RDF predicate owl:onDatatype (§7.5 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public const datatype = 'http://www.w3.org/2002/07/owl#onDatatype';

    /**
     * The unary datatype DT (§7.5). Stored as the IRI; the cast also accepts a
     * DatatypeMap case.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    #[Describe(['from' => self::datatype, 'required' => true, 'cast' => [self::class, 'castDatatype']])]
    public string $datatype;

    /** The context key for the facet pairs; RDF predicate owl:withRestrictions (§7.5 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public const facets = 'http://www.w3.org/2002/07/owl#withRestrictions';

    /**
     * The (Fi, lti) pairs, "interpreted conjunctively" (§7.5) — each pair is
     * a FacetRestriction, so the association is a list of pair objects; §7.5
     * fixes the pairing and the conjunctive reading, and states no ordering.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    #[Describe(['from' => self::facets, 'cast' => [self::class, 'castFacets']])]
    public array $facets;

    /**
     * The unary datatype IRI as carried; a DatatypeMap case resolves to its
     * IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public static function castDatatype(mixed $value, array $context): string
    {
        $datatype = Hydration::single($context[self::datatype] ?? $value);
        if ($datatype instanceof DatatypeMap) {
            return $datatype->value;
        }
        if (is_string($datatype) && $datatype !== '') {
            return $datatype;
        }

        throw new \DomainException(
            'Property $datatype is required (§7.5: DatatypeRestriction := DatatypeRestriction( Datatype constrainingFacet restrictionValue { constrainingFacet restrictionValue } )).'
        );
    }

    /**
     * The conjunctive (Fi, lti) pairs as carried — a set (§2.1 states no
     * ordering), deduplicated by structural equivalence.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public static function castFacets(mixed $value, array $context): array
    {
        $pairs = match (true) {
            $value === null => [],
            $value instanceof FacetRestriction => [$value],
            is_array($value) && !array_is_list($value) => [$value], // one structural or RDF-block pair
            is_array($value) => $value,
            default => [],
        };
        $facets = [];
        foreach ($pairs as $pair) {
            $facets[] = $pair instanceof FacetRestriction ? $pair : FacetRestriction::from($pair);
        }

        return Hydration::unique($facets);
    }
}
