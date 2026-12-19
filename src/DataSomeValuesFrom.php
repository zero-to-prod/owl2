<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DataSomeValuesFrom class expression (§8.4.1, Figure 10): "consists of a
 * list of data property expressions DPE1, …, DPEn and a data range DR", whose
 * "arity MUST be n"; it contains all those individuals that are connected by DPEi to literals lti such
 * that (lt1, …, ltn) is in DR. The data property expressions form an
 * {ordered,nonunique} association (§2.1): their positions pair with the tuple
 * arity of the data range.
 * 
 * The spec's RDF block (§8.4.1's example): _:x rdf:type owl:Restriction . _:x
 * owl:onProperty a:hasAge . _:x owl:someValuesFrom _:y . with the data range
 * as a separate node — the context keys are owl:onProperty (the spec's own RDF
 * blocks use owl:onProperty for data restrictions as well) and
 * owl:someValuesFrom.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Existential_Quantification_2
 */
final readonly class DataSomeValuesFrom implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $properties = null,
        string|DataRange|null $dataRange = null,
    ) {
        if ($properties === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::properties => $properties,
            self::dataRange => $dataRange,
        ]);
        $this->properties = $self->properties;
        $this->dataRange = $self->dataRange;
    }

    /** The context key for the DPE list; the spec's RDF blocks use owl:onProperty for data restrictions as well (§8.4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public const properties = 'http://www.w3.org/2002/07/owl#onProperty';

    /** The context key for the data range DR; RDF predicate owl:someValuesFrom.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    public const dataRange = 'http://www.w3.org/2002/07/owl#someValuesFrom';

    /**
     * The ordered list of data property expressions DPE1 … DPEn (§8.4) —
     * {ordered,nonunique} (§2.1): the positions pair with the tuple arity of the
     * data range, so the order is preserved and repetitions are meaningful.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    #[Describe([ 'from' => self::properties, 'required' => true, 'cast' => [self::class, 'castProperties'] ])]
    public array $properties;

    /**
     * The data range DR (§8.4) — "a data range DR whose arity MUST be n"
     * in the n-ary case; a datatype IRI or a DataRange instance.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    #[Describe([ 'from' => self::dataRange, 'required' => true, 'cast' => [self::class, 'castDataRange'] ])]
    public string|DataRange $dataRange;

    /**
     * The ordered DPE list as carried — {ordered,nonunique} (§2.1): the
     * index is preserved (no dedupe) and at least one DPE is required.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public static function castProperties(mixed $value, array $context): array
    {
        $properties = [];
        foreach (Hydration::terms($value) as $element) {
            $properties[] = self::castPropertiesElement($element);
        }
        if (count($properties) < 1) {
            throw new \DomainException(
                'DataSomeValuesFrom requires at least one data property expression (§8.4: DPE1 … DPEn).');
        }

        return Hydration::unique($properties); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $properties association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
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
     * The data range as carried: datatype IRIs pass through; data-range
     * bags route to the DataRange family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    public static function castDataRange(mixed $value, array $context): string|DataRange
    {
        $dataRange = Hydration::single($value);
        if ($dataRange === null) {
            throw new PropertyRequiredException(
                'Property $dataRange is required (§8.4: the data range DR whose arity MUST be n).');
        }
        
        return AxiomFactory::dataRange($dataRange);
    }

}
