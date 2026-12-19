<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The SubClassOf axiom (§9.1.1, Figure 13): "A subclass axiom SubClassOf( CE1
 * CE2 ) states that the class expression CE1 is a subclass of the class
 * expression CE2" — equivalently, "each instance of one class expression is
 * also an instance of another class expression" (§9.1); the FSS is SubClassOf(
 * axiomAnnotations subClassExpression superClassExpression ).
 *
 * The spec's annotated example (§9): SubClassOf( Annotation( rdfs:comment
 * "Male people are people." ) a:Man a:Person ) serializes as a:Man
 * rdfs:subClassOf a:Person _:x . _:x rdf:type owl:Annotation . _:x
 * owl:annotatedSource a:Man . _:x owl:annotatedProperty rdfs:subClassOf . _:x
 * owl:annotatedTarget a:Person . _:x rdfs:comment "Male people are people." .
 * — both the bare triple and the reified annotation bag are accepted context
 * shapes (§9).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
 * @see https://www.w3.org/TR/owl2-syntax/#Class_Expression_Axioms
 * @see https://www.w3.org/TR/owl2-syntax/#Axioms
 */
final readonly class SubClassOf implements Axiom
{
    use DataModel;

    public function __construct(
        string|ClassExpression|null $subClass = null,
        string|ClassExpression|null $superClass = null,
        ?array $annotations = null,
    ) {
        if ($subClass === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::subClass => $subClass,
            self::superClass => $superClass,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->subClass = $self->subClass;
        $this->superClass = $self->superClass;
        $this->annotations = $self->annotations;
    }

    /** The context key for the sub-class expression; RDF predicate rdfs:subClassOf (§9.1.1 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
     */
    public const subClass = 'http://www.w3.org/2000/01/rdf-schema#subClassOf';

    /**
     * The sub-class expression CE1 (§9.1.1: subClassExpression :=
     * ClassExpression) — a named class IRI or a complex expression; the
     * reified bag's owl:annotatedSource carries it in the §9 example's shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
     */
    #[Describe(['from' => self::subClass, 'required' => true, 'cast' => [self::class, 'castSubClass']])]
    public string|ClassExpression $subClass;

    /** The context key for the super-class expression CE2 (§9.1.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
     */
    public const superClass = 'superClass';

    /**
     * The super-class expression CE2 (§9.1.1: superClassExpression :=
     * ClassExpression). In RDF, the super position of rdfs:subClassOf is the
     * triple's object (§9.1.1 RDF block); the reified bag's
     * owl:annotatedTarget carries it in the §9 example's shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
     */
    #[Describe(['from' => self::superClass, 'required' => true, 'cast' => [self::class, 'castSuperClass']])]
    public string|ClassExpression $superClass;

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The axiom annotations (§9) — a set (§2.1). "Axiom annotations have no
     * effect on the semantics of axioms … In contrast, axiom annotations do
     * affect structural equivalence" (§9) — StructuralEquivalence includes
     * them clause-by-clause; the reified owl:annotatedSource /
     * owl:annotatedProperty / owl:annotatedTarget bag of §9's example is
     * accepted as an alternative shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    #[Describe(['from' => self::annotations, 'cast' => [self::class, 'castAnnotations']])]
    public array $annotations;

    /**
     * The sub-class expression as carried, or the reified bag's
     * owl:annotatedSource (§9's example shape); restriction bags hydrate
     * recursively through the ClassExpression family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
     */
    public static function castSubClass(mixed $value, array $context): string|ClassExpression
    {
        $class = Hydration::single($context[self::subClass] ?? $context[Annotation::annotatedSource] ?? $value);
        if (is_string($class) && $class !== '') {
            return $class;
        }
        if ($class instanceof ClassExpression) {
            return $class;
        }
        if (is_array($class)) {
            return AxiomFactory::classExpression($class);
        }

        throw new PropertyRequiredException(
            'Property $subClass is required (§9.1.1: SubClassOf( axiomAnnotations subClassExpression superClassExpression )).'
        );
    }

    /**
     * The super-class expression as carried, or the reified bag's
     * owl:annotatedTarget (§9's example shape); restriction bags hydrate
     * recursively through the ClassExpression family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Subclass_Axioms
     */
    public static function castSuperClass(mixed $value, array $context): string|ClassExpression
    {
        $class = Hydration::single($context[self::superClass] ?? $context[Annotation::annotatedTarget] ?? $value);
        if (is_string($class) && $class !== '') {
            return $class;
        }
        if ($class instanceof ClassExpression) {
            return $class;
        }
        if (is_array($class)) {
            return AxiomFactory::classExpression($class);
        }

        throw new PropertyRequiredException(
            'Property $superClass is required (§9.1.1: SubClassOf( axiomAnnotations subClassExpression superClassExpression )).'
        );
    }

    /**
     * The axiom annotations as carried — a set (§2.1), deduplicated by
     * structural equivalence; the reified owl:annotatedSource /
     * owl:annotatedProperty / owl:annotatedTarget bag of §9's example is
     * accepted as an alternative shape.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public static function castAnnotations(mixed $value, array $context): array
    {
        return Hydration::annotations($value ?? Hydration::reifiedAnnotations($context));
    }
}
