<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The SubDataPropertyOf axiom (§9.3.1, Figure 16): "a data property axiom
 * SubDataPropertyOf( DPE1 DPE2 ) states that DPE1 is a subproperty of DPE2" —
 * both operands are data property IRIs ("The only allowed data property
 * expression is a data property", §6.2).
 * 
 * The RDF rendering uses rdfs:subPropertyOf between the two properties.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Data_Subproperties
 */
final readonly class SubDataPropertyOf implements \Zerotoprod\Owl2\Axiom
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

    /** The context key for the sub-data property; RDF predicate rdfs:subPropertyOf.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public const subProperty = 'http://www.w3.org/2000/01/rdf-schema#subPropertyOf';

    /** The context key for the super-data property (the triple's object in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Subproperties
     */
    public const superProperty = 'superProperty';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The sub-data property DPE1 (§9.3.1) — a data property IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    #[Describe([ 'from' => self::subProperty, 'required' => true, 'cast' => [self::class, 'castSubProperty'] ])]
    public string $subProperty;

    /**
     * The super-data property DPE2 (§9.3.1) — a data property IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Subproperties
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
     * The data property IRI as carried (§6.2: DataPropertyExpression := DataProperty).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public static function castSubProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $subProperty is required (§9.3.1: SubDataPropertyOf( DPE1 DPE2 )).');
    }


    /**
     * The data property IRI as carried (§6.2: DataPropertyExpression := DataProperty).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Subproperties
     */
    public static function castSuperProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $superProperty is required (§9.3.1: SubDataPropertyOf( DPE1 DPE2 )).');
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
