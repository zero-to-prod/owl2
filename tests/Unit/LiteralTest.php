<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\Literal;
use Zerotoprod\Owl2\StructuralEquivalence;
use Zerotoprod\Owl2\Vocabulary;

class LiteralTest extends TestCase
{
    public function testLanguageTaggedLiteralExpandsToPlainLiteral(): void
    {
        // §5.7 — https://www.w3.org/TR/owl2-syntax/#Literals — "abc@langTag"
        // ^^rdf:PlainLiteral SHOULD be abbreviated to "abc"@langTag, and "The
        // observable behavior of OWL 2 implementation MUST be as if these
        // shortcuts were expanded during parsing"; the structural form
        // therefore always carries the datatype and the plain-literal lexical
        // form ("Padre de familia@es"^^rdf:PlainLiteral).
        $literal = Literal::from(['type' => 'literal', 'value' => 'Padre de familia', 'lang' => 'es']);
        self::assertSame('Padre de familia@es', $literal->lexicalForm);
        self::assertSame(Vocabulary::PlainLiteral, $literal->datatype);
        self::assertSame('es', $literal->languageTag());
    }

    public function testPlainLiteralWithoutLanguageCarriesTheTrailingSeparator(): void
    {
        // §5.7 — "abc@"^^rdf:PlainLiteral SHOULD be abbreviated to "abc"; the
        // structural form is "abc@" — the no-language plain-literal lexical
        // form.
        $literal = Literal::from(['type' => 'literal', 'value' => 'abc']);
        self::assertSame('abc@', $literal->lexicalForm);
        self::assertSame(Vocabulary::PlainLiteral, $literal->datatype);
        self::assertNull($literal->languageTag());
    }

    public function testAlreadyExpandedPlainLiteralPassesThrough(): void
    {
        // §5.7 — an RDF/PHP term already carried as rdf:PlainLiteral with the
        // folded lexical form ("abc@en") passes through unchanged.
        $literal = Literal::from(['value' => 'abc@en', 'datatype' => Vocabulary::PlainLiteral]);
        self::assertSame('abc@en', $literal->lexicalForm);
        self::assertSame(Vocabulary::PlainLiteral, $literal->datatype);
        self::assertSame('en', $literal->languageTag());
    }

    public function testTypedLiteralKeepsItsDatatype(): void
    {
        // §5.7 — "abc"^^datatypeIRI notation; typed literals are stored with
        // their datatype as asserted (abbreviations are "purely syntactic
        // shortcuts … not reflected in the structural specification").
        $integer = Literal::from(['type' => 'literal', 'value' => '1', 'datatype' => 'http://www.w3.org/2001/XMLSchema#integer']);
        self::assertSame('1', $integer->lexicalForm);
        self::assertSame('http://www.w3.org/2001/XMLSchema#integer', $integer->datatype);
        self::assertNull($integer->languageTag());
    }

    public function testStructuralEquivalenceOfLiteralsIsLexicalAndDatatypeWise(): void
    {
        // §5.7 — "Two literals are structurally equivalent if and only if both
        // the lexical form and the datatype are structurally equivalent; that
        // is, literals denoting the same data value are structurally different
        // if either their lexical form or the datatype is different" — the
        // spec's own counterexamples: "1"^^xsd:integer vs "+1"^^xsd:integer,
        // and "1"^^xsd:integer vs "1"^^xsd:positiveInteger.
        $one = new Literal('1', 'http://www.w3.org/2001/XMLSchema#integer');
        $plusOne = new Literal('+1', 'http://www.w3.org/2001/XMLSchema#integer');
        $positiveOne = new Literal('1', 'http://www.w3.org/2001/XMLSchema#positiveInteger');
        self::assertFalse(StructuralEquivalence::equal($one, $plusOne));
        self::assertFalse(StructuralEquivalence::equal($one, $positiveOne));
        self::assertTrue(StructuralEquivalence::equal($one, new Literal('1', 'http://www.w3.org/2001/XMLSchema#integer')));
    }

    public function testDirectConstructionOfATypedLiteral(): void
    {
        // §5.7 — the structural pair (lexical form, datatype) is the whole
        // model.
        $literal = new Literal('1', 'http://www.w3.org/2001/XMLSchema#integer');
        self::assertSame('1', $literal->lexicalForm);
        self::assertSame('http://www.w3.org/2001/XMLSchema#integer', $literal->datatype);
    }
}