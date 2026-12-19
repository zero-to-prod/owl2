<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The InverseObjectProperty UML class (§6.1.1): InverseObjectProperty :=
 * 'ObjectInverseOf' '(' ObjectProperty ')'. "OWL 2 supports only two kinds of
 * object property expressions" — "object properties are the simplest form … and
 * inverse object properties allow for bidirectional navigation in class
 * expressions and axioms" (§6.1, Figure 4); the union is represented as
 * string|InverseObjectProperty.
 *
 * INV(OPE) (§11.1) is defined over exactly this pair: INV(OP) =
 * ObjectInverseOf(OP), INV(ObjectInverseOf(OP)) = OP.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Inverse_Object_Properties
 * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
 */
final readonly class InverseObjectProperty
{
    use DataModel;

    public function __construct(?string $objectProperty = null)
    {
        if ($objectProperty === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $this->objectProperty = $objectProperty;
    }

    /** The context key for the inverted object property (§6.1.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Inverse_Object_Properties
     */
    public const objectProperty = 'objectProperty';

    /** The RDF predicate whose bag shape carries the inverted property (§9.2.4's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Inverse_Object_Properties_2
     */
    public const inverseOf = 'http://www.w3.org/2002/07/owl#inverseOf';

    /**
     * The inverted object property IRI (§6.1.1: ObjectProperty). In RDF the
     * inverse surfaces as owl:inverseOf between the two properties (§9.2.4's
     * RDF block), not as a node — the structural inverse is a class expression
     * position only; a bag keyed by owl:inverseOf hydrates (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Inverse_Object_Properties
     */
    #[Describe(['from' => self::objectProperty, 'required' => true, 'cast' => [self::class, 'castObjectProperty']])]
    public string $objectProperty;

    /**
     * The inverted object property IRI as carried, or the object of an
     * owl:inverseOf-keyed bag (§9.2.4's RDF rendering, §2.11's bag rule).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Inverse_Object_Properties
     */
    public static function castObjectProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($context[self::objectProperty] ?? $context[self::inverseOf] ?? $value);
        if (is_string($property) && $property !== '') {
            return $property;
        }

        throw new PropertyRequiredException(
            'Property $objectProperty is required (§6.1.1: InverseObjectProperty := ObjectInverseOf( ObjectProperty )).'
        );
    }
}
