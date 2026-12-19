<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The ObjectComplementOf class expression (§8.1.3, Figure 7): "consists of a
 * class expression CE, exactly, and it contains all those individuals that are
 * not instances of CE" — the complement is a named-class exclusion in DL.
 * 
 * The spec's RDF block (§8.1.3): _:x rdf:type owl:Restriction . _:x
 * owl:complementOf a:Man . — the context key is that predicate.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Class_Expressions
 */
final readonly class ObjectComplementOf implements \Zerotoprod\Owl2\ClassExpression
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        string|ClassExpression|null $class = null,
    ) {
        if ($class === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::classExpression => $class,
        ]);
        $this->class = $self->class;
    }

    /** The context key for the complemented class expression; RDF predicate owl:complementOf (§8.1.3 RDF block).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Class_Expressions
     */
    public const classExpression = 'http://www.w3.org/2002/07/owl#complementOf';

    /**
     * The complemented class expression CE (§8.1.3) — a named class IRI or a
     * complex expression.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Class_Expressions
     */
    #[Describe([ 'from' => self::classExpression, 'required' => true, 'cast' => [self::class, 'castClass'] ])]
    public string|ClassExpression $class;

    /**
     * The complemented class expression as carried; restriction bags hydrate
     * recursively through the ClassExpression family (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Complement_of_Class_Expressions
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
            'Property $class is required (§8.1.3: ObjectComplementOf( CE )).');
    }

}
