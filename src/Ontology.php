<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The Ontology UML class (Figure 1, §3): "An OWL 2 ontology is an instance O of
 * the Ontology UML class … The main component of an OWL 2 ontology is its set
 * of axioms … Because the association between an ontology and its axioms is a
 * set, an ontology cannot contain two axioms that are structurally equivalent"
 * (§3).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Ontologies
 */
final readonly class Ontology
{
    use DataModel;

    public function __construct(
        ?string $iri = null,
        ?string $versionIri = null,
        ?array $directlyImportsDocuments = null,
        ?array $ontologyAnnotations = null,
        ?array $axioms = null,
    ) {
        if ($iri === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::iri => $iri,
            ...($versionIri !== null ? [self::versionIri => $versionIri] : []),
            ...($directlyImportsDocuments !== null ? [self::directlyImportsDocuments => $directlyImportsDocuments] : []),
            ...($ontologyAnnotations !== null ? [self::ontologyAnnotations => $ontologyAnnotations] : []),
            ...($axioms !== null ? [self::axioms => $axioms] : []),
        ]);
        $this->iri = $self->iri;
        $this->versionIri = $self->versionIri;
        $this->directlyImportsDocuments = $self->directlyImportsDocuments;
        $this->ontologyAnnotations = $self->ontologyAnnotations;
        $this->axioms = $self->axioms;
    }

    /** The context key for the ontology IRI (§3.1: ontologyIRI := IRI).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
     */
    public const iri = 'iri';

    /**
     * The ontology IRI — "Each ontology MAY have an ontology IRI"; null is the
     * asserted absence, and absence forces $versionIri to null: "An ontology
     * without an ontology IRI MUST NOT contain a version IRI" (§3.1), a MUST
     * applied by castVersionIri. "IRIs from the reserved vocabulary MUST NOT
     * be used as an ontology IRI or a version IRI of an OWL 2 DL ontology"
     * (§3.1) — the DL-only restriction is docblock-noted, not enforced (this
     * class serves OWL 2 full as well). An ontology without an IRI is built
     * via Ontology::from() (the convenience constructor keys on $iri).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
     */
    #[Describe(['cast' => [self::class, 'castIri']])]
    public ?string $iri;

    /** The context key for the version IRI (§3.1: versionIRI := IRI).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
     */
    public const versionIri = 'versionIri';

    /**
     * The version IRI — "If an ontology has an ontology IRI, the ontology MAY
     * additionally have a version IRI" (§3.1); null unless asserted (and
     * impossible without $iri, per castVersionIri).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
     */
    #[Describe(['cast' => [self::class, 'castVersionIri']])]
    public ?string $versionIri;

    /** The context key for the directly-imported ontology documents (§3.4).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Imports
     */
    public const directlyImportsDocuments = 'directlyImportsDocuments';

    /**
     * The IRIs identifying "the ontology documents of the directly imported
     * ontologies" (§3.4) — a set (§2.1). The derived directlyImports/imports
     * associations ("The logical imports relation … is the transitive closure
     * of directly imports", §3.4) are not stored: closures are inference, and
     * fetching documents is I/O outside the structure.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Imports
     */
    #[Describe(['cast' => [self::class, 'castDirectlyImportsDocuments']])]
    public array $directlyImportsDocuments;

    /** The context key for the ontology annotations (§3.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_Annotations
     */
    public const ontologyAnnotations = 'ontologyAnnotations';

    /**
     * "Ontologies … can be annotated using annotations" (§10.1) — the
     * ontologyAnnotations association of Figure 1 (§3.5). The versioning
     * annotations owl:priorVersion / owl:backwardCompatibleWith /
     * owl:incompatibleWith live here (§3.5), not as dedicated fields — the
     * spec models them as plain annotations.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_Annotations
     * @see https://www.w3.org/TR/owl2-syntax/#a_priorVersion
     */
    #[Describe(['cast' => [self::class, 'castAnnotations']])]
    public array $ontologyAnnotations;

    /** The context key for the axiom set (§3, §9).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontologies
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const axioms = 'axioms';

    /**
     * The axiom set (§3, §9) — a set per §2.1, so duplicates are flattened
     * ("Duplicates SHOULD be eliminated …", §2.1); "an ontology cannot contain
     * two axioms that are structurally equivalent" (§3) is asserted by the
     * deduplicating cast using structural equivalence (§2.1), not ===.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    #[Describe(['cast' => [self::class, 'castAxioms']])]
    public array $axioms;

    /**
     * The ontology IRI as carried; IRIs are not re-validated, per the family
     * convention (see representing-rdf-concepts-in-php.md §2.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
     */
    public static function castIri(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /** "An ontology without an ontology IRI MUST NOT contain a version IRI" (§3.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
     */
    public static function castVersionIri(mixed $value, array $context): ?string
    {
        $iri = $context[self::iri] ?? null;
        $version = $context[self::versionIri] ?? null;
        if (($iri === null || $iri === '') && $version !== null) {
            throw new \DomainException('An ontology without an ontology IRI MUST NOT contain a version IRI (§3.1)');
        }

        return is_string($version) && $version !== '' ? $version : null;
    }

    /**
     * Set semantics: dedupe by structural equivalence, not === (§2.1, §3);
     * array contexts hydrate through the axiom-family factory.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     * @see https://www.w3.org/TR/owl2-syntax/#Ontologies
     */
    public static function castAxioms(mixed $value): array
    {
        $unique = [];
        foreach (is_array($value) ? $value : [] as $axiom) {
            $axiom = $axiom instanceof Axiom ? $axiom : AxiomFactory::from($axiom);
            foreach ($unique as $kept) {
                if (StructuralEquivalence::axiomsEqual($kept, $axiom)) {
                    continue 2; // SHOULD be eliminated (§2.1)
                }
            }
            $unique[] = $axiom;
        }

        return $unique;
    }

    /** Set semantics: dedupe the directly-imported document IRIs (§2.1, §3.4).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Imports
     */
    public static function castDirectlyImportsDocuments(mixed $value): array
    {
        return Hydration::unique(is_array($value) ? $value : []);
    }

    /** Set semantics: list<Annotation>, deduplicated (§2.1, §3.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Ontology_Annotations
     */
    public static function castAnnotations(mixed $value): array
    {
        return Hydration::annotations($value);
    }
}
