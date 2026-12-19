<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DataHasValue class expression (§8.4.3, Figure 10): "consists of a data
 * property expression DPE and a literal l, and it contains all those individuals
 * that are connected by DPE to l"; "such a class expression can be seen as a
 * syntactic shortcut for the class expression DataSomeValuesFrom( DPE
 * DataOneOf( l ) )" (§8.4.3).
 * 
 * The spec's RDF block (§8.4.3's example, §8.5): _:x rdf:type owl:Restriction .
 * _:x owl:onProperty a:hasAge . _:x owl:hasValue "17"^^xsd:integer . — the
 * context keys are those predicates.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Literal_Value_Restriction
 */
final readonly class DataHasValue implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $property = null,
        ?Literal $literal = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::literal => $literal,
        ]);
        $this->property = $self->property;
        $this->literal = $self->literal;
    }

    /** The context key for DPE; RDF predicate owl:onProperty (the spec's RDF blocks use owl:onProperty for data restrictions as well).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /** The context key for the value literal; RDF predicate owl:hasValue (§8.4.3 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public const literal = 'http://www.w3.org/2002/07/owl#hasValue';

    /**
     * The data property expression DPE (§8.4.3) — "The only allowed data
     * property expression is a data property" (§6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string $property;

    /**
     * The value literal l (§8.4.3) — the structural Literal of §5.7.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    #[Describe([ 'from' => self::literal, 'required' => true, 'cast' => [self::class, 'castLiteral'] ])]
    public Literal $literal;

    /**
     * The data property IRI as carried (§6.2: DataPropertyExpression := DataProperty).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public static function castProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $property is required (§6.2: DataPropertyExpression := DataProperty).');
    }


    /**
     * The value literal as carried; RDF/PHP term shapes and bare strings
     * (the plain-literal abbreviation) hydrate through the expansion casts.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public static function castLiteral(mixed $value, array $context): Literal
    {
        $literal = Hydration::single($value);
        if ($literal instanceof Literal) {
            return $literal;
        }
        if (is_string($literal) || is_array($literal)) {
            // a bare string is the "abc" abbreviation of "abc@"^^rdf:PlainLiteral (§5.7)
            return Literal::from(is_array($literal) ? $literal : [Literal::lexicalForm => $literal]);
        }
        
        throw new PropertyRequiredException(
            'Property $literal is required (§8.4.3: DataHasValue( DPE l )).');
    }

}
