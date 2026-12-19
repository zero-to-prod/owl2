<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * Interface for \Zerotoprod\Owl2\OwlIndividual.
 *
 * Exposes each readonly property of {@see \Zerotoprod\Owl2\OwlIndividual} as
 * a method named exactly after the property (no `get` prefix).
 */
interface OwlIndividualInterface
{
    /**
     * The individual's IRI.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Vocabulary_Terms
     */
    public function iri(): string;

    /**
     * The individual's label: the generator's label property (rdfs:label by
     * default), as a single string.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    public function label(): string;

    /**
     * The individual's definition (the generator's definitionProperty,
     * skos:definition by default), or null when absent.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
     */
    public function definition(): ?string;

    /**
     * Annotation property IRI => asserted RDF terms, minus the label and
     * definition properties.
     *
     * @return array<string, list<Literal|Iri|BlankNode>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
     */
    public function annotations(): array;

    /**
     * Annotation property IRI => terms entailed through the annotation
     * property's rdfs:subPropertyOf ancestors (Table 5.8: IEXT(p1) ⊆ IEXT(p2))
     * — a generator-computed entailment artifact, not an asserted assertion set.
     *
     * @return array<string, list<Literal|Iri|BlankNode>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    public function inherited(): array;
}
