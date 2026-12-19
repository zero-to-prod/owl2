<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The ObjectIntersectionOf class expression (§8.1.1, Figure 7): "consists of
 * one or more class expressions CEi, and it contains all individuals that are
 * instances of every class expression CEi" — the production requires at least
 * two operands (ClassExpression ClassExpression { ClassExpression }), and the
 * operands form a set per §2.1 (order-insensitive: StructuralEquivalence
 * clause 2).
 * 
 * The spec's RDF block (§8.1.1): a:Student rdf:type owl:Class . a:Student
 * owl:intersectionOf ( a:Person a:StudentAtUniversity ) . — the context key is
 * that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Class_Expressions
 */
final readonly class ObjectIntersectionOf implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?array $classes = null,
    ) {
        if ($classes === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::classes => $classes,
        ]);
        $this->classes = $self->classes;
    }

    /** The context key for the operand set; RDF predicate owl:intersectionOf (§8.1.1 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Class_Expressions
     */
    public const classes = 'http://www.w3.org/2002/07/owl#intersectionOf';

    /**
     * The operand set (§8.1.1) — at least two class expressions (the production's
     * ClassExpression ClassExpression { ClassExpression }), a set per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Class_Expressions
     */
    #[Describe([ 'from' => self::classes, 'required' => true, 'cast' => [self::class, 'castClasses'] ])]
    public array $classes;

    /**
     * The operand set as carried — a set (§2.1), deduplicated by structural
     * equivalence, with the production's two-operand minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Class_Expressions
     */
    public static function castClasses(mixed $value, array $context): array
    {
        $classes = [];
        foreach (Hydration::terms($value) as $element) {
            $classes[] = self::castClassesElement($element);
        }
        if (count($classes) < 2) {
            throw new \DomainException(
                'ObjectIntersectionOf requires at least two class expressions (§8.1.1: ObjectIntersectionOf( CE1 CE2 { CE2 } )).');
        }

        return Hydration::unique($classes); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $classes association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Intersection_of_Class_Expressions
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

}
