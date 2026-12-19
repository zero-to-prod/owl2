<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The DataIntersectionOf data range (§7.2/§7.3, Figure 6): "consists of one or more data
 * ranges DRi, and it contains all tuples of literals that are contained in each data range DRi for 1 ≤ i ≤ n. All data ranges DRi MUST be of the same
 * arity" — at least two operands, a set per §2.1. The data-range field keys
 * use the plain production field names: the spec's §7 examples show
 * rdfs:Datatype-typed blank nodes, and the complete triple mapping is the OWL 2
 * Mapping to RDF Graphs, the serialization's system of record.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Data_Ranges
 */
final readonly class DataIntersectionOf implements \Zerotoprod\Owl2\DataRange
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $dataRanges = null,
    ) {
        if ($dataRanges === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::dataRanges => $dataRanges,
        ]);
        $this->dataRanges = $self->dataRanges;
    }

    /** The context key for the operand set (the plain production field name — see the class docblock).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Data_Ranges
     */
    public const dataRanges = 'dataRanges';

    /**
     * The operand set — at least two data ranges of the same arity (§7.2/§7.3),
     * a set per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Data_Ranges
     */
    #[Describe([ 'from' => self::dataRanges, 'required' => true, 'cast' => [self::class, 'castDataRanges'] ])]
    public array $dataRanges;

    /**
     * The operand set as carried — a set (§2.1), deduplicated by structural
     * equivalence, with the two-operand minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Data_Ranges
     */
    public static function castDataRanges(mixed $value, array $context): array
    {
        $dataRanges = [];
        foreach (Hydration::terms($value) as $element) {
            $dataRanges[] = self::castDataRangesElement($element);
        }
        if (count($dataRanges) < 2) {
            throw new \DomainException(
                'DataIntersectionOf requires at least two data ranges (§13.2: DataIntersectionOf( DR1 DR2 { DRi } )).');
        }

        return Hydration::unique($dataRanges); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $dataRanges association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Data_Ranges
     */
    private static function castDataRangesElement(mixed $element): string|DataRange
    {
        $element = Hydration::single($element);
        if ($element === null) {
            throw new \DomainException('A data range is required (§7).');
        }
        
        return AxiomFactory::dataRange($element);
    }

}
