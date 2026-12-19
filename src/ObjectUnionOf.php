<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;

/**
 * The ObjectUnionOf class expression (§8.1.2, Figure 7): "consists of one or
 * more class expressions CEi, and it contains all those individuals that are
 * instances of at least one class expression CEi" — at least two operands, a
 * set per §2.1: "the order of the elements in an unordered association is not
 * important", so ObjectUnionOf(a:Person a:Animal) IS structurally equivalent to
 * ObjectUnionOf(a:Animal a:Person) (§2.1's own example, StructuralEquivalence
 * clause 2).
 * 
 * The spec's RDF block (§8.1.2): a:Parent rdf:type owl:Class . a:Parent
 * owl:unionOf ( a:Father a:Mother ) . — the context key is that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Union_of_Class_Expressions
 */
final readonly class ObjectUnionOf implements \Zerotoprod\Owl2\ClassExpression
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

    /** The context key for the operand set; RDF predicate owl:unionOf (§8.1.2 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Union_of_Class_Expressions
     */
    public const classes = 'http://www.w3.org/2002/07/owl#unionOf';

    /**
     * The operand set (§8.1.2) — at least two class expressions; a set per §2.1,
     * whose order is not meaningful.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Union_of_Class_Expressions
     */
    #[Describe([ 'from' => self::classes, 'required' => true, 'cast' => [self::class, 'castClasses'] ])]
    public array $classes;

    /**
     * The operand set as carried — a set (§2.1), deduplicated by structural
     * equivalence (the §2.1 duplicate-flattening rule), with the two-operand
     * minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Union_of_Class_Expressions
     */
    public static function castClasses(mixed $value, array $context): array
    {
        $classes = [];
        foreach (Hydration::terms($value) as $element) {
            $classes[] = self::castClassesElement($element);
        }
        if (count($classes) < 2) {
            throw new \DomainException(
                'ObjectUnionOf requires at least two class expressions (§8.1.2: ObjectUnionOf( CE1 CE2 { CE2 } )).');
        }

        return Hydration::unique($classes); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $classes association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Union_of_Class_Expressions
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
