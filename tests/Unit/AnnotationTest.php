<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\Annotation;
use Zerotoprod\Owl2\SubClassOf;
use Zerotoprod\Owl2\Literal;
use Zerotoprod\Owl2\Vocabulary;

class AnnotationTest extends TestCase
{
    public function testDirectAnnotationWithNestedAnnotations(): void
    {
        // §10.1 — https://www.w3.org/TR/owl2-syntax/#Annotations_of_Ontologies.2C_Axioms.2C_and_other_Annotations
        // — Annotation := 'Annotation' '(' annotationAnnotations
        // AnnotationProperty AnnotationValue ')'; "Annotations are
        // 'first-class citizens' in the structural specification of OWL 2"
        // (§10) and carry their own annotationAnnotations.
        $annotation = Annotation::from([
            Annotation::property => Vocabulary::label,
            Annotation::value => ['type' => 'literal', 'value' => 'An example'],
            Annotation::annotations => [
                [Annotation::property => 'http://www.w3.org/2000/01/rdf-schema#comment', Annotation::value => ['type' => 'literal', 'value' => 'why not']],
            ],
        ]);
        self::assertSame(Vocabulary::label, $annotation->property);
        self::assertSame('An example@', $annotation->value->lexicalForm); // the §5.7 expansion
        self::assertCount(1, $annotation->annotations);
        self::assertSame('why not@', $annotation->annotations[0]->value->lexicalForm);
    }

    public function testReifiedBagOfTheAnnotatedSubClassOfExample(): void
    {
        // §9's annotated example — SubClassOf( Annotation( rdfs:comment "Male
        // people are people." ) a:Man a:Person ) serializes as
        //   a:Man rdfs:subClassOf a:Person _:x .
        //   _:x rdf:type owl:Annotation .
        //   _:x owl:annotatedSource a:Man .
        //   _:x owl:annotatedProperty rdfs:subClassOf .
        //   _:x owl:annotatedTarget a:Person .
        //   _:x rdfs:comment "Male people are people." .
        // — the reified owl:annotatedSource/Property/Target bag hydrates the
        // axiom's operands and the axiom's annotations (the reifier node's
        // remaining predicate triples).
        $axiom = SubClassOf::from([
            'rdf:type' => ['http://www.w3.org/2002/07/owl#Annotation'],
            'http://www.w3.org/2002/07/owl#annotatedSource' => ['a:Man'],
            'http://www.w3.org/2002/07/owl#annotatedProperty' => ['http://www.w3.org/2000/01/rdf-schema#subClassOf'],
            'http://www.w3.org/2002/07/owl#annotatedTarget' => ['a:Person'],
            'http://www.w3.org/2000/01/rdf-schema#comment' => [['type' => 'literal', 'value' => 'Male people are people.']],
        ]);
        self::assertSame('a:Man', $axiom->subClass);
        self::assertSame('a:Person', $axiom->superClass);
        self::assertCount(1, $axiom->annotations);
        $annotation = $axiom->annotations[0];
        self::assertSame('http://www.w3.org/2000/01/rdf-schema#comment', $annotation->property);
        self::assertInstanceOf(Literal::class, $annotation->value);
        self::assertSame('Male people are people.@', $annotation->value->lexicalForm);
        self::assertSame(Vocabulary::PlainLiteral, $annotation->value->datatype);
    }

    public function testAnnotationsOfAnnotations(): void
    {
        // §10.1 — annotations of annotations nest one level deep.
        $annotation = Annotation::from([
            Annotation::property => Vocabulary::comment,
            Annotation::value => 'a:Person',
            Annotation::annotations => [
                [Annotation::property => Vocabulary::seeAlso, Annotation::value => 'http://example.org/person'],
            ],
        ]);
        self::assertSame('a:Person', $annotation->value);
        self::assertSame('http://example.org/person', $annotation->annotations[0]->value);
    }
}