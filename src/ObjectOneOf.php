<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The ObjectOneOf class expression (§8.1.4, Figure 7): "consists of a set of
 * individuals, and it contains exactly the individuals that occur in that set" —
 * Individual := NamedIndividual | AnonymousIndividual (§5.6), so the elements
 * are IRI strings and AnonymousIndividual value objects.
 * 
 * The spec's RDF block (§8.1.4): _:x rdf:type owl:Restriction . _:x owl:oneOf
 * ( a:Peter a:Paul a:Mary ) . — the context key is that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Individuals
 */
final readonly class ObjectOneOf implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $individuals = null,
    ) {
        if ($individuals === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::individuals => $individuals,
        ]);
        $this->individuals = $self->individuals;
    }

    /** The context key for the enumerated individuals; RDF predicate owl:oneOf (§8.1.4 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Individuals
     */
    public const individuals = 'http://www.w3.org/2002/07/owl#oneOf';

    /**
     * The enumerated set of individuals (§8.1.4) — a set per §2.1; two anonymous
     * individuals are distinct unless their node IDs coincide (§5.6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Individuals
     */
    #[Describe([ 'from' => self::individuals, 'required' => true, 'cast' => [self::class, 'castIndividuals'] ])]
    public array $individuals;

    /**
     * The enumerated individuals as carried — a set (§2.1), deduplicated by
     * structural equivalence; '_:'-prefixed strings and blank-node terms hydrate
     * as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Individuals
     */
    public static function castIndividuals(mixed $value, array $context): array
    {
        $individuals = [];
        foreach (Hydration::terms($value) as $element) {
            $individuals[] = self::castIndividualsElement($element);
        }

        return Hydration::unique($individuals); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $individuals association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Enumeration_of_Individuals
     */
    private static function castIndividualsElement(mixed $element): string|AnonymousIndividual
    {
        $element = Hydration::single($element);
        if (is_string($element) && $element !== '') {
            return str_starts_with($element, '_:')
                ? AnonymousIndividual::from([AnonymousIndividual::nodeID => $element])
                : $element; // the '_:' prefix marks the BLANK_NODE_LABEL shape (§2.11)
        }
        if ($element instanceof AnonymousIndividual) {
            return $element;
        }
        if (is_array($element)
            && (Hydration::isBlankNodeTerm($element) || isset($element[AnonymousIndividual::nodeID]))) {
            return AnonymousIndividual::from($element);
        }
        
        throw new \DomainException('An individual is a NamedIndividual IRI or an AnonymousIndividual (§5.6).');
    }

}
