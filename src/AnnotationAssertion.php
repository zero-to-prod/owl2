<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The AnnotationAssertion axiom (§10.2.1, Figure 23): "an annotation assertion
 * AnnotationAssertion( AP as av ) states that the annotation subject as is
 * annotated with the annotation property AP and the annotation value av".
 * AnnotationSubject := IRI | AnonymousIndividual and AnnotationValue :=
 * AnonymousIndividual | IRI | Literal (§10.1); "These statements are treated as
 * axioms only in order to simplify the structural specification of OWL 2"
 * (§10.2).
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
 */
final readonly class AnnotationAssertion implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        ?string $property = null,
        string|AnonymousIndividual|null $subject = null,
        string|AnonymousIndividual|Literal|null $value = null,
        ?array $annotations = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
            self::subject => $subject,
            self::value => $value,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->property = $self->property;
        $this->subject = $self->subject;
        $this->value = $self->value;
        $this->annotations = $self->annotations;
    }

    /** The context key for the annotation property AP (§10.2.1: AnnotationProperty := IRI).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const property = 'property';

    /** The context key for the annotation subject (§10.2.1: AnnotationSubject := IRI | AnonymousIndividual).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
     */
    public const subject = 'subject';

    /** The context key for the annotation value (§10.2.1: AnnotationValue := AnonymousIndividual | IRI | Literal).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
     */
    public const value = 'value';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The annotation property AP (§10.2.1) — an IRI; the DL-only
     * reserved-vocabulary restriction of §5.5 is docblock-noted, not enforced.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string $property;

    /**
     * The annotation subject (§10.2.1) — an IRI or an AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
     */
    #[Describe([ 'from' => self::subject, 'required' => true, 'cast' => [self::class, 'castSubject'] ])]
    public string|AnonymousIndividual $subject;

    /**
     * The annotation value (§10.2.1) — an IRI, a Literal, or an
     * AnonymousIndividual.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
     */
    #[Describe([ 'from' => self::value, 'required' => true, 'cast' => [self::class, 'castValue'] ])]
    public string|AnonymousIndividual|Literal $value;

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
     * The annotation property IRI as carried.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public static function castProperty(mixed $value, array $context): string
    {
        $property = Hydration::single($value);
        if (is_string($property) && $property !== '') {
            return $property;
        }
        
        throw new PropertyRequiredException(
            'Property $property is required (§10.2.1: AnnotationAssertion( AP as av )).');
    }


    /**
     * The annotation subject as carried; '_:'-prefixed strings and
     * blank-node terms hydrate as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
     */
    public static function castSubject(mixed $value, array $context): string|AnonymousIndividual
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
            'Property $subject is required (§10.2.1: AnnotationSubject := IRI | AnonymousIndividual).');
    }


    /**
     * The annotation value as carried: strings are IRIs; term shapes route
     * to the term's literal or anonymous individual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Assertion
     */
    public static function castValue(mixed $value, array $context): string|AnonymousIndividual|Literal
    {
        $value = Hydration::single($value);
        if (is_string($value) && $value !== '') {
            return $value; // an IRI
        }
        if ($value instanceof AnonymousIndividual || $value instanceof Literal) {
            return $value;
        }
        if (is_array($value)) {
            if (Hydration::isLiteralTerm($value)) {
                return Literal::from($value);
            }
            if (Hydration::isBlankNodeTerm($value) || isset($value[AnonymousIndividual::nodeID])) {
                return AnonymousIndividual::from($value);
            }
        }
        
        throw new PropertyRequiredException(
            'Property $value is required (§10.2.1: AnnotationValue := AnonymousIndividual | IRI | Literal).');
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
