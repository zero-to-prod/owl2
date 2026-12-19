<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;


/**
 * The structural-equivalence function of §2.1, as four clauses over the
 * package's values:
 *
 *   1. atomic values — equal per the UML type's equality (string ===, int ===);
 *   2. unordered associations without repetitions — each element of o1 is
 *      structurally equivalent to some element of o2 and vice versa;
 *   3. ordered associations with repetitions — same number of elements and
 *      each element equivalent to the element with the same index;
 *   4. instances of UML classes — instances of the same UML class (PHP class
 *      identity) and each association equivalent to the corresponding one.
 *
 * "Note that this is a syntactic, rather than a semantic notion" (§2.1) —
 * ObjectUnionOf(a:Person a:Animal) IS equivalent to ObjectUnionOf(a:Animal
 * a:Person) (clause 2), while ObjectUnionOf(a:Person
 * ObjectComplementOf(a:Person)) is NOT equivalent to owl:Thing (no semantic
 * simplification). "axioms will not be structurally equivalent if their axiom
 * annotations are not structurally equivalent" (§9).
 *
 * The per-class dispatch table ({@see SHAPES}) records, for every UML-class
 * instance the package represents, whether each association is a set (§2.1's
 * set default), an `{ordered,nonunique}` list (§2.1), or a plain value —
 * every comparison is a composition of the clause helpers.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
 */
