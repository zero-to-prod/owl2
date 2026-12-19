<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ClassAssertion axiom (§9.6.3, Figure 19): "a class assertion
 * ClassAssertion( CE a ) states that a is an instance of CE".
 * 
 * The spec's RDF block (§9.6.3): a:Peter rdf:type a:Student . — the class
 * position is the rdf:type object, and the individual is the triple's subject,
 * so the bag shape keys the class on rdf:type and carries the individual
 * separately.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Class_Assertions
 */
final readonly class ClassAssertion implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|ClassExpression|null $class = null,
        string|AnonymousIndividual|null $individual = null,
        ?array $annotations = null,
    ) {
        if ($class === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::classExpression => $class,
            self::individual => $individual,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->class = $self->class;
        $this->individual = $self->individual;
        $this->annotations = $self->annotations;
    }

    /** The context key for CE; the RDF rendering's rdf:type predicate (§9.6.3's RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    public const classExpression = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type';

    /** The context key for the asserted individual (the triple's subject in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public const individual = 'individual';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The asserted class expression CE (§9.6.3) — a named class IRI or a
     * complex expression.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    #[Describe([ 'from' => self::classExpression, 'required' => true, 'cast' => [self::class, 'castClass'] ])]
    public string|ClassExpression $class;

    /**
     * The asserted individual a (§9.6.3) — a NamedIndividual IRI or an
     * AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    #[Describe([ 'from' => self::individual, 'required' => true, 'cast' => [self::class, 'castIndividual'] ])]
    public string|AnonymousIndividual $individual;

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
     * The asserted class expression as carried; restriction bags hydrate
     * recursively through the ClassExpression family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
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
            'Property $class is required (§9.6.3: ClassAssertion( CE a )).');
    }


    /**
     * The asserted individual as carried; '_:'-prefixed strings and
     * blank-node terms hydrate as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Individuals
     */
    public static function castIndividual(mixed $value, array $context): string|AnonymousIndividual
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
            'Property $individual is required (§9.6.3: ClassAssertion( CE a )).');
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
