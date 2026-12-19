<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DataPropertyRange axiom (§9.3.4/§9.3.5, Figure 16): "a data property axiom
 * DataPropertyRange( DPE DR) states that the literals connected by DPE are in DR".
 * 
 * The RDF rendering uses rdfs:range between the property and the data range — the context key for the dataRange position is that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Range
 */
final readonly class DataPropertyRange implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $property = null,
        string|DataRange|null $dataRange = null,
        ?array $annotations = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::dataRange => $dataRange,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->property = $self->property;
        $this->dataRange = $self->dataRange;
        $this->annotations = $self->annotations;
    }

    /** The context key for DPE (the triple's subject in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public const property = 'property';

    /** The context key for DR; RDF predicate rdfs:range.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    public const dataRange = 'rdfs:range';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The data property expression DPE — a data property IRI (§6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string $property;

    /**
     * The data range DR — a datatype IRI or a DataRange instance.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    #[Describe([ 'from' => self::dataRange, 'required' => true, 'cast' => [self::class, 'castDataRange'] ])]
    public string|DataRange $dataRange;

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
     * The data range as carried: datatype IRIs pass through; data-range bags route to the DataRange family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    public static function castDataRange(mixed $value, array $context): string|DataRange
    {
        $dataRange = Hydration::single($value);
        if ($dataRange === null) {
            throw new PropertyRequiredException(
                'Property $dataRange is required (DataPropertyRange( DPE DR)).');
        }
        
        return AxiomFactory::dataRange($dataRange);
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
