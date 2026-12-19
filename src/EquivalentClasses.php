<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The EquivalentClasses axiom (§9.1.2, Figure 13): "states that all the class
 * expressions CEi are semantically equivalent to each other"; "this axiom
 * allows several class expressions to be considered as equivalent" — at least
 * two operands, a set per §2.1.
 * 
 * The RDF rendering uses owl:equivalentClass between pairs of operands.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Classes
 */
final readonly class EquivalentClasses implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $classes = null,
        ?array $annotations = null,
    ) {
        if ($classes === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::classes => $classes,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->classes = $self->classes;
        $this->annotations = $self->annotations;
    }

    /** The context key for the operand set; RDF predicate owl:equivalentClass.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Classes
     */
    public const classes = 'http://www.w3.org/2002/07/owl#equivalentClass';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The equivalent class expressions (§9.1.2) — at least two operands
     * (the production's ClassExpression ClassExpression { ClassExpression }), a
     * set per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Classes
     */
    #[Describe([ 'from' => self::classes, 'required' => true, 'cast' => [self::class, 'castClasses'] ])]
    public array $classes;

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
     * The operand set as carried — a set (§2.1), deduplicated by structural
     * equivalence, with the two-operand minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Classes
     */
    public static function castClasses(mixed $value, array $context): array
    {
        $classes = [];
        foreach (Hydration::terms($value) as $element) {
            $classes[] = self::castClassesElement($element);
        }
        if (count($classes) < 2) {
            throw new \DomainException(
                'EquivalentClasses requires at least two class expressions (§13.2: EquivalentClasses( CE1 CE2 { CEi } )).');
        }

        return Hydration::unique($classes); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $classes association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Equivalent_Classes
     */
    private static function castClassesElement(mixed $element): string|ClassExpression
    {
        $element = Hydration::single($element);
        if (is_string($element) && $element !== '') {
            return $element;
        }
        if ($element instanceof ClassExpression) {
            return $element;
        }
        if (is_array($element)) {
            return AxiomFactory::classExpression($element); // restriction bags hydrate recursively (§2.11)
        }
        
        throw new \DomainException('An operand must be a class IRI or a ClassExpression (§8).');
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
