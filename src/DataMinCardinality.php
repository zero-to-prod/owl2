<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\Rdf\Vocabulary as RdfsVocabulary;
use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DataMinCardinality class expression (§8.5.1, Figure 11): "consists of a nonnegative
 * integer n, a data property expression DPE, and a data range DR, and it
 * contains all those individuals that are connected by DPE to at least n
 * different literals in DR. If DR is not present, it is taken to be
 * rdfs:Literal." The default is applied by the cast, not left null — a
 * hydrated unqualified restriction has rdfs:Literal as its qualifier ("All
 * cardinality restrictions can be qualified or unqualified", Figure 11).
 * 
 * The unqualified form serializes with owl:minCardinality and owl:onProperty
 * (§8.5.1's RDF block; the qualified form per the OWL 2 Mapping to RDF Graphs,
 * a backing document).
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality_2
 */
final readonly class DataMinCardinality implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?int $cardinality = null,
        ?string $property = null,
        string|DataRange|null $dataRange = null,
    ) {
        if ($cardinality === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::cardinality => $cardinality,
            self::property => $property,
            ...($dataRange !== null ? [self::dataRange => $dataRange] : []),
        ]);
        $this->cardinality = $self->cardinality;
        $this->property = $self->property;
        $this->dataRange = $self->dataRange;
    }

    /** The context key for n (§2.3: "digits between 0 and 9").
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Integers.2C_Characters.2C_Strings.2C_Language_Tags.2C_and_Node_IDs
     */
    public const cardinality = 'cardinality';

    /** The context key for DPE; RDF predicate owl:onProperty (§8.5.1's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /** The context key for the optional qualifying data range DR (the plain production field name — owl:onDataRange belongs to the OWL 2 Mapping to RDF Graphs, a backing document).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality_2
     */
    public const dataRange = 'dataRange';

    /**
     * The nonnegative integer n — "a nonempty finite sequence of digits
     * between 0 and 9" (§2.3); the cast parses digits and rejects signs.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Integers.2C_Characters.2C_Strings.2C_Language_Tags.2C_and_Node_IDs
     */
    #[Describe([ 'from' => self::cardinality, 'required' => true, 'cast' => [self::class, 'castCardinality'] ])]
    public int $cardinality;

    /**
     * The data property expression DPE (§8.5) — "The only allowed data
     * property expression is a data property" (§6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string $property;

    /**
     * The qualifying data range DR. "If DR is not present, it is taken to
     * be rdfs:Literal" — the cast applies the default, so this property is never
     * null after hydration.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality_2
     */
    #[Describe([ 'from' => self::dataRange, 'cast' => [self::class, 'castDataRange'] ])]
    public string|DataRange $dataRange;

    /**
     * The nonNegativeInteger terminal: "digits between 0 and 9" (§2.3); an
     * RDF literal term carrying n unwraps first.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Integers.2C_Characters.2C_Strings.2C_Language_Tags.2C_and_Node_IDs
     */
    public static function castCardinality(mixed $value, array $context): int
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
     * The qualifying data range, with the §8.5 default applied: "If DR is
     * not present, it is taken to be rdfs:Literal".
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Minimum_Cardinality_2
     */
    public static function castDataRange(mixed $value, array $context): string|DataRange
    {
        $dataRange = Hydration::single($value);
        if ($dataRange === null) {
            return RdfsVocabulary::Literal; // "If DR is not present, it is taken to be rdfs:Literal" (§8.5.1)
        }
        
        return AxiomFactory::dataRange($dataRange);
    }

}
