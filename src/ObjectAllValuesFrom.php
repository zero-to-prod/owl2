<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ObjectAllValuesFrom class expression (§8.2.2, Figure 8): "consists of an
 * object property expression OPE and a class expression CE, which … contains
 * all those individuals that are connected by OPE only to individuals that are
 * instances of CE".
 * 
 * The spec's RDF block (§8.2.2): _:y rdf:type owl:Restriction . _:y
 * owl:onProperty a:hasPet . _:y owl:allValuesFrom a:Dog . — the context keys
 * are those predicates.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Universal_Quantification
 */
final readonly class ObjectAllValuesFrom implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|InverseObjectProperty|null $property = null,
        string|ClassExpression|null $class = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::classExpression => $class,
        ]);
        $this->property = $self->property;
        $this->class = $self->class;
    }

    /** The context key for OPE; RDF predicate owl:onProperty (§8.2.2 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /** The context key for CE; RDF predicate owl:allValuesFrom (§8.2.2 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    public const classExpression = 'http://www.w3.org/2002/07/owl#allValuesFrom';

    /**
     * The object property expression OPE (§8.2.2) — ObjectProperty |
     * InverseObjectProperty (§6.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string|InverseObjectProperty $property;

    /**
     * The filler class expression CE (§8.2.2) — Class | a complex class
     * expression; hydrates recursively through the ClassExpression family.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    #[Describe([ 'from' => self::classExpression, 'required' => true, 'cast' => [self::class, 'castClass'] ])]
    public string|ClassExpression $class;

    /**
     * The object property expression as carried: strings and instances pass
     * through; an owl:inverseOf-keyed bag hydrates as the structural inverse (§2.11).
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
            return InverseObjectProperty::from($property); // the owl:inverseOf-keyed bag (§2.11)
        }
        
        throw new PropertyRequiredException(
            'Property $property is required (§6.1: ObjectPropertyExpression := ObjectProperty | InverseObjectProperty).');
    }


    /**
     * The filler class expression as carried; restriction bags hydrate
     * recursively through the ClassExpression family (§2.11).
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
            return AxiomFactory::classExpression($class); // restriction bags hydrate recursively (§2.11)
        }
        
        throw new PropertyRequiredException(
            'Property $class is required (§8.2.2: ObjectAllValuesFrom( OPE CE )).');
    }

}
