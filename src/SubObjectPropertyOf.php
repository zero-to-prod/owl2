<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The SubObjectPropertyOf axiom (§9.2.1, Figures 14–15) in its two forms: the
 * basic SubObjectPropertyOf( OPE1 OPE2 ) ("an object property axiom
 * SubObjectPropertyOf( OPE1 OPE2 ) states that OPE1 is a subproperty of OPE2")
 * and the chain form SubObjectPropertyOf( ObjectPropertyChain( OPE1 … OPEn )
 * OPE ) — the "complex role inclusions" whose chain is an {ordered,nonunique}
 * association (§2.1): the order is the composition order.
 * 
 * The RDF rendering uses rdfs:subPropertyOf for the basic form and
 * owl:propertyChainAxiom with an rdf:List for the chain form (§9.2.1's RDF
 * block) — both shapes hydrate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Object_Subproperties
 */
final readonly class SubObjectPropertyOf implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|InverseObjectProperty|ObjectPropertyChain|null $subProperty = null,
        string|InverseObjectProperty|null $superProperty = null,
        ?array $annotations = null,
    ) {
        if ($subProperty === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::subProperty => $subProperty,
            self::superProperty => $superProperty,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->subProperty = $self->subProperty;
        $this->superProperty = $self->superProperty;
        $this->annotations = $self->annotations;
    }

    /** The context key for the sub-object property expression (or its chain); RDF predicates rdfs:subPropertyOf (basic form) and owl:propertyChainAxiom (chain form).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    public const subProperty = 'http://www.w3.org/2000/01/rdf-schema#subPropertyOf';

    /** The context key for the super-object property expression (the triple's object in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Subproperties
     */
    public const superProperty = 'superProperty';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /** The RDF predicate carrying the property chain (§9.2.1's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    public const propertyChainAxiom = 'http://www.w3.org/2002/07/owl#propertyChainAxiom';

    /**
     * The sub-object property expression (§9.2.1:
     * subObjectPropertyExpression := ObjectPropertyExpression |
     * propertyExpressionChain) — an IRI, an InverseObjectProperty, or an
     * ObjectPropertyChain.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    #[Describe([ 'from' => self::subProperty, 'required' => true, 'cast' => [self::class, 'castSubProperty'] ])]
    public string|InverseObjectProperty|ObjectPropertyChain $subProperty;

    /**
     * The super-object property expression (§9.2.1:
     * superObjectPropertyExpression := ObjectPropertyExpression).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Subproperties
     */
    #[Describe([ 'from' => self::superProperty, 'required' => true, 'cast' => [self::class, 'castSuperProperty'] ])]
    public string|InverseObjectProperty $superProperty;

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
     * The sub-object property expression as carried, or the
     * owl:propertyChainAxiom-keyed chain hydrated as an ObjectPropertyChain
     * (§9.2.1's two forms).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_SubObjectPropertyOfChain
     */
    public static function castSubProperty(mixed $value, array $context): string|InverseObjectProperty|ObjectPropertyChain
    {
        $chain = $context[self::propertyChainAxiom] ?? null;
        if ($chain !== null) {
            // the complex-role-inclusion form: SubObjectPropertyOf(ObjectPropertyChain(OPE1 … OPEn) OPE) (§9.2.1)
            return ObjectPropertyChain::from([ObjectPropertyChain::properties => $chain]);
        }
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        if ($property instanceof InverseObjectProperty || $property instanceof ObjectPropertyChain) {
            return $property;
        }
        if (is_array($property)) {
            return InverseObjectProperty::from($property); // the owl:inverseOf-keyed bag (§2.11)
        }
        
        throw new PropertyRequiredException(
            'Property $subProperty is required (§9.2.1: SubObjectPropertyOf( OPE1 OPE2 | ObjectPropertyChain( OPE1 … OPEn ) OPE )).');
    }


    /**
     * The super-object property expression as carried: strings and instances
     * pass through; an owl:inverseOf-keyed bag hydrates as the structural inverse (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Subproperties
     */
    public static function castSuperProperty(mixed $value, array $context): string|InverseObjectProperty
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        if ($property instanceof InverseObjectProperty) {
            return $property;
        }
        if (is_array($property)) {
            return InverseObjectProperty::from($property); // the owl:inverseOf-keyed bag (§2.11)
        }
        
        throw new PropertyRequiredException(
            'Property $superProperty is required (§9.2.1: superObjectPropertyExpression := ObjectPropertyExpression).');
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
