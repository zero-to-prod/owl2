<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The DataPropertyAssertion axiom (§9.6.6, Figure 21): "a data property
 * assertion DataPropertyAssertion( DPE a l ) states that a is connected by DPE
 * to l" — a plain triple in RDF, so the bag shape uses the plain production
 * field names.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Positive_Data_Property_Assertions
 */
final readonly class DataPropertyAssertion implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $property = null,
        string|AnonymousIndividual|null $sourceIndividual = null,
        ?Literal $value = null,
        ?array $annotations = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::sourceIndividual => $sourceIndividual,
            self::value => $value,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->property = $self->property;
        $this->sourceIndividual = $self->sourceIndividual;
        $this->value = $self->value;
        $this->annotations = $self->annotations;
    }

    /** The context key for DPE (the plain triple's predicate — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public const property = 'property';

    /** The context key for the source individual a (§9.6.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public const sourceIndividual = 'sourceIndividual';

    /** The context key for the target value l (§9.6.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public const value = 'value';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The data property expression DPE — a data property IRI (§6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string $property;

    /**
     * The source individual a (§9.6.6) — a NamedIndividual IRI or an
     * AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    #[Describe([ 'from' => self::sourceIndividual, 'required' => true, 'cast' => [self::class, 'castSourceIndividual'] ])]
    public string|AnonymousIndividual $sourceIndividual;

    /**
     * The value literal l (§9.6.6) — the structural Literal of §5.7.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    #[Describe([ 'from' => self::value, 'required' => true, 'cast' => [self::class, 'castValue'] ])]
    public Literal $value;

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
     * The data property IRI as carried (§6.2: DataPropertyExpression := DataProperty).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Property_Expressions
     */
    public static function castProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $property is required (§6.2: DataPropertyExpression := DataProperty).');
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
            'Property $sourceIndividual is required (§9.6.6: DataPropertyAssertion( DPE a l )).');
    }


    /**
     * The value literal as carried; RDF/PHP term shapes and bare strings
     * (the plain-literal abbreviation) hydrate through the expansion casts.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public static function castValue(mixed $value, array $context): Literal
    {
        $literal = Hydration::single($value);
        if ($literal instanceof Literal) {
            return $literal;
        }
        if (is_string($literal) || is_array($literal)) {
            // a bare string is the "abc" abbreviation of "abc@"^^rdf:PlainLiteral (§5.7)
            return Literal::from(is_array($literal) ? $literal : [Literal::lexicalForm => $literal]);
        }
        
        throw new PropertyRequiredException(
            'Property $value is required (§9.6.6: DataPropertyAssertion( DPE a l )).');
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
