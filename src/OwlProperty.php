<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\Rdfs\Characteristic;
use Zerotoprod\Rdfs\PropertyKind;
use Zerotoprod\Rdf\Vocabulary;

/**
 * Represents one OWL 2 property assertion set as a readonly value object.
 *
 * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
 *
 * Also usable as an attribute on enum cases whose value is the property's IRI
 * (same \Attribute target as the runtime attribute classes this replaces).
 */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT)]
final readonly class OwlProperty implements OwlPropertyInterface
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
     * `$type` and `$characteristics` share the rdf:type context key (both casts
     * read it), and `$annotations` (predicate IRI => values) is spread into the
     * context so the assign callable collects it back; keys naming resolved
     * predicates are consumed by their own properties instead.
     *
     * @param list<Characteristic>        $characteristics characteristic classes (Table 5.13)
     * @param array<string, list<string>> $annotations      non-resolved predicate IRI => asserted values
     */
    public function __construct(
        ?string $iri = null,
        PropertyKind|string|null $type = null,
        array $characteristics = [],
        ?array $domain = null,
        ?array $range = null,
        array $subPropertyOf = [],
        array $equivalentProperty = [],
        array $inverseOf = [],
        array $propertyDisjointWith = [],
        array $propertyChainAxiom = [],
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
            self::type => [
                ...($type !== null ? [$type instanceof PropertyKind ? $type->value : $type] : []),
                ...array_map(static fn (Characteristic $c) => $c->value, $characteristics),
            ],
            ...($domain !== null ? [self::domain => $domain] : []),
            ...($range !== null ? [self::range => $range] : []),
            self::subPropertyOf => $subPropertyOf,
            self::equivalentProperty => $equivalentProperty,
            self::inverseOf => $inverseOf,
            self::propertyDisjointWith => $propertyDisjointWith,
            self::propertyChainAxiom => $propertyChainAxiom,
            self::deprecated => $deprecated,
            self::label => $label,
            self::comment => $comment,
            self::isDefinedBy => $isDefinedBy,
            self::versionInfo => $versionInfo,
            ...$annotations,
        ]);
        $this->iri = $self->iri;
        $this->type = $self->type;
        $this->characteristics = $self->characteristics;
        $this->domain = $self->domain;
        $this->range = $self->range;
        $this->subPropertyOf = $self->subPropertyOf;
        $this->equivalentProperty = $self->equivalentProperty;
        $this->inverseOf = $self->inverseOf;
        $this->propertyDisjointWith = $self->propertyDisjointWith;
        $this->propertyChainAxiom = $self->propertyChainAxiom;
        $this->deprecated = $self->deprecated;
        $this->label = $self->label;
        $this->comment = $self->comment;
        $this->isDefinedBy = $self->isDefinedBy;
        $this->versionInfo = $self->versionInfo;
        $this->annotations = $self->annotations;
    }

    /** The context key for the property's IRI (§3.2: vocabulary terms are IRIs). */
    public const iri = 'iri';

    /**
     * The property's IRI. `required` throws PropertyRequiredException when the
     * key is absent.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Vocabulary_Terms
     */
    #[Describe(['required' => true])]
    public string $iri;

    public const type = Vocabulary::type;

    /**
     * rdf:type determines the property kind (Table 5.2). The cast picks the
     * most specific sub-part of IP (Table 5.1: IODP, IOAP, IOXP ⊆ IP;
     * rdfs:ContainerMembershipProperty ⊆ rdf:Property = IP, §5.1.5) and falls
     * back to Object = IP for an untyped term (Table 5.2: rdf:Property = IP).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    #[Describe([
        'from' => self::type,          // remap: rdf:type carries the kinds
        'cast' => [self::class, 'castKind'],
        'default' => [self::class, 'defaultKind'],
    ])]
    public PropertyKind $type;

    /**
     * Characteristic classes asserted via rdf:type (Table 5.13). The iff
     * semantics — "All the semantic conditions are 'iff' conditions…" (§5.13
     * informative notes) — make absence = not asserted = empty list.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-characteristics
     */
    #[Describe([
        'from' => self::type,
        'pre' => [self::class, 'validateCharacteristics'],   // always called with all 4 arguments
        'cast' => [self::class, 'castCharacteristics'],
        'default' => [],                          // absent rdf:type ⇒ no characteristics
    ])]
    public array $characteristics;

    public const domain = Vocabulary::domain;

    /**
     * rdfs:domain (Table 5.8): (p,c) iff p ∈ IP, c ∈ IC, ∀x,y: (x,y) ∈ IEXT(p) ⟹
     * x ∈ ICEXT(c). Multiple axioms intersect — an individual must be in every
     * asserted domain class. Absent ⇒ null (open world): the cast owns absence,
     * because DataModel runs `cast` even when the key is absent while `nullable`
     * only fires when there is no cast (and `default => null` is not allowed).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    #[Describe(['from' => self::domain, 'cast' => [self::class, 'nullableIris']])]
    public ?array $domain;

    public const range = Vocabulary::range;

    /**
     * rdfs:range (Table 5.8): the same iff condition on the object position; for
     * a DatatypeProperty these are xsd: datatype IRIs ⇒ PHP scalar types
     * (Table 5.1: IEXT(x) ⊆ IR × LV). Absence is handled inside the cast, as
     * for $domain.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    #[Describe(['from' => self::range, 'cast' => [self::class, 'nullableIris']])]
    public ?array $range;

    public const subPropertyOf = Vocabulary::subPropertyOf;

    /**
     * rdfs:subPropertyOf (Table 5.8): (p1,p2) iff p1, p2 ∈ IP, IEXT(p1) ⊆ IEXT(p2);
     * repeatable.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     */
    #[Describe(['from' => self::subPropertyOf, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $subPropertyOf;

    public const equivalentProperty = 'http://www.w3.org/2002/07/owl#equivalentProperty';

    /**
     * owl:equivalentProperty (Table 5.3: IP, IEXT ⊆ IP × IP; Table 5.9 iff:
     * IEXT(p1) = IEXT(p2)); axiomatic domain/range rdf:Property (Table 6.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::equivalentProperty, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $equivalentProperty;

    public const inverseOf = 'http://www.w3.org/2002/07/owl#inverseOf';

    /**
     * owl:inverseOf (Table 5.3: IP, IEXT ⊆ IP × IP; Table 5.12 iff: IEXT(p1) =
     * {(x,y) | (y,x) ∈ IEXT(p2)}); axiomatic domain/range owl:ObjectProperty
     * (Table 6.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-inverses
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::inverseOf, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $inverseOf;

    public const propertyDisjointWith = 'http://www.w3.org/2002/07/owl#propertyDisjointWith';

    /**
     * owl:propertyDisjointWith (Table 5.3: IP, IEXT ⊆ IP × IP; Table 5.9 iff:
     * IEXT(p1) ∩ IEXT(p2) = ∅); axiomatic domain/range rdf:Property (Table 6.2).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-eqdis
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::propertyDisjointWith, 'cast' => [self::class, 'iris'], 'default' => []])]
    public array $propertyDisjointWith;

    public const propertyChainAxiom = 'http://www.w3.org/2002/07/owl#propertyChainAxiom';

    /**
     * owl:propertyChainAxiom (Table 5.11 iff: chain composition over an rdf:List
     * of properties; axiomatic domain owl:ObjectProperty, range rdf:List,
     * Table 6.2) ⇒ one chain per axiom: list of IRI lists.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-chains
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-properties
     */
    #[Describe(['from' => self::propertyChainAxiom, 'cast' => [self::class, 'chains'], 'default' => []])]
    public array $propertyChainAxiom;

    public const deprecated = 'http://www.w3.org/2002/07/owl#deprecated';

    /**
     * owl:deprecated (Table 5.3: IOAP, IEXT ⊆ IR × IR; §5.3 informative note:
     * the range is unrestricted and the value has no intended meaning). Also
     * true when the term is typed owl:DeprecatedProperty (Table 6.1:
     * rdfs:subClassOf rdf:Property) — a PHP-model convention: the RDF-Based
     * Semantics defines no semantic condition linking ICEXT(owl:DeprecatedProperty)
     * (Table 5.2: ∈ IC ⊆ IP) to an owl:deprecated assertion. The callable
     * `default` fires when the annotation triple is absent (data_model.md:
     * `default` skips `cast`) and consults the rdf:type list; `cast` fires when
     * the triple is asserted. No assertion of either kind ⇒ false.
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
     * rdfs:label / rdfs:comment are IR × LV (Table 5.3) ⇒ strings, repeatable.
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
     * rdfs:isDefinedBy / owl:versionInfo are IR × IR (Table 5.3) ⇒ IRIs, repeatable.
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
        self::iri, self::type, self::domain, self::range, self::subPropertyOf, self::equivalentProperty,
        self::inverseOf, self::propertyDisjointWith, self::propertyChainAxiom,
        self::deprecated, self::label, self::comment, self::isDefinedBy, self::versionInfo,
    ];

    /**
     * Every non-resolved predicate (e.g. a definition or curation annotation
     * predicate). Annotations are "semantically weak" (§5.3 informative note) ⇒
     * an open-ended metadata bag, not typed model properties.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
     */
    #[Describe(['assign' => [self::class, 'collectAnnotations']])]
    public array $annotations;

    /**
     * rdf:type → most specific kind. Iteration order mirrors the shared enum's
     * most-specific-first order: rdfs:ContainerMembershipProperty (§5.1.5) and
     * the sub-parts IODP/IOAP/IOXP (Table 5.1) precede the most general OWL
     * kind Object = IP (Table 5.2), which precedes rdf:Property (§2.8; Table
     * 6.5: owl:ObjectProperty rdfs:subClassOf rdf:Property).
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     * @see https://www.w3.org/TR/rdf-schema/#ch_containermembershipproperty
     */
    public static function castKind(mixed $types): PropertyKind
    {
        foreach (PropertyKind::cases() as $kind) {
            if (in_array($kind->value, (array) $types, true)) {
                return $kind;
            }
        }
        return PropertyKind::Object;   // untyped property term ⇒ rdf:Property = IP (Table 5.2)
    }

    /**
     * Absent rdf:type ⇒ untyped property term ⇒ rdf:Property = IP (Table 5.2),
     * the minimal committed claim.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-classes
     */
    public static function defaultKind(): PropertyKind
    {
        return PropertyKind::Object;
    }

    /**
     * Filters the asserted characteristic classes out of the rdf:type list
     * (Table 5.13 iff conditions).
     *
     * @return Characteristic[]
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-characteristics
     */
    public static function castCharacteristics(mixed $types): array
    {
        $types = (array) $types;
        return array_values(array_filter(
            array_map(static fn (Characteristic $c) => in_array($c->value, $types, true) ? $c : null,
                Characteristic::cases())
        ));
    }

    /**
     * OWL 2 DL conformance gate — NOT a semantic condition of the RDF-Based
     * Semantics (see representing-owl-properties-in-php.md §2.4). Enforces the
     * DL rule that the six characteristics with the axiomatic parent
     * owl:ObjectProperty (Table 6.1) are not asserted on datatype properties.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-axiomatic-classes
     */
    public static function validateCharacteristics(
        mixed $types,
        array $context,
        ?\ReflectionAttribute $Attribute,
        \ReflectionProperty $Property
    ): void {
        $isDatatype = in_array(PropertyKind::Datatype->value, (array) $types, true);
        $objectOnly = array_map(
            static fn (Characteristic $c) => $c->value,
            array_filter(Characteristic::cases(), static fn (Characteristic $c) => $c->objectOnly())
        );
        if ($isDatatype && array_intersect((array) $types, $objectOnly)) {
            throw new \DomainException('OWL 2 DL conformance (beyond the RDF-Based Semantics): object-only characteristic asserted on a datatype property.');
        }
    }

    /**
     * owl:deprecated object value (Table 5.3: IR × IR); true also when the term
     * is typed owl:DeprecatedProperty (Table 6.1) — a PHP-model convention (see
     * the $deprecated docblock; no OWL 2 Full semantic condition ties the class
     * to the annotation). Reached only when the owl:deprecated key is asserted,
     * because `default` skips `cast` when the key is absent (data_model.md).
     * Uses the 4-parameter cast signature documented in data_model.md (cast is
     * invoked with 1 or 4 args).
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
        return in_array('http://www.w3.org/2002/07/owl#DeprecatedProperty', (array) ($context[self::type] ?? []), true)
            || filter_var(is_array($value) ? ($value[0] ?? null) : $value, FILTER_VALIDATE_BOOL);
    }

    /**
     * `default` for $deprecated: runs when the owl:deprecated triple is absent
     * (data_model.md: `default` skips `cast`), so the owl:DeprecatedProperty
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
        return in_array('http://www.w3.org/2002/07/owl#DeprecatedProperty', (array) ($context[self::type] ?? []), true);
    }

    /**
     * @return string[] predicate-object IRIs
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-rdfs
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-properties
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
     * rdf:List of property IRIs per axiom (Table 5.11: "s sequence of
     * p1, …, pn ∈ IR").
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#table-semcond-chains
     */
    public static function chains(mixed $values): array
    {
        return array_map(static fn ($chain) => array_values(array_map('strval', (array) $chain)), (array) $values);
    }

    /**
     * assign callable: $value is always null (data_model.md); the 4-parameter
     * form matches the documented assign signature.
     *
     * @see https://www.w3.org/TR/owl2-rdf-based-semantics/#Semantic_Conditions_for_the_Vocabulary_Properties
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
     * {@see OwlPropertyInterface}.
     */

    public function iri(): string
    {
        return $this->iri;
    }

    public function type(): PropertyKind
    {
        return $this->type;
    }

    public function characteristics(): array
    {
        return $this->characteristics;
    }

    public function domain(): ?array
    {
        return $this->domain;
    }

    public function range(): ?array
    {
        return $this->range;
    }

    public function subPropertyOf(): array
    {
        return $this->subPropertyOf;
    }

    public function equivalentProperty(): array
    {
        return $this->equivalentProperty;
    }

    public function inverseOf(): array
    {
        return $this->inverseOf;
    }

    public function propertyDisjointWith(): array
    {
        return $this->propertyDisjointWith;
    }

    public function propertyChainAxiom(): array
    {
        return $this->propertyChainAxiom;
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

    /** The attribute attached to a generated enum case whose value is the property's IRI.
     * @param \BackedEnum $p any backed enum case carrying this attribute; generated property enums implement {@see \Zerotoprod\Rdfs\RdfsProperty} */
    public static function of(\BackedEnum $p): self
    {
        $a = (new \ReflectionEnumBackedCase($p::class, $p->name))->getAttributes(self::class)[0]
            ?? throw new \LogicException($p::class . "::$p->name has no #[OwlProperty]");
        return $a->newInstance();
    }
}
