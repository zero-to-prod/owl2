<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ObjectSomeValuesFrom class expression (§8.2.1): "consists of an object
 * property expression OPE and a class expression CE, and it contains all those
 * individuals that are connected by OPE to an individual that is an instance
 * of CE". "Provided that OPE is simple according to the definition in Section
 * 11, such a class expression can be seen as a syntactic shortcut for the
 * class expression ObjectMinCardinality( 1 OPE CE )" (§8.2.1) — the simple-OPE
 * side condition is a closure property (§11.1), docblock-noted here and
 * validated only in the DL gate (§4 of this document).
 *
 * The spec's RDF block (§8.2.1): _:x rdf:type owl:Restriction . _:x
 * owl:onProperty a:fatherOf . _:x owl:someValuesFrom a:Man . — the context
 * keys are those predicates (Figure 8).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Existential_Quantification
 * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Restrictions
 */
final readonly class ObjectSomeValuesFrom implements ClassExpression
{
    use DataModel;

    public function __construct(
        string|InverseObjectProperty|null $property = null,
        string|ClassExpression|null $class = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([self::property => $property, self::classExpression => $class]);
        $this->property = $self->property;
        $this->class = $self->class;
    }

    /** The context key for OPE; RDF predicate owl:onProperty (§8.2.1 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Existential_Quantification
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /**
     * The object property expression OPE (§8.2.1) — ObjectProperty |
     * InverseObjectProperty (§6.1). Must be simple for the §8.2.1
     * min-cardinality shortcut reading (§11.1); not enforced here.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Existential_Quantification
     */
    #[Describe(['from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty']])]
    public string|InverseObjectProperty $property;

    /** The context key for CE; RDF predicate owl:someValuesFrom (§8.2.1 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Existential_Quantification
     */
    public const classExpression = 'http://www.w3.org/2002/07/owl#someValuesFrom';

    /**
     * The filler class expression CE (§8.2.1) — Class | a complex class
     * expression; hydrates recursively through the ClassExpression family.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Existential_Quantification
     */
    #[Describe(['from' => self::classExpression, 'required' => true, 'cast' => [self::class, 'castClass']])]
    public string|ClassExpression $class;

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

    /**
     * The filler class expression as carried: strings (named classes) and
     * instances pass through; restriction bags hydrate recursively through
     * the ClassExpression family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    public static function castClass(mixed $value, array $context): string|ClassExpression
    {
        $class = Hydration::single($value);
        if (is_string($class) && $class !== '') {
            return $class;
        }
        if ($class instanceof ClassExpression) {
            return $class;
        }
        if (is_array($class)) {
            return AxiomFactory::classExpression($class);
        }

        throw new PropertyRequiredException(
            'Property $class is required (§8.2.1: ObjectSomeValuesFrom := ObjectSomeValuesFrom( ObjectPropertyExpression ClassExpression )).'
        );
    }
}
