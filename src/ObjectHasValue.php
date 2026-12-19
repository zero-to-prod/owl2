<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ObjectHasValue class expression (§8.2.3, Figure 8): "consists of an
 * object property expression OPE and an individual a, and it contains all those
 * individuals that are connected by OPE to a"; "such a class expression can be
 * seen as a syntactic shortcut for the class expression
 * ObjectSomeValuesFrom( OPE ObjectOneOf( a ) )" (§8.2.3).
 * 
 * The spec's RDF block (§8.2.3): _:x rdf:type owl:Restriction . _:x
 * owl:onProperty a:fatherOf . _:x owl:hasValue a:Stewie . — the context keys
 * are those predicates.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Individual_Value_Restriction
 */
final readonly class ObjectHasValue implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|InverseObjectProperty|null $property = null,
        string|AnonymousIndividual|null $individual = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::individual => $individual,
        ]);
        $this->property = $self->property;
        $this->individual = $self->individual;
    }

    /** The context key for OPE; RDF predicate owl:onProperty (§8.2.3 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /** The context key for the value individual; RDF predicate owl:hasValue (§8.2.3 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public const individual = 'http://www.w3.org/2002/07/owl#hasValue';

    /**
     * The object property expression OPE (§8.2.3) — ObjectProperty |
     * InverseObjectProperty (§6.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string|InverseObjectProperty $property;

    /**
     * The value individual a (§8.2.3) — a NamedIndividual IRI or an
     * AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    #[Describe([ 'from' => self::individual, 'required' => true, 'cast' => [self::class, 'castIndividual'] ])]
    public string|AnonymousIndividual $individual;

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
     * The value individual as carried; blank-node terms and '_:'-prefixed
     * strings hydrate as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public static function castIndividual(mixed $value, array $context): string|AnonymousIndividual
    {
        $individual = Hydration::single($value);
        if (is_string($individual) && $individual !== '') {
            return str_starts_with($individual, '_:')
                ? AnonymousIndividual::from([AnonymousIndividual::nodeID => $individual])
                : $individual; // the '_:' prefix marks the BLANK_NODE_LABEL shape (§2.11)
        }
        if ($individual instanceof AnonymousIndividual) {
            return $individual;
        }
        if (is_array($individual)
            && (Hydration::isBlankNodeTerm($individual) || isset($individual[AnonymousIndividual::nodeID]))) {
            return AnonymousIndividual::from($individual);
        }
        
        throw new PropertyRequiredException(
            'Property $individual is required (§8.2.3: ObjectHasValue( OPE a )).');
    }

}
