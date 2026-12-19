<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The SameIndividual axiom (§9.6.1, Figure 19): "an assertion axiom SameIndividual( a1 … an )
 * states that all the individuals a_i are the same" — at least two individuals per the production, a set per §2.1.
 * 
 * The RDF rendering uses owl:sameAs between pairs of individuals.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Individual_Equality
 */
final readonly class SameIndividual implements \Zerotoprod\Owl2\Axiom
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

    /** The context key for the individuals.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Equality
     */
    public const individuals = 'individuals';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The individuals (§9.6) — at least two per the production, a set per
     * §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Equality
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
     * equivalence, with the two-individual minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Equality
     */
    public static function castIndividuals(mixed $value, array $context): array
    {
        $individuals = [];
        foreach (Hydration::terms($value) as $element) {
            $individuals[] = self::castIndividualsElement($element);
        }
        if (count($individuals) < 2) {
            throw new \DomainException(
                'SameIndividual requires at least two individuals (§13.2: SameIndividual( a1 a2 { ai } )).');
        }

        return Hydration::unique($individuals); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $individuals association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individual_Equality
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
