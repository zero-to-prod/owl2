<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The constraining facets that are normative for at least one datatype of the
 * OWL 2 datatype map (§4.1–§4.8). A DatatypeRestriction pair (F, v) "MUST be
 * contained in the facet space of DT" in OWL 2 DL (§7.5); this enum is the
 * closed set of facet IRIs §4 makes normative.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
 * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
 * @see https://www.w3.org/TR/owl2-syntax/#Strings
 * @see https://www.w3.org/TR/owl2-syntax/#Binary_Data
 * @see https://www.w3.org/TR/owl2-syntax/#IRIs_2
 * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
 * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
 */
enum Facet: string
{
    /** xsd:minInclusive — numeric facets (§4.1, §4.2, §4.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
     * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
     */
    case minInclusive = 'http://www.w3.org/2001/XMLSchema#minInclusive';
    /** xsd:maxInclusive (§4.1, §4.2, §4.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
     * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
     */
    case maxInclusive = 'http://www.w3.org/2001/XMLSchema#maxInclusive';
    /** xsd:minExclusive (§4.1, §4.2, §4.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
     * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
     */
    case minExclusive = 'http://www.w3.org/2001/XMLSchema#minExclusive';
    /** xsd:maxExclusive (§4.1, §4.2, §4.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
     * @see https://www.w3.org/TR/owl2-syntax/#Floating-Point_Numbers
     * @see https://www.w3.org/TR/owl2-syntax/#Time_Instants
     */
    case maxExclusive = 'http://www.w3.org/2001/XMLSchema#maxExclusive';
    /** xsd:length — string/binary/anyURI facets (§4.3, §4.5, §4.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     * @see https://www.w3.org/TR/owl2-syntax/#Binary_Data
     * @see https://www.w3.org/TR/owl2-syntax/#IRIs_2
     */
    case length = 'http://www.w3.org/2001/XMLSchema#length';
    /** xsd:minLength (§4.3, §4.5, §4.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     * @see https://www.w3.org/TR/owl2-syntax/#Binary_Data
     * @see https://www.w3.org/TR/owl2-syntax/#IRIs_2
     */
    case minLength = 'http://www.w3.org/2001/XMLSchema#minLength';
    /** xsd:maxLength (§4.3, §4.5, §4.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     * @see https://www.w3.org/TR/owl2-syntax/#Binary_Data
     * @see https://www.w3.org/TR/owl2-syntax/#IRIs_2
     */
    case maxLength = 'http://www.w3.org/2001/XMLSchema#maxLength';
    /** xsd:pattern (§4.3, §4.6).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     * @see https://www.w3.org/TR/owl2-syntax/#IRIs_2
     */
    case pattern = 'http://www.w3.org/2001/XMLSchema#pattern';
    /** rdf:langRange — rdf:PlainLiteral only; "only basic language ranges [BCP 47] are supported" (§4.3).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Strings
     */
    case langRange = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#langRange';
}
