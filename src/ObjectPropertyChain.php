<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The ObjectPropertyChain sub-expression of SubObjectPropertyOf (§9.2.1, anchor
 * a_SubObjectPropertyOfChain): propertyExpressionChain := 'ObjectPropertyChain'
 * '(' ObjectPropertyExpression ObjectPropertyExpression {
 * ObjectPropertyExpression } ')' — "if an individual x is connected by a
 * sequence of object property expressions OPE1, …, OPEn with an individual y,
 * then x is also connected with y by OPE". The chain is an {ordered,nonunique}
 * association (§2.1): the order IS the composition order, so the index is
 * preserved and the production requires at least two components.
 * 
 * A sub-expression rather than an axiom, it lives in the axiom directory as the
 * family's 38th class (§2.9).
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
 */
final readonly class ObjectPropertyChain implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $properties = null,
    ) {
        if ($properties === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::properties => $properties,
        ]);
        $this->properties = $self->properties;
    }

    /** The context key for the chain components (the ordered composition order).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    public const properties = 'properties';

    /**
     * The chain components OPE1 … OPEn (§9.2.1) — {ordered,nonunique}
     * (§2.1): the order is the composition order, so the index is preserved; at
     * least two components per the production.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    #[Describe([ 'from' => self::properties, 'required' => true, 'cast' => [self::class, 'castProperties'] ])]
    public array $properties;

    /**
     * The chain components as carried — {ordered,nonunique} (§2.1): the
     * composition order's index is preserved (no dedupe) and the production's
     * two-component minimum is enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    public static function castProperties(mixed $value, array $context): array
    {
        $properties = [];
        foreach (Hydration::terms($value) as $element) {
            $properties[] = self::castPropertiesElement($element);
        }
        if (count($properties) < 2) {
            throw new \DomainException(
                'ObjectPropertyChain requires at least two object property expressions (§9.2.1: propertyExpressionChain := ObjectPropertyChain( OPE1 OPE2 { OPEi } )).');
        }

        return Hydration::unique($properties); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $properties association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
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

}