readonly class StructuralEquivalence
{
    /** Association kinds: 'v' — value (clause 1/4 recursion), 's' — unordered set without repetitions (clause 2), 'l' — ordered list with repetitions (clause 3). */
    private const V = 'v';
    private const S = 's';
    private const L = 'l';

    /**
     * The per-UML-class association table: property name ⇒ clause kind.
     * Classes absent from a class's row carry no associations.
     */
    private const SHAPES = [
        AnonymousIndividual::class => ['nodeID' => self::V],
        Literal::class => ['lexicalForm' => self::V, 'datatype' => self::V],
        InverseObjectProperty::class => ['objectProperty' => self::V],
        Annotation::class => ['property' => self::V, 'value' => self::V, 'annotations' => self::S],
        // Data ranges (Figure 6).
        DatatypeRestriction::class => ['datatype' => self::V, 'facets' => self::S],
        FacetRestriction::class => ['facet' => self::V, 'value' => self::V],
        DataIntersectionOf::class => ['dataRanges' => self::S],
        DataUnionOf::class => ['dataRanges' => self::S],
        DataComplementOf::class => ['dataRange' => self::V],
        DataOneOf::class => ['literals' => self::S],
        // Class expressions (Figures 7–11).
        ObjectIntersectionOf::class => ['classes' => self::S],
        ObjectUnionOf::class => ['classes' => self::S],
        ObjectComplementOf::class => ['class' => self::V],
        ObjectOneOf::class => ['individuals' => self::S],
        ObjectSomeValuesFrom::class => ['property' => self::V, 'class' => self::V],
        ObjectAllValuesFrom::class => ['property' => self::V, 'class' => self::V],
        ObjectHasValue::class => ['property' => self::V, 'individual' => self::V],
        ObjectHasSelf::class => ['property' => self::V],
        ObjectMinCardinality::class => ['cardinality' => self::V, 'property' => self::V, 'class' => self::V],
        ObjectMaxCardinality::class => ['cardinality' => self::V, 'property' => self::V, 'class' => self::V],
        ObjectExactCardinality::class => ['cardinality' => self::V, 'property' => self::V, 'class' => self::V],
        DataSomeValuesFrom::class => ['properties' => self::L, 'dataRange' => self::V],
        DataAllValuesFrom::class => ['properties' => self::L, 'dataRange' => self::V],
        DataHasValue::class => ['property' => self::V, 'literal' => self::V],
        DataMinCardinality::class => ['cardinality' => self::V, 'property' => self::V, 'dataRange' => self::V],
        DataMaxCardinality::class => ['cardinality' => self::V, 'property' => self::V, 'dataRange' => self::V],
        DataExactCardinality::class => ['cardinality' => self::V, 'property' => self::V, 'dataRange' => self::V],
        // Axioms (Figures 12–21, 23) — every axiom also carries the
        // axiomAnnotations set (§9), which participates in equivalence (§9).
        Declaration::class => ['entityType' => self::V, 'entity' => self::V, 'annotations' => self::S],
        SubClassOf::class => ['subClass' => self::V, 'superClass' => self::V, 'annotations' => self::S],
        EquivalentClasses::class => ['classes' => self::S, 'annotations' => self::S],
        DisjointClasses::class => ['classes' => self::S, 'annotations' => self::S],
        DisjointUnion::class => ['class' => self::V, 'disjointClassExpressions' => self::S, 'annotations' => self::S],
        SubObjectPropertyOf::class => ['subProperty' => self::V, 'superProperty' => self::V, 'annotations' => self::S],
        ObjectPropertyChain::class => ['properties' => self::L],
        EquivalentObjectProperties::class => ['properties' => self::S, 'annotations' => self::S],
        DisjointObjectProperties::class => ['properties' => self::S, 'annotations' => self::S],
        InverseObjectProperties::class => ['properties' => self::S, 'annotations' => self::S],
        ObjectPropertyDomain::class => ['property' => self::V, 'class' => self::V, 'annotations' => self::S],
        ObjectPropertyRange::class => ['property' => self::V, 'class' => self::V, 'annotations' => self::S],
        FunctionalObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        InverseFunctionalObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        ReflexiveObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        IrreflexiveObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        SymmetricObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        AsymmetricObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        TransitiveObjectProperty::class => ['property' => self::V, 'annotations' => self::S],
        SubDataPropertyOf::class => ['subProperty' => self::V, 'superProperty' => self::V, 'annotations' => self::S],
        EquivalentDataProperties::class => ['properties' => self::S, 'annotations' => self::S],
        DisjointDataProperties::class => ['properties' => self::S, 'annotations' => self::S],
        DataPropertyDomain::class => ['property' => self::V, 'class' => self::V, 'annotations' => self::S],
        DataPropertyRange::class => ['property' => self::V, 'dataRange' => self::V, 'annotations' => self::S],
        FunctionalDataProperty::class => ['property' => self::V, 'annotations' => self::S],
        DatatypeDefinition::class => ['datatype' => self::V, 'dataRange' => self::V, 'annotations' => self::S],
        HasKey::class => ['class' => self::V, 'objectProperties' => self::S, 'dataProperties' => self::S, 'annotations' => self::S],
        SameIndividual::class => ['individuals' => self::S, 'annotations' => self::S],
        DifferentIndividuals::class => ['individuals' => self::S, 'annotations' => self::S],
        ClassAssertion::class => ['class' => self::V, 'individual' => self::V, 'annotations' => self::S],
        ObjectPropertyAssertion::class => ['property' => self::V, 'sourceIndividual' => self::V, 'targetIndividual' => self::V, 'annotations' => self::S],
        NegativeObjectPropertyAssertion::class => ['property' => self::V, 'sourceIndividual' => self::V, 'targetIndividual' => self::V, 'annotations' => self::S],
        DataPropertyAssertion::class => ['property' => self::V, 'sourceIndividual' => self::V, 'value' => self::V, 'annotations' => self::S],
        NegativeDataPropertyAssertion::class => ['property' => self::V, 'sourceIndividual' => self::V, 'value' => self::V, 'annotations' => self::S],
        AnnotationAssertion::class => ['property' => self::V, 'subject' => self::V, 'value' => self::V, 'annotations' => self::S],
        SubAnnotationPropertyOf::class => ['subProperty' => self::V, 'superProperty' => self::V, 'annotations' => self::S],
        AnnotationPropertyDomain::class => ['property' => self::V, 'domain' => self::V, 'annotations' => self::S],
        AnnotationPropertyRange::class => ['property' => self::V, 'range' => self::V, 'annotations' => self::S],
    ];

    /**
     * The normative four-clause function over any two package values:
     * atomic values compare per the UML type's equality (clause 1); UML-class
     * instances compare as "instances of the same UML class, and each
     * association … structurally equivalent to the corresponding association"
     * (clause 4) using the per-association kinds of {@see SHAPES}; bare lists
     * compare as ordered associations (clause 3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     */
    public static function equal(mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }
        if (!is_object($a) || !is_object($b)) {
            if (is_array($a) && is_array($b)) {
                return self::listsEqual($a, $b, self::equal(...));
            }

            return false;
        }
        if (get_class($a) !== get_class($b)) {
            return false; // "instances of the same UML class" (§2.1)
        }
        $shape = self::SHAPES[get_class($a)] ?? null;
        if ($shape === null) {
            throw new \LogicException('No structural-equivalence shape is registered for ' . get_class($a) . ' (§2.1).');
        }
        foreach ($shape as $field => $kind) {
            $x = $a->{$field};
            $y = $b->{$field};
            $equal = match ($kind) {
                self::S => self::setsEqual(is_array($x) ? $x : [$x], is_array($y) ? $y : [$y], self::equal(...)),
                self::L => self::listsEqual(is_array($x) ? $x : [$x], is_array($y) ? $y : [$y], self::equal(...)),
                default => self::equal($x, $y),
            };
            if (!$equal) {
                return false;
            }
        }

        return true;
    }

    /** Clause 2: unordered associations without repetitions (§2.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     */
    public static function setsEqual(array $a, array $b, callable $elementEqual): bool
    {
        foreach ($a as $x) {
            $found = false;
            foreach ($b as $y) {
                if ($elementEqual($x, $y)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }

        return count($a) === count($b);
    }

    /** Clause 3: ordered associations with repetitions (§2.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     */
    public static function listsEqual(array $a, array $b, callable $elementEqual): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $i => $x) {
            if (!$elementEqual($x, $b[$i])) {
                return false;
            }
        }

        return true;
    }

    /** Clause 4 for axioms: same class + each association equivalent (§2.1); includes axiom annotations (§9).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public static function axiomsEqual(Axiom $a, Axiom $b): bool
    {
        return self::equal($a, $b);
    }
}
