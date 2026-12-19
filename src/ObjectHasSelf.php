<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ObjectHasSelf class expression (§8.2.4, Figure 8): "consists of an object
 * property expression OPE, and it contains all those individuals that are
 * connected by OPE to themselves." In OWL 2 DL, OPE MUST be simple — the
 * "Restriction on Simple Roles" of §11.2 — a closure property docblock-noted
 * here and validated only in the DL gate (§4 of this document).
 * 
 * The spec's RDF block (§8.2.4): _:x rdf:type owl:Restriction . _:x
 * owl:onProperty a:likes . _:x owl:hasSelf "true"^^xsd:boolean . — the context
 * key for OPE is owl:onProperty (the owl:hasSelf flag is the serialization's
 * marker, not a structural component).
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Self-Restriction
 */
final readonly class ObjectHasSelf implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|InverseObjectProperty|null $property = null,
    ) {
        if ($property === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::property => $property,
        ]);
        $this->property = $self->property;
    }

    /** The context key for OPE; RDF predicate owl:onProperty (§8.2.4 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    public const property = 'http://www.w3.org/2002/07/owl#onProperty';

    /**
     * The object property expression OPE (§8.2.4) — simple in OWL 2 DL
     * (§11.2); not enforced here.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Property_Expressions
     */
    #[Describe([ 'from' => self::property, 'required' => true, 'cast' => [self::class, 'castProperty'] ])]
    public string|InverseObjectProperty $property;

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

}
