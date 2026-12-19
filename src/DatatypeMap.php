<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The OWL 2 datatype map: the datatypes that can be used in OWL 2 ontologies,
 * listed normatively in §4 with their "normative constraining facets" per
 * group. Each case's value is the datatype's IRI; each case is documented with
 * the section whose list backs it.
 *
 * The datatype *map* ("a set of datatypes supported by a reasoner") is "not a
 * syntactic construct … not represented in the structural specification" (§4) —
 * this enum represents the normative *list* of the OWL 2 datatype map, not a
 * particular reasoner's support set.
 *
 * xsd: IRI strings appear here because §4 normatively enumerates them as the
 * OWL 2 datatype map; the general xsd: vocabulary package (Tier 1 candidate
 * #1) owns the xsd: vocabulary itself.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Maps
 */
enum DatatypeMap: string
{
    // §4.1 — Real Numbers, Decimal Numbers, and Integers; facets
    // xsd:minInclusive, xsd:maxInclusive, xsd:minExclusive, xsd:maxExclusive.
    /** owl:real — normatively defined by this document (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Real = 'http://www.w3.org/2002/07/owl#real';
    /** owl:rational — normatively defined by this document (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Rational = 'http://www.w3.org/2002/07/owl#rational';
    /** xsd:decimal (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Decimal = 'http://www.w3.org/2001/XMLSchema#decimal';
    /** xsd:integer (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Integer = 'http://www.w3.org/2001/XMLSchema#integer';
    /** xsd:nonNegativeInteger (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case NonNegativeInteger = 'http://www.w3.org/2001/XMLSchema#nonNegativeInteger';
    /** xsd:nonPositiveInteger (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case NonPositiveInteger = 'http://www.w3.org/2001/XMLSchema#nonPositiveInteger';
    /** xsd:positiveInteger (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case PositiveInteger = 'http://www.w3.org/2001/XMLSchema#positiveInteger';
    /** xsd:negativeInteger (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case NegativeInteger = 'http://www.w3.org/2001/XMLSchema#negativeInteger';
    /** xsd:long (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Long = 'http://www.w3.org/2001/XMLSchema#long';
    /** xsd:int (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Int = 'http://www.w3.org/2001/XMLSchema#int';
    /** xsd:short (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Short = 'http://www.w3.org/2001/XMLSchema#short';
    /** xsd:byte (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case Byte = 'http://www.w3.org/2001/XMLSchema#byte';
    /** xsd:unsignedLong (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case UnsignedLong = 'http://www.w3.org/2001/XMLSchema#unsignedLong';
    /** xsd:unsignedInt (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case UnsignedInt = 'http://www.w3.org/2001/XMLSchema#unsignedInt';
    /** xsd:unsignedShort (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case UnsignedShort = 'http://www.w3.org/2001/XMLSchema#unsignedShort';
    /** xsd:unsignedByte (§4.1).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     */
    case UnsignedByte = 'http://www.w3.org/2001/XMLSchema#unsignedByte';

    // §4.2 — Floating-Point Numbers; same four numeric facets.
    /** xsd:double (§4.2) — value space disjoint from owl:real's.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
     */
    case Double = 'http://www.w3.org/2001/XMLSchema#double';
    /** xsd:float (§4.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
     */
    case Float_ = 'http://www.w3.org/2001/XMLSchema#float';

    // §4.3 — Strings; rdf:PlainLiteral: xsd:length, xsd:minLength,
    // xsd:maxLength, xsd:pattern, rdf:langRange; the XSD strings: the first four.
    /** rdf:PlainLiteral (§4.3) — "for the representation of strings in a particular language".
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case PlainLiteral = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#PlainLiteral';
    /** xsd:string (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case String_ = 'http://www.w3.org/2001/XMLSchema#string';
    /** xsd:normalizedString (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case NormalizedString = 'http://www.w3.org/2001/XMLSchema#normalizedString';
    /** xsd:token (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case Token = 'http://www.w3.org/2001/XMLSchema#token';
    /** xsd:language (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case Language = 'http://www.w3.org/2001/XMLSchema#language';
    /** xsd:Name (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case Name = 'http://www.w3.org/2001/XMLSchema#Name';
    /** xsd:NCName (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case NCName = 'http://www.w3.org/2001/XMLSchema#NCName';
    /** xsd:NMTOKEN (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case NMTOKEN = 'http://www.w3.org/2001/XMLSchema#NMTOKEN';

    // §4.4 — Boolean Values; no normative facet.
    /** xsd:boolean (§4.4).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Boolean_Values
     */
    case Boolean = 'http://www.w3.org/2001/XMLSchema#boolean';

    // §4.5 — Binary Data; facets xsd:minLength, xsd:maxLength, xsd:length.
    /** xsd:hexBinary (§4.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Binary_Data
     */
    case HexBinary = 'http://www.w3.org/2001/XMLSchema#hexBinary';
    /** xsd:base64Binary (§4.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Binary_Data
     */
    case Base64Binary = 'http://www.w3.org/2001/XMLSchema#base64Binary';

    // §4.6 — IRIs; facets xsd:minLength, xsd:maxLength, xsd:length, xsd:pattern.
    /** xsd:anyURI (§4.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#IRIs_2
     */
    case AnyURI = 'http://www.w3.org/2001/XMLSchema#anyURI';

    // §4.7 — Time Instants; the four numeric-order facets.
    /** xsd:dateTime (§4.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
     */
    case DateTime = 'http://www.w3.org/2001/XMLSchema#dateTime';
    /** xsd:dateTimeStamp (§4.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
     */
    case DateTimeStamp = 'http://www.w3.org/2001/XMLSchema#dateTimeStamp';

    // §4.8 — XML Literals; no normative facet.
    /** rdf:XMLLiteral (§4.8).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#XML_Literals
     */
    case XMLLiteral = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#XMLLiteral';
}
