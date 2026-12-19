<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zerotoprod\Owl2\EntityType;

class EntityTypeTest extends TestCase
{
    public function testTheEntityProductionHasSixForms(): void
    {
        // §5.8 — https://www.w3.org/TR/owl2-syntax/#Entity_Declarations_and_Typing
        // — Entity := Class( Class ) | Datatype( Datatype ) |
        // ObjectProperty( ObjectProperty ) | DataProperty( DataProperty ) |
        // AnnotationProperty( AnnotationProperty ) | NamedIndividual( NamedIndividual ).
        self::assertCount(6, EntityType::cases());
    }

    public function testCaseValuesAreTheProductionKeywords(): void
    {
        // The structural specification assigns no IRIs to entity types, so the
        // case values are the production's keywords.
        self::assertSame('Class', EntityType::Class_->value);
        self::assertSame('Datatype', EntityType::Datatype->value);
        self::assertSame('ObjectProperty', EntityType::ObjectProperty->value);
        self::assertSame('DataProperty', EntityType::DataProperty->value);
        self::assertSame('AnnotationProperty', EntityType::AnnotationProperty->value);
        self::assertSame('NamedIndividual', EntityType::NamedIndividual->value);
    }

    public function testKeywordRoundTrip(): void
    {
        // §5.8 — a declaration "associates with I an entity type"; the keyword
        // round-trips through tryFrom.
        foreach (EntityType::cases() as $type) {
            self::assertSame($type, EntityType::tryFrom($type->value));
        }
        self::assertNull(EntityType::tryFrom('ClassIri'));
    }
}