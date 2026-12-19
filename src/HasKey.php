<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The HasKey axiom (§9.5, Figure 18): "a key axiom HasKey( CE ( OPE1 … OPEm ) (
 * DPE1 … DPEn ) ) states that each (named) instance of the class expression CE
 * is uniquely identified by the object property expressions OPEi and/or the
 * data property expressions DPEj". "In each such axiom in an OWL ontology, m or
 * n (or both) MUST be larger than zero" (§9.5) — enforced by the cast. A key
 * axiom of the form HasKey( owl:Thing ( OPE ) () ) is similar to
 * InverseFunctionalObjectProperty( OPE ) (§9.5).
 * 
 * The RDF rendering uses owl:hasKey with an rdf:List of the property
 * expressions.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Keys
 */
final readonly class HasKey implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|ClassExpression|null $class = null,
        ?array $objectProperties = null,
        ?array $dataProperties = null,
        ?array $annotations = null,
    ) {
        if ($class === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::classExpression => $class,
            ...($objectProperties !== null ? [self::objectProperties => $objectProperties] : []),
            ...($dataProperties !== null ? [self::dataProperties => $dataProperties] : []),
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->class = $self->class;
        $this->objectProperties = $self->objectProperties;
        $this->dataProperties = $self->dataProperties;
        $this->annotations = $self->annotations;
    }

    /** The context key for CE (the triple's subject in the RDF rendering — a plain production field name).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    public const classExpression = 'class';

    /** The context key for the object property expressions OPEi (§9.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    public const objectProperties = 'objectProperties';

    /** The context key for the data property expressions DPEj (§9.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    public const dataProperties = 'dataProperties';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The class expression CE (§9.5) whose instances the key identifies — a
     * named class IRI or a complex expression.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
     */
    #[Describe([ 'from' => self::classExpression, 'required' => true, 'cast' => [self::class, 'castClass'] ])]
    public string|ClassExpression $class;

    /**
     * The object property expressions OPEi (§9.5) — a set per §2.1; possibly
     * empty when the data side is not ("m or n (or both) MUST be larger than
     * zero", §9.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    #[Describe([ 'from' => self::objectProperties, 'cast' => [self::class, 'castObjectProperties'] ])]
    public array $objectProperties;

    /**
     * The data property expressions DPEj (§9.5) — a set per §2.1; "m or n (or
     * both) MUST be larger than zero" (§9.5) is enforced against both lists
     * together.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    #[Describe([ 'from' => self::dataProperties, 'cast' => [self::class, 'castDataProperties'] ])]
    public array $dataProperties;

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
     * The class expression as carried; restriction bags hydrate recursively
     * through the ClassExpression family (§2.11).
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
            'Property $class is required (§9.5: HasKey( CE ( OPEi ) ( DPEj ) )).');
    }


    /**
     * The object property expressions as carried — a set (§2.1), deduplicated
     * by structural equivalence.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    public static function castObjectProperties(mixed $value, array $context): array
    {
        $objectProperties = [];
        foreach (Hydration::terms($value) as $element) {
            $objectProperties[] = self::castObjectPropertiesElement($element);
        }

        return Hydration::unique($objectProperties); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $objectProperties association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    private static function castObjectPropertiesElement(mixed $element): string|InverseObjectProperty
    {
        $element = Hydration::single($element);
        if (is_string($element) && $element !== '') {
            return $element;
        }
        if ($element instanceof InverseObjectProperty) {
            return $element;
        }
        if (is_array($element)) {
            return InverseObjectProperty::from($element); // the owl:inverseOf-keyed bag (§2.11)
        }
        
        throw new \DomainException('An object property expression is an IRI or an InverseObjectProperty (§6.1).');
    }


    /**
     * The data property expressions as carried — a set (§2.1), deduplicated by
     * structural equivalence; the m-or-n>0 MUST (§9.5) is checked against both
     * lists together.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    public static function castDataProperties(mixed $value, array $context): array
    {
        $dataProperties = [];
        foreach (Hydration::terms($value) as $element) {
            $dataProperties[] = self::castDataPropertiesElement($element);
        }
        $combined = is_array($context[self::objectProperties] ?? null) ? $context[self::objectProperties] : [];
        if ($dataProperties === [] && $combined === []) {
            throw new \DomainException('In each such axiom in an OWL ontology, m or n (or both) MUST be larger than zero (§9.5).');
        }

        return Hydration::unique($dataProperties); // a set (§2.1): unordered, repetitions disallowed
    }

    /**
     * One element of the $dataProperties association.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Keys
     */
    private static function castDataPropertiesElement(mixed $element): string
    {
        $element = Hydration::single($element);
        if (is_string($element) && $element !== '') {
            return $element;
        }
        
        throw new \DomainException('A data property expression is a data property IRI (§6.2).');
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
