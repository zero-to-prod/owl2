<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ObjectMinCardinality class expression (§8.3.1): "consists of a
 * nonnegative integer n, an object property expression OPE, and a class
 * expression CE, and it contains all those individuals that are connected by
 * OPE to at least n different individuals that are instances of CE. If CE is
 * missing, it is taken to be owl:Thing." The default is applied by the cast,
 * not left null — the spec states the default as a fact about the expression,
 * so a hydrated unqualified restriction *has* owl:Thing as its qualifier
 * ("All cardinality restrictions can be qualified or unqualified", Figure 9).
 *
 * The qualified form serializes (§8.3.1 RDF block, Figure 9) as _:x
 * owl:minQualifiedCardinality "2"^^xsd:nonNegativeInteger . _:x owl:onProperty
 * a:fatherOf . _:x owl:onClass a:Man . — the unqualified form uses
 * owl:minCardinality (§8.3.1's shortcut note and the OWL 2 Mapping to RDF
 * Graphs, a backing document).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
 * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Cardinality_Restrictions
 */
final readonly class ObjectMinCardinality implements ClassExpression
{
    use DataModel;

    public function __construct(
        ?int $cardinality = null,
        string|InverseObjectProperty|null $property = null,
        string|ClassExpression|null $class = null,
    ) {
        if ($cardinality === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::cardinality => $cardinality,
            self::property => $property,
            ...($class !== null ? [self::classExpression => $class] : []),
        ]);
        $this->cardinality = $self->cardinality;
        $this->property = $self->property;
        $this->class = $self->class;
    }

    /** The context key for n (§8.3.1: nonNegativeInteger; §2.3: "digits between 0 and 9").
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     * @see https://www.w3.org/TR/owl2-syntax/#Integers.2C_Characters.2C_Strings.2C_Language_Tags.2C_and_Node_IDs
     */
    public const cardinality = 'cardinality';

    /**
     * The nonnegative integer n (§8.3.1) — "a nonempty finite sequence of
     * digits between 0 and 9" (§2.3); the cast parses digits and rejects
     * signs, which is exactly the terminal's shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     */
    #[Describe(['from' => self::cardinality, 'required' => true, 'cast' => [self::class, 'castCardinality']])]
    public int $cardinality;

    /** The context key for OPE; RDF predicate owl:onProperty (§8.3.1 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /**
     * The object property expression OPE (§8.3.1). Cardinality restrictions
     * "MUST" apply simple OPEs in OWL 2 DL (§11.2's restriction list; §8.3
     * preamble) — docblock-noted; the DL gate validates.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     * @see https://www.w3.org/TR/owl2-syntax/#Property_Hierarchy_and_Simple_Object_Property_Expressions
     */
    #[Describe(['from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty']])]
    public string|InverseObjectProperty $property;

    /** The context key for the optional qualifier CE; RDF predicate owl:onClass (§8.3.1 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     */
    public const classExpression = 'http://www.w3.org/2002/07/owl#onClass';

    /**
     * The qualifying class expression CE (§8.3.1). "If CE is missing, it is
     * taken to be owl:Thing" (§8.3.1) — the cast applies the default, so this
     * property is never null after hydration.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     */
    #[Describe(['from' => self::classExpression, 'cast' => [self::class, 'castClass']])]
    public string|ClassExpression $class;

    /** The §8.3.1 default: "If CE is missing, it is taken to be owl:Thing."
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality
     */
    public static function castClass(mixed $value, array $context): string|ClassExpression
    {
        $class = Hydration::single($value);
        if ($class === null) {
            return Vocabulary::Thing;
        }
        if (is_string($class) && $class !== '') {
            return $class;
        }
        if ($class instanceof ClassExpression) {
            return $class;
        }
        if (is_array($class)) {
            return AxiomFactory::classExpression($class);
        }

        return Vocabulary::Thing;
    }

    /** The nonNegativeInteger terminal: "digits between 0 and 9" (§2.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Integers.2C_Characters.2C_Strings.2C_Language_Tags.2C_and_Node_IDs
     */
    public static function castCardinality(mixed $value): int
    {
        if (is_array($value) && isset($value['value'])) {
            $value = $value['value']; // the RDF block carries n as "2"^^xsd:nonNegativeInteger
        }
        if (is_string($value) && preg_match('/^[0-9]+$/', $value)) {
            return (int) $value;
        }
        if (is_int($value) && $value >= 0) {
            return $value;
        }
        throw new \DomainException('nonNegativeInteger is "a nonempty finite sequence of digits between 0 and 9" (§2.3)');
    }

    /**
     * The object property expression as carried: strings and instances pass
     * through; an owl:inverseOf-keyed bag hydrates as the structural inverse
     * (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    public static function castProperty(mixed $value, array $context): string|InverseObjectProperty
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        if ($property instanceof InverseObjectProperty) {
            return $property;
        }
        if (is_array($property)) {
            return InverseObjectProperty::from($property);
        }

        throw new PropertyRequiredException(
            'Property $property is required (§6.1: ObjectPropertyExpression := ObjectProperty | InverseObjectProperty).'
        );
    }
}
