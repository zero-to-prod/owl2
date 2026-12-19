<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\Rdfs\ClassKind;

/**
 * Interface for \Zerotoprod\Owl2\OwlClass.
 *
 * Exposes each readonly property of {@see \Zerotoprod\Owl2\OwlClass} as
 * a method named exactly after the property (no `get` prefix).
 */
interface OwlClassInterface
{
    /**
     * The class's IRI.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Vocabulary_Terms
     */
    public function iri(): string;

    /**
     * rdf:type determines the vocabulary-class kind (Table 5.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    public function type(): ClassKind;

    /**
     * rdfs:subClassOf: a list of superclass IRIs, or null when absent.
     *
     * @return list<string>|null
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    public function subClassOf(): ?array;

    /**
     * owl:equivalentClass: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function equivalentClass(): array;

    /**
     * owl:disjointWith: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function disjointWith(): array;

    /**
     * owl:complementOf: assertions on this term.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function complementOf(): array;

    /**
     * owl:datatypeComplementOf: the datatype-side complement.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function datatypeComplementOf(): array;

    /**
     * owl:disjointUnionOf: one list of class IRIs per axiom.
     *
     * @return list<list<string>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function disjointUnionOf(): array;

    /**
     * owl:unionOf: one list of class IRIs per axiom.
     *
     * @return list<list<string>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function unionOf(): array;

    /**
     * owl:intersectionOf: one list of class IRIs per axiom.
     *
     * @return list<list<string>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function intersectionOf(): array;

    /**
     * owl:oneOf: one list of member IRIs per axiom.
     *
     * @return list<list<string>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-enums
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function oneOf(): array;

    /**
     * owl:hasKey: one list of property IRIs per key.
     *
     * @return list<list<string>>
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-keys
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    public function hasKey(): array;

    /**
     * owl:deprecated, also true when typed owl:DeprecatedClass.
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
