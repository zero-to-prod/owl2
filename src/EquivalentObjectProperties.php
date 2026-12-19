<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The EquivalentObjectProperties axiom (§9.2.2, Figure 15): "an object property axiom
 * EquivalentObjectProperties( OPE1 … OPEn ) states that OPE1 and OPE2 are semantically equivalent to each other" — at least two operands, a set per §2.1.
 * 
 * The RDF rendering uses owl:equivalentProperty between pairs of operands.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Object_Properties
 */
final readonly class EquivalentObjectProperties implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $properties = null,
        ?array $annotations = null,
    ) {
        if ($properties === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::properties => $properties,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->properties = $self->properties;
        $this->annotations = $self->annotations;
    }

    /** The context key for the operand set; RDF predicate owl:equivalentProperty.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Object_Properties
     */
    public const properties = 'http://www.w3.org/2002/07/owl#equivalentProperty';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The object property expressions (§9.2) — at least two operands, a set
     * per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Object_Properties
     */
    #[Describe([ 'from' => self::properties, 'required' => true, 'cast' => [self::class, 'castProperties'] ])]
    public array $properties;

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
     * The operand set as carried — a set (§2.1), deduplicated by structural
     * equivalence, with the two-operand minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Object_Properties
     */
    public static function castProperties(mixed $value, array $context): array
    {
        $properties = [];
        foreach (Hydration::terms($value) as $element) {
            $properties[] = self::castPropertiesElement($element);
        }
        if (count($properties) < 2) {
            throw new \DomainException(
                'EquivalentObjectProperties requires at least two object property expressions (§13.2: EquivalentObjectProperties( OPE1 OPE2 { OPEi } )).');
        }

        return Hydration::unique($properties); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $properties association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Object_Properties
     */
    private static function castPropertiesElement(mixed $element): string|InverseObjectProperty
    {
        $element = Hydration::single($element);
        if (is_string($element) && $element !== '') {
            return $element;
        }
        if ($element instanceof InverseObjectProperty) {
            return $element;
        }
        if (is_array($element)) {
            return InverseObjectProperty::from($element); // the owl:inverseOf-keyed bag (§2.11)
        }
        
        throw new \DomainException('An object property expression is an IRI or an InverseObjectProperty (§6.1).');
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
