<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The Annotation UML class (Figure 22, §10.1): annotations "consist of an
 * annotation property and an annotation value, where the latter can be
 * anonymous individuals, IRIs, and literals", and carry their own
 * annotationAnnotations. "Annotations are 'first-class citizens' in the
 * structural specification of OWL 2, and their structure is independent of the
 * underlying syntax" (§10).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Annotations
 * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
 */
final readonly class Annotation
{
    use DataModel;

    public function __construct(
        ?string $property = null,
        string|AnonymousIndividual|Literal|null $value = null,
        ?array $annotations = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::value => $value,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->property = $self->property;
        $this->value = $self->value;
        $this->annotations = $self->annotations;
    }

    /** The context key for the annotation property (§10.1: AnnotationProperty := IRI).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    public const property = 'property';

    /**
     * The annotation property IRI — "IRIs from the reserved vocabulary other
     * than the ones listed above MUST NOT be used to identify annotation
     * properties in an OWL 2 DL ontology" (§5.5); the listed set is
     * Vocabulary's built-in annotation properties. Stored as asserted; the
     * DL-only restriction is docblock-noted, not enforced (this class serves
     * OWL 2 full as well).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    #[Describe(['from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty']])]
    public string $property;

    /** The context key for the annotation value (§10.1: AnnotationValue).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    public const value = 'value';

    /**
     * The annotation value: "anonymous individuals, IRIs, and literals"
     * (§10.1) — AnonymousIndividual | IRI | Literal, i.e. the
     * string|AnonymousIndividual|Literal union; RDF/PHP term shapes route to
     * the term's individual or literal (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    #[Describe(['from' => self::value, 'required' => true, 'cast' => [self::class, 'castValue']])]
    public string|AnonymousIndividual|Literal $value;

    /** The context key for the annotation's own annotations (§10.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    public const annotations = 'annotations';

    /**
     * annotationAnnotations := { Annotation } (§10.1) — a set (§2.1);
     * annotations of annotations.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    #[Describe(['from' => self::annotations, 'cast' => [self::class, 'castAnnotations']])]
    public array $annotations;

    // The RDF reification predicates of an annotated axiom (§9's example) —
    // the keys the axiom casts accept as an alternative bag shape.
    /** owl:annotatedSource (§9's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotatedSource = 'http://www.w3.org/2002/07/owl#annotatedSource';
    /** owl:annotatedProperty (§9's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotatedProperty = 'http://www.w3.org/2002/07/owl#annotatedProperty';
    /** owl:annotatedTarget (§9's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotatedTarget = 'http://www.w3.org/2002/07/owl#annotatedTarget';

    /**
     * The annotation property IRI as carried, unwrapped from a one-element
     * RDF property list (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    public static function castProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($context[self::property] ?? $value);
        if (is_string($property) && $property !== '') {
            return $property;
        }

        throw new PropertyRequiredException(
            'Property $property is required (§10.1: Annotation := Annotation( annotationAnnotations AnnotationProperty AnnotationValue )).'
        );
    }

    /**
     * The annotation value as carried: strings are IRIs; RDF/PHP term shapes
     * route to the term's literal or anonymous individual (§2.11 — "Blank
     * nodes → AnonymousIndividual", "literals → Literal via the expansion
     * casts").
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    public static function castValue(mixed $value, array $context): string|AnonymousIndividual|Literal
    {
        $value = Hydration::single($context[self::value] ?? $value);
        if (is_string($value)) {
            return $value;
        }
        if ($value instanceof AnonymousIndividual || $value instanceof Literal) {
            return $value;
        }
        if (is_array($value)) {
            if (Hydration::isLiteralTerm($value)) {
                return Literal::from($value);
            }
            if (Hydration::isBlankNodeTerm($value) || isset($value[AnonymousIndividual::nodeID])) {
                return AnonymousIndividual::from($value);
            }
        }

        throw new PropertyRequiredException(
            'Property $value is required (§10.1: AnnotationValue := AnonymousIndividual | IRI | Literal).'
        );
    }

    /**
     * annotationAnnotations as carried — a set (§2.1), deduplicated by
     * structural equivalence.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
     */
    public static function castAnnotations(mixed $value, array $context): array
    {
        $annotations = is_array($value) ? $value : [];
        $mapped = [];
        foreach ($annotations as $annotation) {
            $mapped[] = $annotation instanceof self ? $annotation : self::from($annotation);
        }

        return Hydration::unique($mapped);
    }
}
