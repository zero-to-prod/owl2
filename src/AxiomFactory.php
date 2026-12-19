<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;


/**
 * The axiom-family hydration switch: one `match` over the context's
 * production discriminator. An explicit `'axiom' => 'SubClassOf'`-style key
 * wins; otherwise shape inference applies (e.g. rdfs:subClassOf present →
 * SubClassOf; rdf:type owl:Restriction-shaped restriction bags are *class
 * expressions*, not axioms, and route to the ClassExpression family via
 * {@see classExpression()}). This factory is the single place shape-inference
 * heuristics live; every class also hydrates directly via its own from().
 *
 * Shape inference resolves only the unambiguous predicates; where the RDF
 * rendering of two axiom kinds shares a predicate (e.g. owl:equivalentClass of
 * DatatypeDefinition, rdfs:domain/rdfs:range of the object- and data-property
 * axioms, the rdf:type characteristics shared by the object- and
 * data-property variants), the object-property/class-expression variant is
 * the inferred default and the discriminator key (or direct class hydration)
 * selects the other — the distinction is DL typing information the bag does
 * not carry.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Axioms
 * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
 */
readonly class AxiomFactory
{
    /** The explicit production-discriminator key. */
    public const axiom = 'axiom';

    /** The explicit ClassExpression-discriminator key for restriction bags. */
    public const classExpressionKey = 'classExpression';

    private const OWL = 'http://www.w3.org/2002/07/owl#';
    private const RDFS = 'http://www.w3.org/2000/01/rdf-schema#';
    private const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';

    /** The unambiguous predicate map of the inference heuristic. */
    private const PREDICATE_AXIOMS = [
        self::RDFS . 'subClassOf' => SubClassOf::class,
        self::OWL . 'equivalentClass' => EquivalentClasses::class,
        self::OWL . 'disjointWith' => DisjointClasses::class,
        self::OWL . 'disjointUnionOf' => DisjointUnion::class,
        self::RDFS . 'subPropertyOf' => SubObjectPropertyOf::class,
        self::OWL . 'equivalentProperty' => EquivalentObjectProperties::class,
        self::OWL . 'propertyDisjointWith' => DisjointObjectProperties::class,
        self::OWL . 'inverseOf' => InverseObjectProperties::class,
        self::OWL . 'hasKey' => HasKey::class,
        self::OWL . 'sameAs' => SameIndividual::class,
        self::OWL . 'differentFrom' => DifferentIndividuals::class,
    ];

    /** The rdf:type-object map: the characteristic/aggregate class IRIs whose
     * appearance as an rdf:type object infers the axiom kind (the shared
     * Functional/…Property IRIs resolve to the object-property variant — see
     * the class docblock). */
    private const TYPE_AXIOMS = [
        self::OWL . 'AllDifferent' => DifferentIndividuals::class,
        self::OWL . 'NegativePropertyAssertion' => NegativeObjectPropertyAssertion::class,
        self::OWL . 'FunctionalProperty' => FunctionalObjectProperty::class,
        self::OWL . 'InverseFunctionalProperty' => InverseFunctionalObjectProperty::class,
        self::OWL . 'ReflexiveProperty' => ReflexiveObjectProperty::class,
        self::OWL . 'IrreflexiveProperty' => IrreflexiveObjectProperty::class,
        self::OWL . 'SymmetricProperty' => SymmetricObjectProperty::class,
        self::OWL . 'AsymmetricProperty' => AsymmetricObjectProperty::class,
        self::OWL . 'TransitiveProperty' => TransitiveObjectProperty::class,
    ];

    /** The ClassExpression kinds, keyed by discriminator name. */
    private const CLASS_EXPRESSIONS = [
        'ObjectIntersectionOf' => ObjectIntersectionOf::class,
        'ObjectUnionOf' => ObjectUnionOf::class,
        'ObjectComplementOf' => ObjectComplementOf::class,
        'ObjectOneOf' => ObjectOneOf::class,
        'ObjectSomeValuesFrom' => ObjectSomeValuesFrom::class,
        'ObjectAllValuesFrom' => ObjectAllValuesFrom::class,
        'ObjectHasValue' => ObjectHasValue::class,
        'ObjectHasSelf' => ObjectHasSelf::class,
        'ObjectMinCardinality' => ObjectMinCardinality::class,
        'ObjectMaxCardinality' => ObjectMaxCardinality::class,
        'ObjectExactCardinality' => ObjectExactCardinality::class,
        'DataSomeValuesFrom' => DataSomeValuesFrom::class,
        'DataAllValuesFrom' => DataAllValuesFrom::class,
        'DataHasValue' => DataHasValue::class,
        'DataMinCardinality' => DataMinCardinality::class,
        'DataMaxCardinality' => DataMaxCardinality::class,
        'DataExactCardinality' => DataExactCardinality::class,
    ];

    /** The Axiom kinds, keyed by discriminator name. */
    private const AXIOMS = [
        'Declaration' => Declaration::class,
        'SubClassOf' => SubClassOf::class,
        'EquivalentClasses' => EquivalentClasses::class,
        'DisjointClasses' => DisjointClasses::class,
        'DisjointUnion' => DisjointUnion::class,
        'SubObjectPropertyOf' => SubObjectPropertyOf::class,
        'EquivalentObjectProperties' => EquivalentObjectProperties::class,
        'DisjointObjectProperties' => DisjointObjectProperties::class,
        'InverseObjectProperties' => InverseObjectProperties::class,
        'ObjectPropertyDomain' => ObjectPropertyDomain::class,
        'ObjectPropertyRange' => ObjectPropertyRange::class,
        'FunctionalObjectProperty' => FunctionalObjectProperty::class,
        'InverseFunctionalObjectProperty' => InverseFunctionalObjectProperty::class,
        'ReflexiveObjectProperty' => ReflexiveObjectProperty::class,
        'IrreflexiveObjectProperty' => IrreflexiveObjectProperty::class,
        'SymmetricObjectProperty' => SymmetricObjectProperty::class,
        'AsymmetricObjectProperty' => AsymmetricObjectProperty::class,
        'TransitiveObjectProperty' => TransitiveObjectProperty::class,
        'SubDataPropertyOf' => SubDataPropertyOf::class,
        'EquivalentDataProperties' => EquivalentDataProperties::class,
        'DisjointDataProperties' => DisjointDataProperties::class,
        'DataPropertyDomain' => DataPropertyDomain::class,
        'DataPropertyRange' => DataPropertyRange::class,
        'FunctionalDataProperty' => FunctionalDataProperty::class,
        'DatatypeDefinition' => DatatypeDefinition::class,
        'HasKey' => HasKey::class,
        'SameIndividual' => SameIndividual::class,
        'DifferentIndividuals' => DifferentIndividuals::class,
        'ClassAssertion' => ClassAssertion::class,
        'ObjectPropertyAssertion' => ObjectPropertyAssertion::class,
        'NegativeObjectPropertyAssertion' => NegativeObjectPropertyAssertion::class,
        'DataPropertyAssertion' => DataPropertyAssertion::class,
        'NegativeDataPropertyAssertion' => NegativeDataPropertyAssertion::class,
        'AnnotationAssertion' => AnnotationAssertion::class,
        'SubAnnotationPropertyOf' => SubAnnotationPropertyOf::class,
        'AnnotationPropertyDomain' => AnnotationPropertyDomain::class,
        'AnnotationPropertyRange' => AnnotationPropertyRange::class,
    ];

    /**
     * Resolves the Axiom family: the explicit `'axiom' => 'SubClassOf'`-style
     * discriminator key when the caller has one, else shape inference over the
     * unambiguous predicates. A rdf:type owl:Restriction-shaped bag is a class
     * expression, not an axiom — {@see classExpression()} routes it.
     */
    public static function from(array|object $context): Axiom
    {
        $context = (array) $context;
        if (isset($context[self::axiom])) {
            $class = self::AXIOMS[$context[self::axiom]] ?? null;
            if ($class === null) {
                throw new \DomainException(
                    "Unknown axiom discriminator '{$context[self::axiom]}' (§9, §13.2)."
                );
            }

            return $class::from($context);
        }
        foreach (self::PREDICATE_AXIOMS as $predicate => $class) {
            if (isset($context[$predicate])) {
                return $class::from($context);
            }
        }
        foreach (self::termsOf($context[self::RDF . 'type']
            ?? $context['rdf:type'] // the predicate's prefixed shorthand (§2.11)
            ?? null) as $type) {
            if (is_string($type) && isset(self::TYPE_AXIOMS[$type])) {
                $class = self::TYPE_AXIOMS[$type];
                if ($class === NegativeObjectPropertyAssertion::class
                    && isset($context[self::OWL . 'targetValue'])) {
                    // The owl:targetValue/owl:targetIndividual distinction
                    // separates the data variant (§9.6.5 vs §9.6.7).
                    $class = NegativeDataPropertyAssertion::class;
                }

                return $class::from($context);
            }
        }

        throw new \DomainException(
            'The axiom kind cannot be inferred from the context; pass an explicit "'
            .self::axiom." => '<production>' discriminator or hydrate the axiom class directly (§9)."
        );
    }

    /**
     * Routes a rdf:type owl:Restriction-shaped bag (or any class-expression
     * bag) into the ClassExpression family — restriction bags are class
     * expressions, not axioms. An explicit `'classExpression' =>
     * 'ObjectSomeValuesFrom'` discriminator wins; else the restriction
     * predicates discriminate, with the value shape resolving the object/data
     * ambiguity (a literal term or datatype-map IRI filler indicates the data
     * side).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    public static function classExpression(array $context): ClassExpression
    {
        if (isset($context[self::classExpressionKey])) {
            $class = self::CLASS_EXPRESSIONS[$context[self::classExpressionKey]] ?? null;
            if ($class !== null) {
                return $class::from($context);
            }
        }
        return match (true) {
            isset($context[self::OWL . 'intersectionOf']) => self::isDataList($context[self::OWL . 'intersectionOf'])
                ? DataIntersectionOf::from($context) : ObjectIntersectionOf::from($context),
            isset($context[self::OWL . 'unionOf']) => self::isDataList($context[self::OWL . 'unionOf'])
                ? DataUnionOf::from($context) : ObjectUnionOf::from($context),
            isset($context[self::OWL . 'complementOf']) => ObjectComplementOf::from($context),
            isset($context[self::OWL . 'oneOf']) => self::isDataList($context[self::OWL . 'oneOf'])
                ? DataOneOf::from($context) : ObjectOneOf::from($context),
            isset($context[self::OWL . 'onDatatype']) => DatatypeRestriction::from($context),
            isset($context[self::OWL . 'onProperty']) => self::restriction($context),
            default => throw new \DomainException(
                'The class expression kind cannot be inferred from the context; pass an explicit "'
                .self::classExpressionKey." => '<production>' discriminator or hydrate the class directly (§8)."
            ),
        };
    }

    /** The owl:onProperty-shaped restriction: the filler's shape resolves the object/data side. */
    private static function restriction(array $context): ClassExpression
    {
        $filler = self::firstOf($context[self::OWL . 'someValuesFrom']
            ?? $context[self::OWL . 'allValuesFrom']
            ?? $context[self::OWL . 'hasValue']
            ?? []);
        if (isset($context[self::OWL . 'hasSelf'])) {
            return ObjectHasSelf::from($context);
        }
        $data = self::isDataFiller($filler);
        $min = self::OWL . 'minCardinality';
        $max = self::OWL . 'maxCardinality';
        $exact = self::OWL . 'exactCardinality';

        return match (true) {
            isset($context[self::OWL . 'someValuesFrom']) => $data
                ? DataSomeValuesFrom::from($context) : ObjectSomeValuesFrom::from($context),
            isset($context[self::OWL . 'allValuesFrom']) => $data
                ? DataAllValuesFrom::from($context) : ObjectAllValuesFrom::from($context),
            isset($context[self::OWL . 'hasValue']) => $data
                ? DataHasValue::from($context) : ObjectHasValue::from($context),
            isset($context[self::OWL . 'minQualifiedCardinality'], $context[$min]) => $data
                ? DataMinCardinality::from($context) : ObjectMinCardinality::from($context),
            isset($context[self::OWL . 'minQualifiedCardinality']) || isset($context[$min]) => $data
                ? DataMinCardinality::from($context) : ObjectMinCardinality::from($context),
            isset($context[self::OWL . 'maxQualifiedCardinality']) || isset($context[$max]) => $data
                ? DataMaxCardinality::from($context) : ObjectMaxCardinality::from($context),
            isset($context[self::OWL . 'qualifiedCardinality']) || isset($context[$exact]) => $data
                ? DataExactCardinality::from($context) : ObjectExactCardinality::from($context),
            default => throw new \DomainException(
                'The restriction kind cannot be inferred from the context (§8.2–§8.5).'
            ),
        };
    }

    /**
     * A data-range value as carried — a datatype is a plain IRI string
     * (Datatype := IRI, §5.2); complex data-range bags route to the DataRange
     * family (§2.11).
     *
     * @return string|DataRange
     */
    public static function dataRange(mixed $value): string|DataRange
    {
        $dataRange = Hydration::single($value);
        if (is_string($dataRange) && $dataRange !== '') {
            return $dataRange;
        }
        if ($dataRange instanceof DataRange) {
            return $dataRange;
        }
        if (is_array($dataRange)) {
            return match (true) {
                isset($dataRange[self::OWL . 'onDatatype']) => DatatypeRestriction::from($dataRange),
                isset($dataRange[self::OWL . 'oneOf']) => DataOneOf::from($dataRange),
                isset($dataRange[self::OWL . 'intersectionOf']) => DataIntersectionOf::from($dataRange),
                isset($dataRange[self::OWL . 'unionOf']) => DataUnionOf::from($dataRange),
                isset($dataRange[self::OWL . 'complementOf']) => DataComplementOf::from($dataRange),
                default => throw new \DomainException(
                    'The data range kind cannot be inferred from the context (§7).'
                ),
            };
        }

        throw new \DomainException(
            'A data range is a datatype IRI or a DataRange instance (§7: DataRange := Datatype | …).'
        );
    }

    private static function termsOf(mixed $value): array
    {
        return is_array($value) ? $value : [$value];
    }

    private static function firstOf(mixed $value): mixed
    {
        foreach (self::termsOf($value) as $term) {
            return $term;
        }

        return null;
    }

    private static function isDataList(mixed $value): bool
    {
        foreach (self::termsOf($value) as $term) {
            return is_array($term) ? Hydration::isLiteralTerm(Hydration::single($term) ?: $term)
                : (is_string($term) && DatatypeMap::tryFrom($term) !== null);
        }

        return false;
    }

    private static function isDataFiller(mixed $filler): bool
    {
        if (is_array($filler)) {
            return Hydration::isLiteralTerm($filler);
        }

        return is_string($filler) && DatatypeMap::tryFrom($filler) !== null;
    }
}
