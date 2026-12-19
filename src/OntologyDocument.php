<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * A functional-style syntax ontology document (§3.7): "a sequence of Unicode
 * characters … such that its text matches the ontologyDocument production",
 * ontologyDocument := { prefixDeclaration } Ontology. The representation is
 * the *parsed* document — prefix declarations as a name→IRI map and the
 * Ontology instance — not the character sequence.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
 * @see https://www.w3.org/TR/owl2-syntax/#Ontology_Documents
 */
final readonly class OntologyDocument
{
    use DataModel;

    public function __construct(
        ?array $prefixes = null,
        ?Ontology $ontology = null,
    ) {
        if ($prefixes === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([self::prefixes => $prefixes, self::ontology => $ontology]);
        $this->prefixes = $self->prefixes;
        $this->ontology = $self->ontology;
    }

    /** The context key for the prefix-declaration map (§3.7:
     * prefixDeclaration := 'Prefix' '(' prefixName '=' fullIRI ')').
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    public const prefixes = 'prefixes';

    /**
     * The prefix declarations, "at most one such declaration per prefix name",
     * and none "listed in Table 2" (§3.7) — the reserved prefixes rdf:, rdfs:,
     * xsd:, owl: are rejected by castPrefixes (a Table 2 rule applied as a
     * cast, not just cited). Prefix expansion itself ("The abbreviated IRI is
     * split into a prefix name pn: … The resulting full IRI is obtained by
     * concatenating", §3.7) is parser behavior and is not performed here.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    #[Describe(['cast' => [self::class, 'castPrefixes']])]
    public array $prefixes;

    /** The context key for the ontology (§3.7: ontologyDocument :=
     * { prefixDeclaration } Ontology).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    public const ontology = 'ontology';

    /**
     * The Ontology the document contains (§3.7: ontologyDocument := {
     * prefixDeclaration } Ontology).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    #[Describe(['cast' => [self::class, 'castOntology']])]
    public Ontology $ontology;

    /** Table 2 prefixes are undeclarable (§3.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    public static function castPrefixes(mixed $value): array
    {
        foreach ((array) $value as $name => $iri) {
            if (in_array($name.':', ['rdf:', 'rdfs:', 'xsd:', 'owl:'], true)) {
                throw new \DomainException("Table 2 prefix '$name:' MUST NOT be declared (§3.7)");
            }
        }

        return (array) $value;
    }

    /**
     * The Ontology as carried — an Ontology instance passes through
     * (DataModel::from returns it unchanged) and an array hydrates
     * recursively.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    private static function castOntology(mixed $value): Ontology
    {
        return Ontology::from($value);
    }
}
