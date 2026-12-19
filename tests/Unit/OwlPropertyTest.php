<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\OwlProperty;
use Zerotoprod\Rdfs\Characteristic;
use Zerotoprod\Rdfs\PropertyKind;

class OwlPropertyTest extends TestCase
{
    public function testOwlPropertyHydratesFromRdfContext(): void
    {
        $p = OwlProperty::from([
            'iri' => 'https://example.org/ontology/WebsiteUserOntology/hasIdentifierValue',
            'http://www.w3.org/1999/02/22-rdf-syntax-ns#type' => ['http://www.w3.org/2002/07/owl#DatatypeProperty'],
            'http://www.w3.org/2000/01/rdf-schema#domain' => ['https://example.org/ontology/WebsiteUserOntology/User'],
            'http://www.w3.org/2000/01/rdf-schema#range' => ['http://www.w3.org/2001/XMLSchema#string'],
            'http://www.w3.org/2000/01/rdf-schema#label' => ['has identifier value'],
            'http://www.w3.org/2004/02/skos/core#definition' => [
                'A relation between an Arbitrary Identifier and the string that is its content.',
            ],
        ]);
        self::assertSame(PropertyKind::Datatype, $p->type());
        self::assertSame(['https://example.org/ontology/WebsiteUserOntology/User'], $p->domain());
        self::assertSame(['http://www.w3.org/2001/XMLSchema#string'], $p->range());
        self::assertSame([], $p->characteristics());
        self::assertFalse($p->deprecated());
        self::assertSame(['has identifier value'], $p->label());
        self::assertSame(
            ['A relation between an Arbitrary Identifier and the string that is its content.'],
            $p->annotations()['http://www.w3.org/2004/02/skos/core#definition']
        );
    }

    public function testOwlPropertyConstructorRoutesThroughDescribe(): void
    {
        $p = new OwlProperty(
            iri: 'https://example.org/ontology/WebsiteUserOntology/hasIdentifierValue',
            type: PropertyKind::Datatype,
            domain: ['https://example.org/ontology/WebsiteUserOntology/User'],
            range: ['http://www.w3.org/2001/XMLSchema#string'],
            label: ['has identifier value'],
            characteristics: [Characteristic::Functional],
        );
        self::assertSame(PropertyKind::Datatype, $p->type());
        self::assertSame([Characteristic::Functional], $p->characteristics());
        self::assertSame(['https://example.org/ontology/WebsiteUserOntology/User'], $p->domain());
        self::assertSame(['http://www.w3.org/2001/XMLSchema#string'], $p->range());
        self::assertSame(['has identifier value'], $p->label());
        self::assertSame([], $p->annotations());
        self::assertSame(PropertyKind::Object, (new OwlProperty(iri: 'urn:untyped'))->type());
        self::assertNull((new OwlProperty(iri: 'urn:untyped'))->range());
    }

    public function testObjectOnlyCharacteristicsAreRejectedOnDatatypeProperties(): void
    {
        $this->expectException(\DomainException::class);
        new OwlProperty(iri: 'urn:p', type: PropertyKind::Datatype, characteristics: [Characteristic::Asymmetric]);
    }
}
