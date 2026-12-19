<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The DifferentIndividuals axiom (§9.6.2, Figure 19): "an assertion axiom DifferentIndividuals( a1 … an )
 * states that all the individuals a_i are pairwise different" — at least two individuals per the production, a set per §2.1.
 * 
 * The spec's RDF block (§9.6.2): _:x rdf:type owl:AllDifferent . _:x
 * owl:members ( a:Peter a:Paul a:Mary ) . — the owl:members-keyed bag hydrates
 * as the individual set.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Individual_Inequality
 */
final readonly class DifferentIndividuals implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $individuals = null,
        ?array $annotations = null,
    ) {
        if ($individuals === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::individuals => $individuals,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->individuals = $self->individuals;
        $this->annotations = $self->annotations;
    }

    /** The context key for the individuals; the owl:members-keyed AllDifferent bag (§9.6.2's RDF block) hydrates as an alternative shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Inequality
     */
    public const individuals = 'individuals';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /** The RDF predicate of the AllDifferent membership list (§9.6.2's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Inequality
     */
    public const members = 'http://www.w3.org/2002/07/owl#members';

    /**
     * The individuals (§9.6) — at least two per the production, a set per
     * §2.1; owl:AllDifferent/owl:members bags hydrate as an alternative shape (§9.6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Inequality
     */
    #[Describe([ 'from' => self::individuals, 'required' => true, 'cast' => [self::class, 'castIndividuals'] ])]
    public array $individuals;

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
     * The individuals as carried — a set (§2.1), deduplicated by structural
     * equivalence, with the two-individual minimum enforced; the owl:members-keyed AllDifferent bag (§9.6.2's RDF block) hydrates as an alternative shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Inequality
     */
    public static function castIndividuals(mixed $value, array $context): array
    {
        $value ??= $context[self::members] ?? null; // the alternative bag shape
        $individuals = [];
        foreach (Hydration::terms($value) as $element) {
            $individuals[] = self::castIndividualsElement($element);
        }
        if (count($individuals) < 2) {
            throw new \DomainException(
                'DifferentIndividuals requires at least two individuals (§13.2: DifferentIndividuals( a1 a2 { ai } )).');
        }

        return Hydration::unique($individuals); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $individuals association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Inequality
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
