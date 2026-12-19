<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DataComplementOf data range (§7.4, Figure 6): "consists of a data range
 * DR, and it contains all literals that are not contained in DR" — the
 * complement's arity is the arity of DR.
 * 
 * The data-range field key uses the plain production field name: the spec's §7
 * examples show rdfs:Datatype-typed blank nodes, and the complete triple
 * mapping is the OWL 2 Mapping to RDF Graphs, the serialization's system of
 * record.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Data_Ranges
 */
final readonly class DataComplementOf implements \Zerotoprod\Owl2\DataRange
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|DataRange|null $dataRange = null,
    ) {
        if ($dataRange === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::dataRange => $dataRange,
        ]);
        $this->dataRange = $self->dataRange;
    }

    /** The context key for the complemented data range (the plain production field name — see the class docblock).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Data_Ranges
     */
    public const dataRange = 'dataRange';

    /**
     * The complemented data range DR (§7.4) — a datatype IRI or a DataRange
     * instance.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Data_Ranges
     */
    #[Describe([ 'from' => self::dataRange, 'required' => true, 'cast' => [self::class, 'castDataRange'] ])]
    public string|DataRange $dataRange;

    /**
     * The complemented data range as carried: datatype IRIs pass through;
     * data-range bags route to the DataRange family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Data_Ranges
     */
    public static function castDataRange(mixed $value, array $context): string|DataRange
    {
        $dataRange = Hydration::single($value);
        if ($dataRange === null) {
            throw new PropertyRequiredException(
                'Property $dataRange is required (§7.4: DataComplementOf( DR )).');
        }
        
        return AxiomFactory::dataRange($dataRange);
    }

}
