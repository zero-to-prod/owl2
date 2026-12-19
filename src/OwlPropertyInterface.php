<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\Rdfs\PropertyKind;

/**
 * Interface for \Zerotoprod\Owl2\OwlProperty.
 *
 * Exposes each readonly property of {@see \Zerotoprod\Owl2\OwlProperty} as
 * a method named exactly after the property (no `get` prefix).
 */
interface OwlPropertyInterface
{
    /**
     * The property's IRI.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Vocabulary_Terms
     */
    public function iri(): string;

    /**
     * rdf:type determines the property kind (Table 5.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    public function type(): PropertyKind;

    /**
     * Characteristic classes asserted via rdf:type (Table 5.13); absence ⇒
     * empty list.
     *
     * @return Characteristic[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-characteristics
     */
    public function characteristics(): array;

    /**
     * rdfs:domain: a list of domain class IRIs, or null when absent.
     *
     * @return list<string>|null
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    public function domain(): ?array;

    /**
     * rdfs:range: a list of range class/datatype IRIs, or null when absent.
     *
     * @return list<string>|null
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    public function range(): ?array;

    /**
     * rdfs:subPropertyOf: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    public function subPropertyOf(): array;

    /**
     * owl:equivalentProperty: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function equivalentProperty(): array;

    /**
     * owl:inverseOf: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-inverses
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function inverseOf(): array;

    /**
     * owl:propertyDisjointWith: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function propertyDisjointWith(): array;

    /**
     * owl:propertyChainAxiom: one chain (list of property IRIs) per axiom.
     *
     * @return list<list<string>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-chains
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function propertyChainAxiom(): array;

    /**
     * owl:deprecated, also true when typed owl:DeprecatedProperty.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-classes
     */
    public function deprecated(): bool;

    /**
     * rdfs:label values.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    public function label(): array;

    /**
     * rdfs:comment values.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    public function comment(): array;

    /**
     * rdfs:isDefinedBy values.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    public function isDefinedBy(): array;

    /**
     * owl:versionInfo values.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    public function versionInfo(): array;

    /**
     * Every non-resolved predicate, as an open-ended metadata bag.
     *
     * @return array<string, mixed>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
     */
    public function annotations(): array;
}
