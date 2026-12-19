<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\Facet;

class FacetTest extends TestCase
{
    public function testTheNormativeFacetSetHasNineMembers(): void
    {
        // §4.1–§4.8 — the union of the normative constraining facets:
        // the four numeric-order facets, xsd:length, xsd:minLength,
        // xsd:maxLength, xsd:pattern, and rdf:langRange.
        self::assertCount(9, Facet::cases());
    }

    public function testLangRangeIsTheRdfNamespaceFacet(): void
    {
        // Table 3 — https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax
        // — rdf:langRange is in the reserved vocabulary with special
        // treatment; §4.3 restricts it to "basic language ranges [BCP 47]".
        self::assertSame('http://www.w3.org/1999/02/22-rdf-syntax-ns#langRange', Facet::langRange->value);
    }

    public function testFacetIrisAreInTheXsdOrRdfNamespaces(): void
    {
        foreach (Facet::cases() as $facet) {
            $inXsd = str_starts_with($facet->value, 'http://www.w3.org/2001/XMLSchema#');
            $inRdf = str_starts_with($facet->value, 'http://www.w3.org/1999/02/22-rdf-syntax-ns#');
            self::assertTrue($inXsd || $inRdf, $facet->name);
        }
    }
}