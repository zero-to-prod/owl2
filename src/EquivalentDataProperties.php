<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The EquivalentDataProperties axiom (§9.3.2/§9.3.3, Figure 16): "a data property axiom
 * EquivalentDataProperties( DPE1 … DPEn ) states that all the data property expressions DPEn are
 * pairwise equivalent" — at least two operands, a set per §2.1.
 * 
 * The RDF rendering uses owl:equivalentProperty between pairs of operands.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Data_Properties
 */
final readonly class EquivalentDataProperties implements \Zerotoprod\Owl2\Axiom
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
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Data_Properties
     */
    public const properties = 'http://www.w3.org/2002/07/owl#equivalentProperty';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The data property expressions (§9.3) — at least two operands, a set
     * per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Data_Properties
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
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Data_Properties
     */
    public static function castProperties(mixed $value, array $context): array
    {
        $properties = [];
        foreach (Hydration::terms($value) as $element) {
            $properties[] = self::castPropertiesElement($element);
        }
        if (count($properties) < 2) {
            throw new \DomainException(
                'EquivalentDataProperties requires at least two data property expressions (§13.2: EquivalentDataProperties( DPE1 DPE2 { DPEi } )).');
        }

        return Hydration::unique($properties); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $properties association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Data_Properties
     */
    private static function castPropertiesElement(mixed $element): string
    {
        $element = Hydration::single($element);
        if (is_string($element) && $element !== '') {
            return $element;
        }
        
        throw new \DomainException('A data property expression is a data property IRI (§6.2).');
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
