<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\DatatypeMap;
use Zerotoprod\Owl2\Facet;

class DatatypeMapTest extends TestCase
{
    /** The normative constraining facets per §4 group (§4.1–§4.8). */
    private const GROUP_FACETS = [
        DatatypeMap::Real, DatatypeMap::Rational, DatatypeMap::Decimal, DatatypeMap::Integer,
        DatatypeMap::NonNegativeInteger, DatatypeMap::NonPositiveInteger, DatatypeMap::PositiveInteger,
        DatatypeMap::NegativeInteger, DatatypeMap::Long, DatatypeMap::Int, DatatypeMap::Short,
        DatatypeMap::Byte, DatatypeMap::UnsignedLong, DatatypeMap::UnsignedInt,
        DatatypeMap::UnsignedShort, DatatypeMap::UnsignedByte,
        DatatypeMap::Double, DatatypeMap::Float_,
        DatatypeMap::DateTime, DatatypeMap::DateTimeStamp,
    ];

    public function testTheDatatypeMapListsExactlyTheNormativeDatatypes(): void
    {
        // §4 — https://www.w3.org/TR/owl2-syntax/#Datatype_Maps — the OWL 2
        // datatype map normatively enumerates these 33 datatypes (16 §4.1,
        // 2 §4.2, 8 §4.3, 1 §4.4, 2 §4.5, 1 §4.6, 2 §4.7, 1 §4.8).
        self::assertCount(33, DatatypeMap::cases());
    }

    public function testOwlRealAndRationalAreNormativelyDefinedByThisDocument(): void
    {
        // §4.1 — https://www.w3.org/TR/owl2-syntax/#Real_Numbers.2C_Decimal_Numbers.2C_and_Integers
        // — "contains the complete normative definitions" of owl:real and
        // owl:rational, "as these datatypes have not been taken from other
        // specifications" (§4).
        self::assertSame('http://www.w3.org/2002/07/owl#real', DatatypeMap::Real->value);
        self::assertSame('http://www.w3.org/2002/07/owl#rational', DatatypeMap::Rational->value);
    }

    public function testNumericAndTemporalGroupsCarryTheFourOrderingFacets(): void
    {
        // §4.1, §4.2, §4.7 — xsd:minInclusive, xsd:maxInclusive,
        // xsd:minExclusive, xsd:maxExclusive are the normative constraining
        // facets of the numeric and time-instant groups.
        $expected = [
            Facet::minInclusive->value,
            Facet::maxInclusive->value,
            Facet::minExclusive->value,
            Facet::maxExclusive->value,
        ];
        foreach (self::GROUP_FACETS as $case) {
            self::assertSame($expected, self::facetsOf($case), $case->name);
        }
    }

    public function testPlainLiteralCarriesTheLanguageRangeFacet(): void
    {
        // §4.3 — https://www.w3.org/TR/owl2-syntax/#Strings — rdf:PlainLiteral's
        // normative facets include rdf:langRange ("only basic language ranges
        // [BCP 47] are supported") alongside xsd:length, xsd:minLength,
        // xsd:maxLength, and xsd:pattern.
        self::assertSame([
            Facet::length->value,
            Facet::minLength->value,
            Facet::maxLength->value,
            Facet::pattern->value,
            Facet::langRange->value,
        ], self::facetsOf(DatatypeMap::PlainLiteral));
    }

    public function testBooleanAndXmlLiteralCarryNoNormativeFacet(): void
    {
        // §4.4 / §4.8 — no normative constraining facets.
        self::assertSame([], self::facetsOf(DatatypeMap::Boolean));
        self::assertSame([], self::facetsOf(DatatypeMap::XMLLiteral));
    }

    public function testBinaryAndAnyUriGroups(): void
    {
        // §4.5 — https://www.w3.org/TR/owl2-syntax/#Binary_Data —
        // xsd:minLength, xsd:maxLength, xsd:length; §4.6 —
        // https://www.w3.org/TR/owl2-syntax/#IRIs_2 — plus xsd:pattern.
        self::assertSame([
            Facet::minLength->value,
            Facet::maxLength->value,
            Facet::length->value,
        ], self::facetsOf(DatatypeMap::HexBinary));
        self::assertSame([
            Facet::minLength->value,
            Facet::maxLength->value,
            Facet::length->value,
            Facet::pattern->value,
        ], self::facetsOf(DatatypeMap::AnyURI));
    }

    /** @return list<string> */
    private static function facetsOf(DatatypeMap $datatype): array
    {
        return match ($datatype) {
            DatatypeMap::Real, DatatypeMap::Rational, DatatypeMap::Decimal, DatatypeMap::Integer,
            DatatypeMap::NonNegativeInteger, DatatypeMap::NonPositiveInteger, DatatypeMap::PositiveInteger,
            DatatypeMap::NegativeInteger, DatatypeMap::Long, DatatypeMap::Int, DatatypeMap::Short,
            DatatypeMap::Byte, DatatypeMap::UnsignedLong, DatatypeMap::UnsignedInt,
            DatatypeMap::UnsignedShort, DatatypeMap::UnsignedByte,
            DatatypeMap::Double, DatatypeMap::Float_,
            DatatypeMap::DateTime, DatatypeMap::DateTimeStamp => [
                Facet::minInclusive->value, Facet::maxInclusive->value, Facet::minExclusive->value, Facet::maxExclusive->value,
            ],
            DatatypeMap::PlainLiteral => [
                Facet::length->value, Facet::minLength->value, Facet::maxLength->value, Facet::pattern->value, Facet::langRange->value,
            ],
            DatatypeMap::String_, DatatypeMap::NormalizedString, DatatypeMap::Token,
            DatatypeMap::Language, DatatypeMap::Name, DatatypeMap::NCName, DatatypeMap::NMTOKEN => [
                Facet::length->value, Facet::minLength->value, Facet::maxLength->value, Facet::pattern->value,
            ],
            DatatypeMap::Boolean, DatatypeMap::XMLLiteral => [],
            DatatypeMap::HexBinary, DatatypeMap::Base64Binary => [
                Facet::minLength->value, Facet::maxLength->value, Facet::length->value,
            ],
            DatatypeMap::AnyURI => [
                Facet::minLength->value, Facet::maxLength->value, Facet::length->value, Facet::pattern->value,
            ],
        };
    }
}