<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\SubClassOf;
use Zerotoprod\Owl2\Ontology;
use Zerotoprod\Owl2\OntologyDocument;
use Zerotoprod\Owl2\Vocabulary;

class OntologyTest extends TestCase
{
    public function testTheFunctionalStyleSyntaxExampleDocument(): void
    {
        // §3.7 — https://www.w3.org/TR/owl2-syntax/#Functional-Style_Syntax —
        //   Prefix(:=<http://www.example.com/ontology1#>)
        //   Ontology( <http://www.example.com/ontology1>
        //       Import( <http://www.example.com/ontology2> )
        //       Annotation( rdfs:label "An example" )
        //       SubClassOf( :Child owl:Thing )
        //   )
        // "The abbreviated IRI :Child is expanded into the full IRI
        // <http://www.example.com/ontology1#Child> during parsing" — prefix
        // expansion is parser behavior, so the IRIs are stored as carried.
        $document = OntologyDocument::from([
            OntologyDocument::prefixes => [':' => 'http://www.example.com/ontology1#'],
            OntologyDocument::ontology => [
                Ontology::iri => 'http://www.example.com/ontology1',
                Ontology::directlyImportsDocuments => ['http://www.example.com/ontology2'],
                Ontology::ontologyAnnotations => [
                    [
                        'property' => 'http://www.w3.org/2000/01/rdf-schema#label',
                        'value' => ['type' => 'literal', 'value' => 'An example'],
                    ],
                ],
                Ontology::axioms => [
                    [
                        'axiom' => 'SubClassOf',
                        SubClassOf::subClass => ['a:Child'],
                        SubClassOf::superClass => [Vocabulary::Thing],
                    ],
                ],
            ],
        ]);
        self::assertSame([':' => 'http://www.example.com/ontology1#'], $document->prefixes);
        self::assertSame('http://www.example.com/ontology1', $document->ontology->iri);
        self::assertNull($document->ontology->versionIri);
        self::assertSame(['http://www.example.com/ontology2'], $document->ontology->directlyImportsDocuments);
        self::assertCount(1, $document->ontology->ontologyAnnotations);
        self::assertSame('An example@', $document->ontology->ontologyAnnotations[0]->value->lexicalForm);
        self::assertCount(1, $document->ontology->axioms);
        self::assertInstanceOf(SubClassOf::class, $document->ontology->axioms[0]);
        self::assertSame('a:Child', $document->ontology->axioms[0]->subClass);
        self::assertSame(Vocabulary::Thing, $document->ontology->axioms[0]->superClass);
    }

    public function testAnOntologyWithoutAnOntologyIriMustNotContainAVersionIri(): void
    {
        // §3.1 — https://www.w3.org/TR/owl2-syntax/#Ontology_IRI_and_Version_IRI
        // — "An ontology without an ontology IRI MUST NOT contain a version
        // IRI" — applied by castVersionIri, not just cited.
        $this->expectException(\DomainException::class);
        Ontology::from([
            Ontology::versionIri => 'http://www.example.com/ontology1/v2',
        ]);
    }

    public function testTable2PrefixesAreUndeclarable(): void
    {
        // §3.7 — "An ontology document MUST contain at most one such
        // declaration per prefix name, and it MUST NOT declare a prefix name
        // listed in Table 2" (rdf:, rdfs:, xsd:, owl:) — applied as a cast.
        $this->expectException(\DomainException::class);
        OntologyDocument::from([
            OntologyDocument::prefixes => ['owl' => Vocabulary::owl],
            OntologyDocument::ontology => [Ontology::iri => 'http://www.example.com/ontology1'],
        ]);
    }

    public function testTheAxiomSetIsDeduplicatedByStructuralEquivalence(): void
    {
        // §3 — https://www.w3.org/TR/owl2-syntax/#Ontologies — "Because the
        // association between an ontology and its axioms is a set, an ontology
        // cannot contain two axioms that are structurally equivalent"; §2.1 —
        // "Duplicates SHOULD be eliminated when ontology documents … are
        // converted into instances of the UML classes of the structural
        // specification".
        $ontology = Ontology::from([
            Ontology::iri => 'http://www.example.com/ontology1',
            Ontology::axioms => [
                ['axiom' => 'SubClassOf', SubClassOf::subClass => ['a:Child'], SubClassOf::superClass => [Vocabulary::Thing]],
                ['axiom' => 'SubClassOf', SubClassOf::subClass => ['a:Child'], SubClassOf::superClass => [Vocabulary::Thing]],
                ['axiom' => 'SubClassOf', SubClassOf::subClass => ['a:Adult'], SubClassOf::superClass => [Vocabulary::Thing]],
            ],
        ]);
        self::assertCount(2, $ontology->axioms);
    }

    public function testDirectlyImportedDocumentsAreADeduplicatedSet(): void
    {
        // §3.4 — https://www.w3.org/TR/owl2-syntax/#Imports —
        // directlyImportsDocuments is a set of IRIs; "The logical imports
        // relation … is the transitive closure of directly imports" — the
        // closure is derived and not stored.
        $ontology = Ontology::from([
            Ontology::iri => 'http://www.example.com/ontology1',
            Ontology::directlyImportsDocuments => [
                'http://www.example.com/ontology2',
                'http://www.example.com/ontology2',
                'http://www.example.com/ontology3',
            ],
        ]);
        self::assertSame(
            ['http://www.example.com/ontology2', 'http://www.example.com/ontology3'],
            $ontology->directlyImportsDocuments
        );
    }
}