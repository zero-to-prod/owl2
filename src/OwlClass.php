<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\Rdfs\ClassKind;
use Zerotoprod\Rdf\Vocabulary;

/**
 * Represents one OWL 2 class assertion set as a readonly value object.
 *
 * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Classes
 *
 * Also usable as an attribute on interfaces/classes whose identity is the
 * class's IRI (same \Attribute target as the runtime attribute class this
 * replaces).
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class OwlClass implements OwlClassInterface
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     *
     * Every parameter is optional because DataModel::from() instantiates with
     * `new static()` (no arguments) before hydrating — a required parameter
     * would throw ArgumentCountError on every `from()` call — and the
     * `$iri === null` guard keeps that instantiation path from re-entering
     * hydration (from() then populates the instance itself, in class scope,
     * which is how readonly properties get initialized).
     *
     * `$type` is the only rdf:type consumer; `$annotations` (predicate IRI =>
     * values) is spread into the context so the assign callable collects it
     * back; keys naming resolved predicates are consumed by their own
     * properties instead.
     *
     * @param ClassKind|string            $type        vocabulary class kind (Table 5.2)
     * @param array<string, list<string>> $annotations non-resolved predicate IRI => asserted values
     */
    public function __construct(
        ?string $iri = null,
        ClassKind|string|null $type = null,
        ?array $subClassOf = null,
        array $equivalentClass = [],
        array $disjointWith = [],
        array $complementOf = [],
        array $datatypeComplementOf = [],
        array $disjointUnionOf = [],
        array $unionOf = [],
        array $intersectionOf = [],
        array $oneOf = [],
        array $hasKey = [],
        bool $deprecated = false,
        array $label = [],
        array $comment = [],
        array $isDefinedBy = [],
        array $versionInfo = [],
        array $annotations = [],
    ) {
        if ($iri === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::iri => $iri,
            ...($type !== null ? [self::type => [$type instanceof ClassKind ? $type->value : $type]] : []),
            ...($subClassOf !== null ? [self::subClassOf => $subClassOf] : []),
            self::equivalentClass => $equivalentClass,
            self::disjointWith => $disjointWith,
            self::complementOf => $complementOf,
            self::datatypeComplementOf => $datatypeComplementOf,
            self::disjointUnionOf => $disjointUnionOf,
            self::unionOf => $unionOf,
            self::intersectionOf => $intersectionOf,
            self::oneOf => $oneOf,
            self::hasKey => $hasKey,
            self::deprecated => $deprecated,
            self::label => $label,
            self::comment => $comment,
            self::isDefinedBy => $isDefinedBy,
            self::versionInfo => $versionInfo,
            ...$annotations,
        ]);
        $this->iri = $self->iri;
        $this->type = $self->type;
        $this->subClassOf = $self->subClassOf;
        $this->equivalentClass = $self->equivalentClass;
        $this->disjointWith = $self->disjointWith;
        $this->complementOf = $self->complementOf;
        $this->datatypeComplementOf = $self->datatypeComplementOf;
        $this->disjointUnionOf = $self->disjointUnionOf;
        $this->unionOf = $self->unionOf;
        $this->intersectionOf = $self->intersectionOf;
        $this->oneOf = $self->oneOf;
        $this->hasKey = $self->hasKey;
        $this->deprecated = $self->deprecated;
        $this->label = $self->label;
        $this->comment = $self->comment;
        $this->isDefinedBy = $self->isDefinedBy;
        $this->versionInfo = $self->versionInfo;
        $this->annotations = $self->annotations;
    }

    /** The context key for the class's IRI (§3.2: vocabulary terms are IRIs). */
    public const iri = 'iri';

    /**
     * The class's IRI. `required` throws PropertyRequiredException when the
     * key is absent.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Vocabulary_Terms
     */
    #[Describe(['required' => true])]
    public string $iri;

    public const type = Vocabulary::type;

    /**
     * rdf:type determines the vocabulary-class kind (Table 5.2). The cast
     * picks the most specific class (Table 5.1: IDC ⊆ IC; Table 6.1:
     * owl:Restriction rdfs:subClassOf owl:Class) and falls back to Named =
     * rdfs:Class = IC when no more specific kind is asserted (Table 5.2:
     * rdfs:Class = IC).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    #[Describe([
        'from' => self::type,          // remap: rdf:type carries the kinds
        'pre' => [self::class, 'validateKind'],   // always called with all 4 arguments (§2.4)
        'cast' => [self::class, 'castKind'],
        'default' => [self::class, 'defaultKind'],
    ])]
    public ClassKind $type;

    public const subClassOf = Vocabulary::subClassOf;

    /**
     * rdfs:subClassOf (Table 5.8): (c1,c2) iff c1, c2 ∈ IC, ICEXT(c1) ⊆ ICEXT(c2).
     * Multiple axioms are several inclusion conditions — a list. Absent ⇒ null
     * (open world): every class is entailed rdfs:subClassOf owl:Thing (Table 5.2:
     * ICEXT(owl:Thing) = IR), so absence must not be misread as "no superclass" —
     * the entailed superclass belongs to an inference layer. The cast owns
     * absence, because DataModel runs `cast` even when the key is absent while
     * `nullable` only fires when there is no cast (and `default => null` is not
     * allowed). Named superclass IRIs only: anonymous superclasses (Table 5.6
     * restriction nodes) belong to the structural layer (§2.1, §4).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    #[Describe(['from' => self::subClassOf, 'cast' => [self::class, 'nullableIris']])]
    public ?array $subClassOf;

    public const equivalentClass = 'http://www.w3.org/2002/07/owl#equivalentClass';

    /**
     * owl:equivalentClass (Table 5.3: IC, IEXT ⊆ IC × IC; Table 5.9 iff:
     * ICEXT(c1) = ICEXT(c2)); axiomatic domain/range rdfs:Class (Table 6.2).
     * The condition is symmetric, so a graph may record the pair on either
     * term; this field holds the assertions on this term.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::equivalentClass, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $equivalentClass;

    public const disjointWith = 'http://www.w3.org/2002/07/owl#disjointWith';

    /**
     * owl:disjointWith (Table 5.3: IC, IEXT ⊆ IC × IC; Table 5.9 iff:
     * ICEXT(c1) ∩ ICEXT(c2) = ∅); axiomatic domain/range owl:Class (Table 6.2).
     * Symmetric like equivalence: the running example's disjointness
     * (Arbitrary Identifier vs Code Identifier) is asserted on the sibling
     * term; a lookup layer merges both directions.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::disjointWith, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $disjointWith;

    public const complementOf = 'http://www.w3.org/2002/07/owl#complementOf';

    /**
     * owl:complementOf (Table 5.3: IC, IEXT ⊆ IC × IC; Table 5.4 iff:
     * ICEXT(z) = IR \ ICEXT(c)); axiomatic domain/range owl:Class (Table 6.2).
     * Unique up to extension equality, kept graph-faithful as a list.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::complementOf, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $complementOf;

    public const datatypeComplementOf = 'http://www.w3.org/2002/07/owl#datatypeComplementOf';

    /**
     * owl:datatypeComplementOf (Table 5.4 if-then: ICEXT(z) = LV \ ICEXT(c) —
     * §5.4 informative notes: "the semantic condition on datatype complements
     * is an 'if-then' condition, since it only corresponds to a datarange
     * expression"); axiomatic domain/range rdfs:Datatype (Table 6.2) — the
     * datatype-side complement, relevant when the term is a
     * ClassKind::Datatype.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::datatypeComplementOf, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $datatypeComplementOf;

    public const disjointUnionOf = 'http://www.w3.org/2002/07/owl#disjointUnionOf';

    /**
     * owl:disjointUnionOf (Table 5.9 iff: ICEXT(c) = union of the listed class
     * extensions ∧ pairwise disjoint); axiomatic domain owl:Class, range
     * rdf:List (Table 6.2) ⇒ one list of class IRIs per axiom.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::disjointUnionOf, 'cast' => [self::class, 'lists'], 'default' => []])]
    public array $disjointUnionOf;

    public const unionOf = 'http://www.w3.org/2002/07/owl#unionOf';

    /**
     * owl:unionOf (Table 5.3: IC, IEXT ⊆ IC × ISEQ; Table 5.4 iff:
     * ICEXT(z) = ICEXT(c1) ∪ … ∪ ICEXT(cn)); axiomatic domain rdfs:Class,
     * range rdf:List (Table 6.2) ⇒ one list of class IRIs per axiom. The
     * if-then datatype variant (§5.4: list of IDC members ⇒ z ∈ IDC) is
     * covered by ClassKind::Datatype, not by this field's shape.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::unionOf, 'cast' => [self::class, 'lists'], 'default' => []])]
    public array $unionOf;

    public const intersectionOf = 'http://www.w3.org/2002/07/owl#intersectionOf';

    /**
     * owl:intersectionOf (Table 5.3: IC, IEXT ⊆ IC × ISEQ; Table 5.4 iff:
     * ICEXT(z) = ICEXT(c1) ∩ … ∩ ICEXT(cn)); axiomatic domain rdfs:Class,
     * range rdf:List (Table 6.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::intersectionOf, 'cast' => [self::class, 'lists'], 'default' => []])]
    public array $intersectionOf;

    public const oneOf = 'http://www.w3.org/2002/07/owl#oneOf';

    /**
     * owl:oneOf (Table 5.3: IC, IEXT ⊆ IC × ISEQ; Table 5.5 iff:
     * ICEXT(z) = {a1, …, an}); axiomatic domain rdfs:Class, range rdf:List
     * (Table 6.2) ⇒ one list of member IRIs per axiom. The §5.5 informative
     * note calls this construct "both a class expression and an axiom" (iff);
     * the companion if-then sends data-value enumerations to IDC, so member
     * data values surface here as lexical strings.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-enums
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::oneOf, 'cast' => [self::class, 'lists'], 'default' => []])]
    public array $oneOf;

    public const hasKey = 'http://www.w3.org/2002/07/owl#hasKey';

    /**
     * owl:hasKey (Table 5.3: IC, IEXT ⊆ IC × ISEQ; Table 5.14 iff: two members
     * of ICEXT(c) agreeing on each listed property are equal); axiomatic
     * domain owl:Class, range rdf:List (Table 6.2) ⇒ one list of property
     * IRIs per key.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-keys
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::hasKey, 'cast' => [self::class, 'lists'], 'default' => []])]
    public array $hasKey;

    public const deprecated = 'http://www.w3.org/2002/07/owl#deprecated';

    /**
     * owl:deprecated (Table 5.3: IOAP, IEXT ⊆ IR × IR; §5.3 informative note:
     * the range is unrestricted and the value has no intended meaning). Also
     * true when the term is typed owl:DeprecatedClass (Table 6.1:
     * rdfs:subClassOf rdfs:Class) — a PHP-model convention: the RDF-Based
     * Semantics defines no semantic condition linking ICEXT(owl:DeprecatedClass)
     * (Table 5.2: ⊆ IC) to an owl:deprecated assertion. The callable `default`
     * fires when the annotation triple is absent (data_model.md: `default`
     * skips `cast`) and consults the rdf:type list; `cast` fires when the
     * triple is asserted. No assertion of either kind ⇒ false.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-classes
     */
    #[Describe([
        'from' => self::deprecated,
        'cast' => [self::class, 'castDeprecated'],        // asserted value present
        'default' => [self::class, 'defaultDeprecated'],  // key absent ⇒ consult rdf:type
    ])]
    public bool $deprecated;

    public const label = Vocabulary::label;

    /**
     * rdfs:label / rdfs:comment are IR × LV (Table 5.3; axiomatic
     * owl:AnnotationProperty typings, Table 6.5) ⇒ strings, repeatable.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    #[Describe(['from' => self::label, 'cast' => [self::class, 'literals'], 'default' => []])]
    public array $label;

    public const comment = Vocabulary::comment;

    /** @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties */
    #[Describe(['from' => self::comment, 'cast' => [self::class, 'literals'], 'default' => []])]
    public array $comment;

    public const isDefinedBy = Vocabulary::isDefinedBy;

    /**
     * rdfs:isDefinedBy / owl:versionInfo are IR × IR (Table 5.3) ⇒ IRIs,
     * repeatable.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     */
    #[Describe(['from' => self::isDefinedBy, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $isDefinedBy;

    public const versionInfo = 'http://www.w3.org/2002/07/owl#versionInfo';

    /** @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties */
    #[Describe(['from' => self::versionInfo, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $versionInfo;

    /** Every context key this model resolves itself; everything else lands in $annotations. */
    private const known = [
        self::iri, self::type, self::subClassOf, self::equivalentClass, self::disjointWith,
        self::complementOf, self::datatypeComplementOf, self::disjointUnionOf, self::unionOf,
        self::intersectionOf, self::oneOf, self::hasKey,
        self::deprecated, self::label, self::comment, self::isDefinedBy, self::versionInfo,
    ];

    /**
     * Every non-resolved predicate (e.g. a definition or curation annotation
     * predicate). Annotations are "semantically weak" (§5.3 informative note)
     * ⇒ an open-ended metadata bag, not typed model properties.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
     */
    #[Describe(['assign' => [self::class, 'collectAnnotations']])]
    public array $annotations;

    /**
     * rdf:type → most specific vocabulary class. The Datatype kind covers both
     * exact-IDC rows of Table 5.2 (rdfs:Datatype and its legacy twin
     * owl:DataRange); Restriction ⊆ IC (Table 5.2, axiomatic parent owl:Class
     * in Table 6.1) precedes the most general kind Named = IC (Table 5.2;
     * rdfs:Class = IC likewise).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    public static function castKind(mixed $types): ClassKind
    {
        $types = (array) $types;
        if (in_array(ClassKind::Datatype->value, $types, true)
            || in_array('http://www.w3.org/2002/07/owl#DataRange', $types, true)) {
            return ClassKind::Datatype;   // both = IDC (Table 5.2)
        }
        if (in_array(ClassKind::Restriction->value, $types, true)) {
            return ClassKind::Restriction;
        }
        return ClassKind::Named;   // no more-specific kind asserted ⇒ rdfs:Class = IC (Table 5.2), the minimal committed claim
    }

    /**
     * Absent rdf:type ⇒ untyped term ⇒ rdfs:Class = IC (Table 5.2; Table 6.5:
     * rdfs:Class rdfs:subClassOf owl:Class), the minimal committed claim.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    public static function defaultKind(): ClassKind
    {
        return ClassKind::Named;
    }

    /**
     * OWL 2 DL conformance gate — NOT a semantic condition of the RDF-Based
     * Semantics (see representing-owl-classes-in-php.md §2.4). Enforces the DL
     * rule that the datatype part (IDC: rdfs:Datatype, owl:DataRange — Table
     * 5.2) and the vocabulary-class typings (owl:Class = IC, owl:Restriction ⊆
     * IC, rdfs:Class = IC) are not asserted on the same term.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-parts
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    public static function validateKind(
        mixed $types,
        array $context,
        ?\ReflectionAttribute $Attribute,
        \ReflectionProperty $Property
    ): void {
        $types = (array) $types;
        $datatype = [ClassKind::Datatype->value, 'http://www.w3.org/2002/07/owl#DataRange'];
        $class = [
            'http://www.w3.org/2002/07/owl#Class',
            Vocabulary::Class_,
            ClassKind::Restriction->value,
        ];
        if (array_intersect($types, $datatype) && array_intersect($types, $class)) {
            throw new \DomainException('OWL 2 DL conformance (beyond the RDF-Based Semantics): a term is typed both a datatype (IDC) and a vocabulary class (IC).');
        }
    }

    /**
     * owl:deprecated object value (Table 5.3: IR × IR); true also when the
     * term is typed owl:DeprecatedClass (Table 6.1) — a PHP-model convention
     * (see the $deprecated docblock). Reached only when the owl:deprecated key
     * is asserted, because `default` skips `cast` when the key is absent
     * (data_model.md). Uses the 4-parameter cast signature documented in
     * data_model.md (cast is invoked with 1 or 4 args).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-classes
     */
    public static function castDeprecated(
        mixed $value,
        array $context,
        ?\ReflectionAttribute $Attribute,
        \ReflectionProperty $Property
    ): bool {
        return in_array('http://www.w3.org/2002/07/owl#DeprecatedClass', (array) ($context[self::type] ?? []), true)
            || filter_var(is_array($value) ? ($value[0] ?? null) : $value, FILTER_VALIDATE_BOOL);
    }

    /**
     * `default` for $deprecated: runs when the owl:deprecated triple is absent
     * (data_model.md: `default` skips `cast`), so the owl:DeprecatedClass
     * typing route lives here, not in the cast. PHP-model convention — see the
     * $deprecated docblock. Uses the always-4-argument default signature.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-classes
     */
    public static function defaultDeprecated(
        mixed $value,
        array $context,
        ?\ReflectionAttribute $Attribute,
        \ReflectionProperty $Property
    ): bool {
        return in_array('http://www.w3.org/2002/07/owl#DeprecatedClass', (array) ($context[self::type] ?? []), true);
    }

    /**
     * @return string[] predicate-object IRIs
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     */
    public static function iris(mixed $values): array
    {
        return array_values(array_map('strval', (array) $values));
    }

    /**
     * Cast for the optional lists: an absent key reaches the cast as `null`
     * (DataModel runs `cast` even when the key is absent; `nullable` only
     * applies when there is no cast, and `default => null` is not allowed), so
     * absence → null (open world) and presence → list of IRIs.
     *
     * @return list<string>|null
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    public static function nullableIris(mixed $values): ?array
    {
        return $values === null ? null : self::iris($values);
    }

    /**
     * Literal values: LV is the part of data values (Tables 4.1/5.1, named by
     * rdfs:Literal), so IR × LV values surface as strings.
     *
     * @return string[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-parts
     */
    public static function literals(mixed $values): array
    {
        return self::iris($values);
    }

    /**
     * rdf:List of term IRIs per axiom (Tables 5.4/5.5/5.14: "s sequence of
     * c1, …, cn ∈ IR"; axiomatic range rdf:List, Table 6.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-booleans
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-enums
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-keys
     */
    public static function lists(mixed $values): array
    {
        return array_map(static fn ($list) => array_values(array_map('strval', (array) $list)), (array) $values);
    }

    /**
     * assign callable: $value is always null (data_model.md); the 4-parameter
     * form matches the documented assign signature.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Classes
     */
    public static function collectAnnotations(
        mixed $value,
        array $context,
        ?\ReflectionAttribute $Attribute,
        \ReflectionProperty $Property
    ): array {
        return array_filter($context, static fn ($key) => !in_array($key, self::known, true), ARRAY_FILTER_USE_KEY);
    }

    /**
     * The interface methods below expose each readonly property through a
     * method named exactly after the property (no `get` prefix), satisfying
     * {@see OwlClassInterface}.
     */

    public function iri(): string
    {
        return $this->iri;
    }

    public function type(): ClassKind
    {
        return $this->type;
    }

    public function subClassOf(): ?array
    {
        return $this->subClassOf;
    }

    public function equivalentClass(): array
    {
        return $this->equivalentClass;
    }

    public function disjointWith(): array
    {
        return $this->disjointWith;
    }

    public function complementOf(): array
    {
        return $this->complementOf;
    }

    public function datatypeComplementOf(): array
    {
        return $this->datatypeComplementOf;
    }

    public function disjointUnionOf(): array
    {
        return $this->disjointUnionOf;
    }

    public function unionOf(): array
    {
        return $this->unionOf;
    }

    public function intersectionOf(): array
    {
        return $this->intersectionOf;
    }

    public function oneOf(): array
    {
        return $this->oneOf;
    }

    public function hasKey(): array
    {
        return $this->hasKey;
    }

    public function deprecated(): bool
    {
        return $this->deprecated;
    }

    public function label(): array
    {
        return $this->label;
    }

    public function comment(): array
    {
        return $this->comment;
    }

    public function isDefinedBy(): array
    {
        return $this->isDefinedBy;
    }

    public function versionInfo(): array
    {
        return $this->versionInfo;
    }

    public function annotations(): array
    {
        return $this->annotations;
    }

    /** The attribute attached to a generated interface/class whose identity is the class's IRI.
     * @param class-string $class */
    public static function of(string $class): self
    {
        $a = (new \ReflectionClass($class))->getAttributes(self::class)[0]
            ?? throw new \LogicException("$class is not an owl:Class");
        return $a->newInstance();
    }
}
