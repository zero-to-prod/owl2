<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The AnnotationPropertyDomain axiom (§10.2.3/§10.2.4, Figure 23): "an annotation property
 * axiom AnnotationPropertyDomain( AP domain ) states that if an entity E is annotated with the annotation property AP, then E is an instance of the class DOM" (§10.2.3/§10.2.4).
 * 
 * The RDF rendering uses rdfs:domain between the property and the domain — the
 * context key for the domain position is that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Property_Domain
 */
final readonly class AnnotationPropertyDomain implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $property = null,
        ?string $domain = null,
        ?array $annotations = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::domain => $domain,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->property = $self->property;
        $this->domain = $self->domain;
        $this->annotations = $self->annotations;
    }

    /** The context key for AP (the triple's subject in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const property = 'property';

    /** The context key for the domain IRI; RDF predicate rdfs:domain.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Property_Domain
     */
    public const domain = 'rdfs:domain';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The annotation property AP — an IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string $property;

    /**
     * The domain IRI (§10.2.3/§10.2.4) — an IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Property_Domain
     */
    #[Describe([ 'from' => self::domain, 'required' => true, 'cast' => [self::class, 'castDomain'] ])]
    public string $domain;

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
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public static function castProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $property is required (AnnotationPropertyDomain( AP domain )).');
    }


    /**
     * The domain IRI as carried.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Property_Domain
     */
    public static function castDomain(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $domain is required (AnnotationPropertyDomain( AP domain )).');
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
