<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Rdf\Vocabulary as RdfsVocabulary;
use Zerotoprod\Owl2\Vocabulary;

class VocabularyTest extends TestCase
{
    public function testOwlNamespaceIsTheTable2StandardPrefix(): void
    {
        // Table 2 ("Declarations of the Standard Prefix Names") —
        // https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax — owl: =
        // http://www.w3.org/2002/07/owl#.
        self::assertSame('http://www.w3.org/2002/07/owl#', Vocabulary::owl);
    }

    public function testBuiltInEntitiesAreImplicitlyDeclaredInEveryOntology(): void
    {
        // Table 5 ("Declarations of Built-In Entities") —
        // https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing —
        // implicitly declares owl:Thing, owl:Nothing, the top/bottom object
        // and data properties in every ontology.
        self::assertSame('http://www.w3.org/2002/07/owl#Thing', Vocabulary::Thing);
        self::assertSame('http://www.w3.org/2002/07/owl#Nothing', Vocabulary::Nothing);
        self::assertSame('http://www.w3.org/2002/07/owl#topObjectProperty', Vocabulary::topObjectProperty);
        self::assertSame('http://www.w3.org/2002/07/owl#bottomObjectProperty', Vocabulary::bottomObjectProperty);
        self::assertSame('http://www.w3.org/2002/07/owl#topDataProperty', Vocabulary::topDataProperty);
        self::assertSame('http://www.w3.org/2002/07/owl#bottomDataProperty', Vocabulary::bottomDataProperty);
    }

    public function testBuiltInAnnotationPropertiesRePointAtTheRdfsVocabulary(): void
    {
        // §5.5 — https://www.w3.org/TR/owl2-syntax/#Annotation_Properties — the
        // built-in annotation properties include rdfs:label, rdfs:comment,
        // rdfs:seeAlso, and rdfs:isDefinedBy; the rdfs: namespace has a single
        // home in the family (zero-to-prod/rdfs Vocabulary), so these constants
        // re-point at it.
        self::assertSame(RdfsVocabulary::label, Vocabulary::label);
        self::assertSame(RdfsVocabulary::comment, Vocabulary::comment);
        self::assertSame(RdfsVocabulary::seeAlso, Vocabulary::seeAlso);
        self::assertSame(RdfsVocabulary::isDefinedBy, Vocabulary::isDefinedBy);
    }

    public function testVersioningOntologyAnnotations(): void
    {
        // §3.5 — https://www.w3.org/TR/owl2-syntax/#a_priorVersion and its
        // sibling anchors — the versioning annotations are plain ontology
        // annotations.
        self::assertSame('http://www.w3.org/2002/07/owl#priorVersion', Vocabulary::priorVersion);
        self::assertSame('http://www.w3.org/2002/07/owl#backwardCompatibleWith', Vocabulary::backwardCompatibleWith);
        self::assertSame('http://www.w3.org/2002/07/owl#incompatibleWith', Vocabulary::incompatibleWith);
    }

    public function testRdfSpecialsClaimedByTheDatatypeMap(): void
    {
        // Table 3, §4.3 (rdf:PlainLiteral, rdf:langRange) and §4.8
        // (rdf:XMLLiteral) —
        // https://www.w3.org/TR/owl2-syntax/#Strings — the rdf:-namespace
        // specials the OWL 2 datatype map claims.
        self::assertSame(RdfsVocabulary::rdf . 'PlainLiteral', Vocabulary::PlainLiteral);
        self::assertSame(RdfsVocabulary::rdf . 'XMLLiteral', Vocabulary::XMLLiteral);
        self::assertSame(RdfsVocabulary::rdf . 'langRange', Vocabulary::langRange);
        self::assertSame('http://www.w3.org/2002/07/owl#deprecated', Vocabulary::deprecated);
        self::assertSame('http://www.w3.org/2002/07/owl#versionInfo', Vocabulary::versionInfo);
    }
}