<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\AnonymousIndividual;
use Zerotoprod\Owl2\StructuralEquivalence;

class AnonymousIndividualTest extends TestCase
{
    public function testNodeIDIsTheIdentity(): void
    {
        // §5.6.2 — https://www.w3.org/TR/owl2-syntax/#Anonymous_Individuals —
        // an anonymous individual is "identified by a local node ID rather
        // than a global IRI" (AnonymousIndividual := nodeID; the nodeID
        // terminal matches the BLANK_NODE_LABEL production of [SPARQL],
        // §2.3/§13.1).
        $individual = AnonymousIndividual::from(['nodeID' => '_:a5']);
        self::assertSame('_:a5', $individual->nodeID);
    }

    public function testTwoIndividualsAreEquivalentExactlyWhenTheirNodeIDsAreEqual(): void
    {
        // §5.6.2 — "two anonymous individuals are structurally equivalent if
        // and only if their node IDs are equal"; the axiom closure treats
        // them "standardized apart" (§5.6.2, §11).
        $a = AnonymousIndividual::from(['nodeID' => '_:a5']);
        $b = AnonymousIndividual::from(['nodeID' => '_:a5']);
        $c = AnonymousIndividual::from(['nodeID' => '_:a6']);
        self::assertTrue(StructuralEquivalence::equal($a, $b));
        self::assertFalse(StructuralEquivalence::equal($a, $c));
    }

    public function testBlankNodeTermShapeNormalizesToTheNodeIDProduction(): void
    {
        // §2.11's bag rule — a blank-node RDF/PHP term ('type' => 'bnode',
        // whose value carries the bare label) normalizes to the '_:'-prefixed
        // BLANK_NODE_LABEL shape, whose leading '_:' belongs to the [SPARQL]
        // production itself (§2.3, §13.1).
        $term = AnonymousIndividual::from(['type' => 'bnode', 'value' => 'b0']);
        self::assertSame('_:b0', $term->nodeID);
        self::assertTrue(StructuralEquivalence::equal($term, AnonymousIndividual::from(['nodeID' => '_:b0'])));
    }
}