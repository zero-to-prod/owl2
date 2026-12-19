<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The six entity types of the Entity production (§5.8): "A declaration
 * associates with I an entity type — that is, it says whether I is used in O as
 * a class, datatype, object property, data property, annotation property, an
 * individual, or a combination thereof."
 *
 * Case values are the production's keywords ('Class', 'Datatype', …): the
 * structural specification assigns no IRIs to entity types. The rdf:type IRIs
 * an RDF serialization uses (owl:Class, owl:NamedIndividual — both shown in
 * §5.8's own RDF block; the rest per OWL 2 Mapping to RDF Graphs, a backing
 * document per spec-backed-package-candidates.md) are deliberately not encoded
 * here.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
 * @see https://www.w3.org/TR/owl2-syntax/#Typing_Constraints_of_OWL_2_DL
 */
enum EntityType: string
{
    /** Declaration( Class( … ) ) — Entity's first form (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    case Class_ = 'Class';
    /** Declaration( Datatype( … ) ) — Entity's second form (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    case Datatype = 'Datatype';
    /** Declaration( ObjectProperty( … ) ) — Entity's third form (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    case ObjectProperty = 'ObjectProperty';
    /** Declaration( DataProperty( … ) ) — Entity's fourth form (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    case DataProperty = 'DataProperty';
    /** Declaration( AnnotationProperty( … ) ) — Entity's fifth form (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    case AnnotationProperty = 'AnnotationProperty';
    /** Declaration( NamedIndividual( … ) ) — Entity's sixth form (§5.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    case NamedIndividual = 'NamedIndividual';
}
