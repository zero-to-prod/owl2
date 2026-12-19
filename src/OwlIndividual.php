<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * owl:NamedIndividual: the value a generated individual class returns from `owl()`.
 *
 * The constructor shape is the one zero-to-prod/ontology-gen emits (owlIndividualArgs()): `$iri`
 * and `$label` positionally, `$definition` before the bags, `annotations`/`inherited` named at the
 * call site — the order is pinned by the generator, which is what preserves the positional shape.
 *
 * `annotations` holds the asserted term values; `inherited` holds the values entailed through an
 * annotation property's rdfs:subPropertyOf ancestors (Table 5.8: IEXT(p1) ⊆ IEXT(p2)) — an *entailment
 * artifact precomputed by the generator* (it can see ancestors outside the generated vocabulary, e.g.
 * dcterms:created ⊑ …), not an asserted assertion set. Values are the zero-to-prod/rdf term value
 * objects — {@see \Zerotoprod\Rdf\Iri}, {@see \Zerotoprod\Rdf\BlankNode},
 * {@see \Zerotoprod\Rdf\Literal} — so a literal's language tag and datatype IRI survive the
 * generator ({@see \Zerotoprod\Rdf\Literal::$kind}, {@see \Zerotoprod\Rdf\Literal::$datatype}).
 */
readonly class OwlIndividual implements OwlIndividualInterface
{
    use Annotations;

    /**
     * @param array<string, list<Literal|Iri|BlankNode>> $annotations annotation property IRI => asserted RDF terms,
     *        minus the label and definition properties
     * @param array<string, list<Literal|Iri|BlankNode>> $inherited annotation property IRI => terms asserted on
     *        sub-properties (rdfs:subPropertyOf closure, generator-computed)
     */
    public function __construct(
        public readonly string $iri,
        public readonly string $label,
        public readonly ?string $definition = null,
        public readonly array $annotations = [],
        public readonly array $inherited = [],
    ) {}

    /**
     * The interface methods below expose each readonly property through a
     * method named exactly after the property (no `get` prefix), satisfying
     * {@see OwlIndividualInterface}.
     */

    public function iri(): string
    {
        return $this->iri;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function definition(): ?string
    {
        return $this->definition;
    }

    public function annotations(): array
    {
        return $this->annotations;
    }

    public function inherited(): array
    {
        return $this->inherited;
    }
}