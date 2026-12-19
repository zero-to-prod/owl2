<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DatatypeDefinition axiom (§9.4, Figure 17): "a datatype definition
 * DatatypeDefinition( DT DR ) defines the datatype DT as being semantically
 * equivalent to the data range DR"; "the latter MUST be a unary data range" in
 * OWL 2 DL. Datatypes defined this way "support no facets so they MUST NOT
 * occur in datatype restrictions … have empty lexical spaces and therefore they
 * MUST NOT occur in literals … datatype definitions are not substitutes for
 * declarations" (§9.4) — the DL-only side conditions are docblock-noted here
 * and validated in the DL gate (§4 of this document).
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Definitions
 */
final readonly class DatatypeDefinition implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $datatype = null,
        string|DataRange|null $dataRange = null,
        ?array $annotations = null,
    ) {
        if ($datatype === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::datatype => $datatype,
            self::dataRange => $dataRange,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->datatype = $self->datatype;
        $this->dataRange = $self->dataRange;
        $this->annotations = $self->annotations;
    }

    /** The context key for the defined datatype DT (Datatype := IRI, §5.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatypes
     */
    public const datatype = 'datatype';

    /** The context key for the defining data range DR.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    public const dataRange = 'dataRange';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The defined datatype DT (§9.4) — a datatype IRI.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatypes
     */
    #[Describe([ 'from' => self::datatype, 'required' => true, 'cast' => [self::class, 'castDatatype'] ])]
    public string $datatype;

    /**
     * The defining data range DR (§9.4) — "the latter MUST be a unary data
     * range" in OWL 2 DL; a datatype IRI or a DataRange instance.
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
     * The datatype IRI as carried (Datatype := IRI, §5.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatypes
     */
    public static function castDatatype(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $datatype is required (§9.4: DatatypeDefinition( DT DR )).');
    }


    /**
     * The data range as carried: datatype IRIs pass through; data-range bags
     * route to the DataRange family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
     */
    public static function castDataRange(mixed $value, array $context): string|DataRange
    {
        $dataRange = Hydration::single($value);
        if ($dataRange === null) {
            throw new PropertyRequiredException(
                'Property $dataRange is required (§9.4: DatatypeDefinition( DT DR )).');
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
