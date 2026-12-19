<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\Rdf\Vocabulary as RdfsVocabulary;

/**
 * The OWL 2 reserved vocabulary this package consumes: the standard prefixes
 * (Table 2), the built-in entities implicitly declared in every ontology
 * (Table 5), the built-in annotation properties (§5.5), the versioning
 * ontology-annotation properties (§3.5), and the rdf: specials the OWL 2
 * datatype map claims (Table 3, §4.3, §4.8).
 *
 * rdfs: terms are NOT redefined here — the rdfs: namespace has a single home
 * in the family (zero-to-prod/rdfs Vocabulary), and these constants re-point
 * at it, exactly as zero-to-prod/owl's field constants do.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
 * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
 * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
 * @see https://www.w3.org/TR/owl2-syntax/#Ontology_Annotations
 */
readonly class Vocabulary
{
    /** The owl: namespace IRI — a standard prefix name (Table 2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
     */
    public const owl = 'http://www.w3.org/2002/07/owl#';

    // Built-in entities — Table 5 ("Declarations of Built-In Entities").

    /** The class of all individuals (§5.1) — built-in declaration
     * Declaration( Class( owl:Thing ) ) (Table 5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Classes
     * @see https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
     */
    public const Thing = self::owl . 'Thing';

    /** The empty class (§5.1) — Declaration( Class( owl:Nothing ) ) (Table 5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Classes
     */
    public const Nothing = self::owl . 'Nothing';

    /** The most general object property (§5.3) — Declaration( ObjectProperty(
     * owl:topObjectProperty ) ) (Table 5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Properties
     */
    public const topObjectProperty = self::owl . 'topObjectProperty';

    /** The object property with no pairs (§5.3) — Table 5.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Object_Properties
     */
    public const bottomObjectProperty = self::owl . 'bottomObjectProperty';

    /** The most general data property (§5.4) — Table 5.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Properties
     */
    public const topDataProperty = self::owl . 'topDataProperty';

    /** The data property with no pairs (§5.4) — Table 5.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Data_Properties
     */
    public const bottomDataProperty = self::owl . 'bottomDataProperty';

    // Built-in annotation properties — §5.5.

    /** rdfs:label — "can be used to provide an IRI with a human-readable label" (§5.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const label = RdfsVocabulary::label;

    /** rdfs:comment (§5.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const comment = RdfsVocabulary::comment;

    /** rdfs:seeAlso (§5.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const seeAlso = RdfsVocabulary::seeAlso;

    /** rdfs:isDefinedBy (§5.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const isDefinedBy = RdfsVocabulary::isDefinedBy;

    /** owl:deprecated — used "with the value equal to "true"^^xsd:boolean" (§5.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const deprecated = self::owl . 'deprecated';

    /** owl:versionInfo — "to provide an IRI with a string that describes the IRI's version" (§5.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Annotation_Properties
     */
    public const versionInfo = self::owl . 'versionInfo';

    // Versioning ontology annotations — §3.5.

    /** owl:priorVersion (§3.5, anchor #a_priorVersion).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_priorVersion
     */
    public const priorVersion = self::owl . 'priorVersion';

    /** owl:backwardCompatibleWith (§3.5, anchor #a_backwardCompatibleWith).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_backwardCompatibleWith
     */
    public const backwardCompatibleWith = self::owl . 'backwardCompatibleWith';

    /** owl:incompatibleWith (§3.5, anchor #a_incompatibleWith).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#a_incompatibleWith
     */
    public const incompatibleWith = self::owl . 'incompatibleWith';

    // rdf: specials claimed by the OWL 2 datatype map (Table 3, §4.3, §4.8).

    /** rdf:PlainLiteral — the datatype of strings with an optional language
     * tag (§4.3, §5.7); the abbreviation target of every plain literal.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public const PlainLiteral = RdfsVocabulary::rdf . 'PlainLiteral';

    /** rdf:XMLLiteral (§4.8) — "defined in Section 5.1 of the RDF specification".
     *
     * @see https://www.w3.org/TR/owl2-syntax/#XML_Literals
     */
    public const XMLLiteral = RdfsVocabulary::rdf . 'XMLLiteral';

    /** rdf:langRange — constraining facet of rdf:PlainLiteral (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    public const langRange = RdfsVocabulary::rdf . 'langRange';
}
