<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The Declaration axiom (§5.8, Figure 3): a declaration "says that I exists …
 * and associates with I an entity type"; "In OWL 2, declarations are a type of
 * axiom … nonlogical in the sense that they do not affect the consequences"
 * (§5.8). Declaration := 'Declaration' '(' axiomAnnotations Entity ')' with
 * Entity's six forms (EntityType). The spec's RDF block (§5.8): a:Person
 * rdf:type owl:Class . — the bag shape keys on the declared entity and the
 * entity type.
 * 
 * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
 */
final readonly class Declaration implements \Zerotoprod\Owl2\Axiom
{
    use DataModel;

    /**
     * Convenience constructor: hydrates through the Describe pipeline via
     * self::from() and copies the resolved values onto this readonly instance.
     */
    public function __construct(
        EntityType|string|null $entityType = null,
        string|AnonymousIndividual|null $entity = null,
        ?array $annotations = null,
    ) {
        if ($entityType === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([
            self::entityType => $entityType,
            self::entity => $entity,
            ...($annotations !== null ? [self::annotations => $annotations] : []),
        ]);
        $this->entityType = $self->entityType;
        $this->entity = $self->entity;
        $this->annotations = $self->annotations;
    }

    /** The context key for the declared entity type (the Entity production's six forms).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    public const entityType = 'entityType';

    /** The context key for the declared entity (§5.8: the IRI being declared).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    public const entity = 'entity';

    /** The context key for the axiom annotations (§9: axiomAnnotations := { Annotation }).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Axioms
     */
    public const annotations = 'annotations';

    /**
     * The declared entity type (§5.8) — one of the six Entity forms; the
     * structural specification assigns no IRIs to entity types.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    #[Describe([ 'from' => self::entityType, 'required' => true, 'cast' => [self::class, 'castEntityType'] ])]
    public EntityType $entityType;

    /**
     * The declared entity (§5.8) — the IRI the declaration is about; the
     * Entity production's six forms are all bare IRIs except NamedIndividual, and
     * anonymous individuals cannot be declared (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    #[Describe([ 'from' => self::entity, 'required' => true, 'cast' => [self::class, 'castEntity'] ])]
    public string|AnonymousIndividual $entity;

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
     * The entity type as carried: the EntityType enum or its keyword value.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    public static function castEntityType(mixed $value, array $context): EntityType
    {
        $entityType = Hydration::single($value);
        if ($entityType instanceof EntityType) {
            return $entityType;
        }
        if (is_string($entityType) && EntityType::tryFrom($entityType) !== null) {
            return EntityType::from($entityType);
        }
        
        throw new PropertyRequiredException(
            'Property $entityType is required (§5.8: Entity := Class | Datatype | ObjectProperty | DataProperty | AnnotationProperty | NamedIndividual).');
    }


    /**
     * The declared entity as carried; '_:'-prefixed strings and blank-node
     * terms hydrate as AnonymousIndividual (§2.11).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    public static function castEntity(mixed $value, array $context): string|AnonymousIndividual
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
            'Property $entity is required (§5.8: a declaration says that I exists).');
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
