<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The shared bag-shape rules of §2.11 ("Rules carried by the casts"), as
 * static helpers the per-class casts compose. Hydration takes the
 * subject-centric property bag used across the package family — predicate IRI
 * ⇒ list of RDF/PHP terms (the shape the spec's own "RDF:" example blocks
 * expose) — alongside direct structural arguments.
 *
 * This class is an implementation home for the §2.11 rules; it represents no
 * UML construct of the structural specification.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
 */
readonly class Hydration
{
    /**
     * A one-element RDF property list unwraps to its term (bags carry
     * predicate ⇒ list<term>, §2.11): `'owl:onProperty' => ['a:fatherOf']`
     * hydrates as `'a:fatherOf'`. Term-shaped arrays (literals, blank nodes)
     * and multi-element lists pass through untouched.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     */
    public static function single(mixed $value): mixed
    {
        if (is_array($value) && array_is_list($value) && count($value) === 1) {
            return $value[0];
        }

        return $value;
    }

    /**
     * The context value as a list of terms: scalars and instances wrap into a
     * one-element list, arrays pass through (§2.11).
     */
    public static function terms(mixed $value): array
    {
        return is_array($value) ? $value : [$value];
    }

    /**
     * Set semantics on hydrated elements: duplicates "SHOULD be eliminated"
     * (§2.1), by structural equivalence — not === — preserving first-occurrence
     * order (the order of an unordered association is not meaningful).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
     */
    public static function unique(array $items): array
    {
        $unique = [];
        foreach ($items as $item) {
            foreach ($unique as $kept) {
                if (StructuralEquivalence::equal($kept, $item)) {
                    continue 2;
                }
            }
            $unique[] = $item;
        }

        return $unique;
    }

    /**
     * Whether an array is an RDF/PHP literal term (the `value`/`lang`/
     * `datatype` shape the family hydrates, §2.11) rather than a structural
     * bag keyed by predicate IRIs.
     */
    public static function isLiteralTerm(array $value): bool
    {
        return isset($value['value']) || isset($value['lang'])
            || isset($value['datatype']) || ($value['type'] ?? null) === 'literal';
    }

    /**
     * Whether an array is an RDF/PHP blank-node term (`'type' => 'bnode'`,
     * §2.11: "Blank nodes → AnonymousIndividual (nodeID from the bag's id)").
     */
    public static function isBlankNodeTerm(array $value): bool
    {
        return ($value['type'] ?? null) === 'bnode';
    }

    /**
     * The reified-bag alternative shape for axiom annotations (§9's annotated
     * SubClassOf example): when the context is the reification node's bag —
     * owl:annotatedSource / owl:annotatedProperty / owl:annotatedTarget — the
     * axiom's annotations are the reifier node's remaining predicate triples.
     * The reifier's own rdf:type triple marks the reification; it is not an
     * annotation.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public static function reifiedAnnotations(array $context): ?array
    {
        if (!isset($context[Annotation::annotatedProperty])) {
            return null;
        }

        return self::annotationsFromPredicates($context, [
            Annotation::annotatedSource,
            Annotation::annotatedProperty,
            Annotation::annotatedTarget,
        ]);
    }

    /**
     * An annotations value (§10.1: annotationAnnotations := { Annotation },
     * axiomAnnotations := { Annotation}) as a deduplicated list<Annotation>:
     * Annotation instances pass through; structural arrays hydrate via
     * Annotation::from; predicate-keyed bags yield one annotation per
     * (predicate, term) pair (§2.11).
     */
    public static function annotations(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        $items = match (true) {
            $value instanceof Annotation => [$value],
            is_array($value) && !array_is_list($value) => [$value],
            is_array($value) => $value,
            default => [],
        };
        $annotations = [];
        foreach ($items as $item) {
            if ($item instanceof Annotation) {
                $annotations[] = $item;
                continue;
            }
            if (is_array($item) && isset($item[Annotation::property])) {
                $annotations[] = Annotation::from($item);
                continue;
            }
            if (is_array($item)) {
                $annotations = [...$annotations, ...self::annotationsFromPredicates($item)];
            }
        }

        return self::unique($annotations);
    }

    /**
     * One annotation per (predicate IRI, term) pair of a predicate-keyed bag;
     * term-shape keys (type/value/lang/datatype/nodeID) are not predicates.
     */
    private static function annotationsFromPredicates(array $bag, array $extraSkip = []): array
    {
        $skip = ['type', 'nodeID', 'value', 'lang', 'datatype', ...$extraSkip];
        $annotations = [];
        foreach ($bag as $key => $values) {
            if (!is_string($key) || in_array($key, $skip, true) || !str_contains($key, '://')) {
                continue;
            }
            foreach (is_array($values) ? $values : [$values] as $term) {
                $annotations[] = Annotation::from([
                    Annotation::property => $key,
                    Annotation::value => $term,
                ]);
            }
        }

        return $annotations;
    }
}
