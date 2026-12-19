<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DisjointUnion axiom (§9.1.4, Figure 13): "a disjoint union axiom
 * DisjointUnion( C CE1 … CEn ) states that a class C is a disjoint union of the
 * class expressions CEi … covering axioms"; "Each such axiom can be seen as a
 * syntactic shortcut for" EquivalentClasses( C ObjectUnionOf( CE1 … CEn ) ) +
 * DisjointClasses( CE1 … CEn ) (§9.1.4).
 * 
 * The spec's RDF block (§9.1.4): a:Child owl:disjointUnionOf ( a:Boy a:Girl ) .
 * — the context key for the disjoint class expressions is that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
 */
final readonly class DisjointUnion implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|ClassExpression|null $class = null,
        ?array $disjointClassExpressions = null,
        ?array $annotations = null,
    ) {
        if ($class === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::classExpression => $class,
            self::disjointClassExpressions => $disjointClassExpressions,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->class = $self->class;
        $this->disjointClassExpressions = $self->disjointClassExpressions;
        $this->annotations = $self->annotations;
    }

    /** The context key for the covering class C (the triple's subject in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    public const classExpression = 'class';

    /** The context key for the disjoint class expressions; RDF predicate owl:disjointUnionOf (§9.1.4 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    public const disjointClassExpressions = 'http://www.w3.org/2002/07/owl#disjointUnionOf';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The covered class C (§9.1.4) — the class the disjoint union axiom is
     * about; a named class IRI or a class expression.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    #[Describe([ 'from' => self::classExpression, 'required' => true, 'cast' => [self::class, 'castClass'] ])]
    public string|ClassExpression $class;

    /**
     * The disjoint class expressions CE1 … CEn (§9.1.4) — at least two
     * operands, a set per §2.1.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    #[Describe([ 'from' => self::disjointClassExpressions, 'required' => true, 'cast' => [self::class, 'castDisjointClassExpressions'] ])]
    public array $disjointClassExpressions;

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
     * The covered class as carried; restriction bags hydrate recursively
     * through the ClassExpression family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    public static function castClass(mixed $value, array $context): string|ClassExpression
    {
        $class = Hydration::single($value);
        if (is_string($class) && $class !== '') {
            return $class;
        }
        if ($class instanceof ClassExpression) {
            return $class;
        }
        if (is_array($class)) {
            return AxiomFactory::classExpression($class); // restriction bags hydrate recursively (§2.11)
        }
        
        throw new PropertyRequiredException(
            'Property $class is required (§9.1.4: DisjointUnion( C CE1 … CEn )).');
    }


    /**
     * The operand set as carried — a set (§2.1), deduplicated by structural
     * equivalence, with the two-operand minimum enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    public static function castDisjointClassExpressions(mixed $value, array $context): array
    {
        $disjointClassExpressions = [];
        foreach (Hydration::terms($value) as $element) {
            $disjointClassExpressions[] = self::castDisjointClassExpressionsElement($element);
        }
        if (count($disjointClassExpressions) < 2) {
            throw new \DomainException(
                'DisjointUnion requires at least two class expressions (§9.1.4: DisjointUnion( C CE1 … CEn )).');
        }

        return Hydration::unique($disjointClassExpressions); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $disjointClassExpressions association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Disjoint_Union_of_Class_Expressions
     */
    private static function castDisjointClassExpressionsElement(mixed $element): string|ClassExpression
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
