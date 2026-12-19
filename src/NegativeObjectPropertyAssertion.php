<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The NegativeObjectPropertyAssertion axiom (§9.6.5, Figure 21): "a negative
 * object property assertion NegativeObjectPropertyAssertion( OPE a1 a2 ) states
 * that a1 is not connected by OPE to a2".
 * 
 * The spec's RDF block (§9.6.5): _:x rdf:type owl:NegativePropertyAssertion .
 * _:x owl:sourceIndividual a:Peter . _:x owl:assertionProperty a:hasDaughter .
 * _:x owl:targetIndividual a:Meg . — the context keys are those predicates.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Negative_Object_Property_Assertions
 */
final readonly class NegativeObjectPropertyAssertion implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|InverseObjectProperty|null $property = null,
        string|AnonymousIndividual|null $sourceIndividual = null,
        string|AnonymousIndividual|null $targetIndividual = null,
        ?array $annotations = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::sourceIndividual => $sourceIndividual,
            self::targetIndividual => $targetIndividual,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->property = $self->property;
        $this->sourceIndividual = $self->sourceIndividual;
        $this->targetIndividual = $self->targetIndividual;
        $this->annotations = $self->annotations;
    }

    /** The context key for OPE; RDF predicate owl:assertionProperty (§9.6.5 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    public const property = 'http://www.w3.org/2002/07/owl#assertionProperty';

    /** The context key for the source individual a1; RDF predicate owl:sourceIndividual (§9.6.5 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public const sourceIndividual = 'http://www.w3.org/2002/07/owl#sourceIndividual';

    /** The context key for the target individual a2; RDF predicate owl:targetIndividual (§9.6.5 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public const targetIndividual = 'http://www.w3.org/2002/07/owl#targetIndividual';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The object property expression OPE — ObjectProperty |
     * InverseObjectProperty (§6.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string|InverseObjectProperty $property;

    /**
     * The source individual a1 (§9.6.5) — a NamedIndividual IRI or an
     * AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    #[Describe([ 'from' => self::sourceIndividual, 'required' => true, 'cast' => [self::class, 'castSourceIndividual'] ])]
    public string|AnonymousIndividual $sourceIndividual;

    /**
     * The target individual a2 (§9.6.5) — a NamedIndividual IRI or an
     * AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    #[Describe([ 'from' => self::targetIndividual, 'required' => true, 'cast' => [self::class, 'castTargetIndividual'] ])]
    public string|AnonymousIndividual $targetIndividual;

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
     * The object property expression as carried: strings and instances pass
     * through; an owl:inverseOf-keyed bag hydrates as the structural inverse (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    public static function castProperty(mixed $value, array $context): string|InverseObjectProperty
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
            'Property $property is required (§6.1: ObjectPropertyExpression := ObjectProperty | InverseObjectProperty).');
    }


    /**
     * The source individual as carried; '_:'-prefixed strings and
     * blank-node terms hydrate as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public static function castSourceIndividual(mixed $value, array $context): string|AnonymousIndividual
    {
        $individual = Hydration::single($value);
        if (is_string($individual) && $individual !== '') {
            return str_starts_with($individual, '_:')
                ? AnonymousIndividual::from([AnonymousIndividual::nodeID => $individual])
                : $individual; // the '_:' prefix marks the BLANK_NODE_LABEL shape (§2.11)
        }
        if ($individual instanceof AnonymousIndividual) {
            return $individual;
        }
        if (is_array($individual)
            && (Hydration::isBlankNodeTerm($individual) || isset($individual[AnonymousIndividual::nodeID]))) {
            return AnonymousIndividual::from($individual);
        }
        
        throw new PropertyRequiredException(
            'Property $sourceIndividual is required (§9.6.5: NegativeObjectPropertyAssertion( OPE a1 a2 )).');
    }


    /**
     * The target individual as carried; '_:'-prefixed strings and
     * blank-node terms hydrate as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public static function castTargetIndividual(mixed $value, array $context): string|AnonymousIndividual
    {
        $individual = Hydration::single($value);
        if (is_string($individual) && $individual !== '') {
            return str_starts_with($individual, '_:')
                ? AnonymousIndividual::from([AnonymousIndividual::nodeID => $individual])
                : $individual; // the '_:' prefix marks the BLANK_NODE_LABEL shape (§2.11)
        }
        if ($individual instanceof AnonymousIndividual) {
            return $individual;
        }
        if (is_array($individual)
            && (Hydration::isBlankNodeTerm($individual) || isset($individual[AnonymousIndividual::nodeID]))) {
            return AnonymousIndividual::from($individual);
        }
        
        throw new PropertyRequiredException(
            'Property $targetIndividual is required (§9.6.5: NegativeObjectPropertyAssertion( OPE a1 a2 )).');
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
