<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The SubAnnotationPropertyOf axiom (§10.2.2, Figure 23): "an annotation
 * property axiom SubAnnotationPropertyOf( AP1 AP2 ) states that the annotation
 * property AP1 is a subproperty of the annotation property AP2" (§10.2.2).
 * 
 * The RDF rendering uses rdfs:subPropertyOf between the two properties.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
 */
final readonly class SubAnnotationPropertyOf implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $subProperty = null,
        ?string $superProperty = null,
        ?array $annotations = null,
    ) {
        if ($subProperty === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::subProperty => $subProperty,
            self::superProperty => $superProperty,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->subProperty = $self->subProperty;
        $this->superProperty = $self->superProperty;
        $this->annotations = $self->annotations;
    }

    /** The context key for the sub-annotation property; RDF predicate rdfs:subPropertyOf.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
     */
    public const subProperty = 'http://www.w3.org/2000/01/rdf-schema#subPropertyOf';

    /** The context key for the super-annotation property (the triple's object in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
     */
    public const superProperty = 'superProperty';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The sub-annotation property AP1 (§10.2.2) — an IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
     */
    #[Describe([ 'from' => self::subProperty, 'required' => true, 'cast' => [self::class, 'castSubProperty'] ])]
    public string $subProperty;

    /**
     * The super-annotation property AP2 (§10.2.2) — an IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
     */
    #[Describe([ 'from' => self::superProperty, 'required' => true, 'cast' => [self::class, 'castSuperProperty'] ])]
    public string $superProperty;

    /**
     * The axiom annotations (§9) — a set (§2.1). "Axiom annotations have no
     * effect on the semantics of axioms … In contrast, axiom annotations do affect
     * structural equivalence" (§9); the reified owl:annotatedSource /
     * owl:annotatedProperty / owl:annotatedTarget bag of §9's example is accepted
     * as an alternative shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    #[Describe([ 'from' => self::annotations, 'cast' => [self::class, 'castAnnotations'] ])]
    public array $annotations;

    /**
     * The annotation property IRI as carried.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
     */
    public static function castSubProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $subProperty is required (§10.2.2: SubAnnotationPropertyOf( AP1 AP2 )).');
    }


    /**
     * The annotation property IRI as carried.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Subproperties
     */
    public static function castSuperProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $superProperty is required (§10.2.2: SubAnnotationPropertyOf( AP1 AP2 )).');
    }


    /**
     * The reified owl:annotatedSource / owl:annotatedProperty / owl:annotatedTarget bag of §9's example is accepted as an alternative shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public static function castAnnotations(mixed $value, array $context): array
    {
        return Hydration::annotations($value ?? Hydration::reifiedAnnotations($context));
    }

}
