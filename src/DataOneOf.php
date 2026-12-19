<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The DataOneOf data range (§7.4, Figure 6): "contains exactly the specified
 * set of literals" — the enumeration is a set per §2.1.
 * 
 * The data-range field key uses the plain production field name: the spec's §7
 * examples show rdfs:Datatype-typed blank nodes, and the complete triple
 * mapping is the OWL 2 Mapping to RDF Graphs, the serialization's system of
 * record.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Literals
 */
final readonly class DataOneOf implements \Zerotoprod\Owl2\DataRange
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $literals = null,
    ) {
        if ($literals === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::literals => $literals,
        ]);
        $this->literals = $self->literals;
    }

    /** The context key for the enumerated literals (the plain production field name — see the class docblock).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Literals
     */
    public const literals = 'literals';

    /**
     * The enumerated set of literals (§7.4) — "exactly the specified set of
     * literals"; a set per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Literals
     */
    #[Describe([ 'from' => self::literals, 'required' => true, 'cast' => [self::class, 'castLiterals'] ])]
    public array $literals;

    /**
     * The enumerated literals as carried — a set (§2.1), deduplicated by
     * structural equivalence ("1"^^xsd:integer and "+1"^^xsd:integer are
     * structurally different, §5.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Literals
     */
    public static function castLiterals(mixed $value, array $context): array
    {
        $literals = [];
        foreach (Hydration::terms($value) as $element) {
            $literals[] = self::castLiteralsElement($element);
        }

        return Hydration::unique($literals); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $literals association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Literals
     */
    private static function castLiteralsElement(mixed $element): Literal
    {
        $element = Hydration::single($element);
        if ($element instanceof Literal) {
            return $element;
        }
        if (is_string($element) || is_array($element)) {
            // a bare string is the "abc" abbreviation of "abc@"^^rdf:PlainLiteral (§5.7)
            return Literal::from(is_array($element) ? $element : [Literal::lexicalForm => $element]);
        }
        
        throw new \DomainException('The association consists of literals (§5.7).');
    }

}
