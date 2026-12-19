<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\Rdf\BlankNode;
use Zerotoprod\Rdf\Iri;
use Zerotoprod\Rdf\Literal;
use Zerotoprod\Skos\Vocabulary as SkosVocabulary;
use Zerotoprod\Xsd\Xsd;

/**
 * Typed getters over `$annotations` (annotation property IRI => asserted RDF terms). The values are the
 * zero-to-prod/rdf term value objects — `Iri`, `BlankNode`, `Literal` — hydrated by the generator from
 * RDF/PHP term contexts (representing-rdf-concepts-in-php.md §2.9 wiring), so a literal's language tag
 * and datatype IRI survive the generator: {@see Literal::$kind} and {@see Literal::$datatype}.
 * Vocabulary-specific annotations go through {@see annotation()} with the generated `AnnotationProperty`
 * case. Vocabulary IRIs are defined in terms of the family's vocabulary constants (single home per
 * representing-rdf-schema-in-php.md / representing-skos-in-php.md §2.2); Dublin Core Terms stays inline
 * (DCMI, not a W3C REC — no candidates row).
 */
trait Annotations
{
    /**
     * Asserted term values, plus (by default) values asserted on sub-properties: an rdfs:subPropertyOf annotation is also
     * an annotation of each ancestor (e.g. a custom acronym property ⊑ skos:altLabel).
     *
     * @param string|\BackedEnum $iri annotation property IRI or generated enum case
     * @return list<Literal|Iri|BlankNode> sorted by term value
     */
    public function annotation(string|\BackedEnum $iri, bool $subProperties = true): array
    {
        $iri = self::resolveIri($iri);
        $values = $this->annotations[$iri] ?? [];
        if (!$subProperties || !isset($this->inherited[$iri])) {
            return $values;
        }
        return self::sorted(self::unique([...$values, ...$this->inherited[$iri]]));
    }

    /**
     * Asserted values of $iri as PHP values, cast per the literal's datatype IRI by zero-to-prod/xsd:
     * xsd:boolean -> bool, xsd:dateTime / xsd:date -> \DateTimeImmutable; every other datatype
     * (anyURI, string, numbers) stays lexical, so nothing is rounded or rejected.
     *
     * @param string|\BackedEnum $iri
     * @return list<string|bool|\DateTimeImmutable>
     */
    public function typedAnnotation(string|\BackedEnum $iri): array
    {
        $out = [];
        foreach ($this->annotations[self::resolveIri($iri)] ?? [] as $v) {
            $out[] = $v instanceof Literal ? Xsd::php($v->datatype, $v->value) : $v->value;
        }
        return $out;
    }

    /** owl:deprecated "true" (constant owned by {@see OwlClass}, this package). */
    public function isDeprecated(): bool
    {
        return $this->typedAnnotation(OwlClass::deprecated) === [true];
    }

    /** @return list<string> skos:altLabel and its sub-properties */
    public function altLabels(): array
    {
        return self::values($this->annotation(SkosVocabulary::altLabel));
    }

    public function prefLabel(): ?string
    {
        return self::values($this->annotation(SkosVocabulary::prefLabel))[0] ?? null;
    }

    /** @return list<string> */
    public function scopeNotes(): array
    {
        return self::values($this->annotation(SkosVocabulary::scopeNote));
    }

    /** @return list<string> */
    public function examples(): array
    {
        return self::values($this->annotation(SkosVocabulary::example));
    }

    /** @return list<string> */
    public function editorialNotes(): array
    {
        return self::values($this->annotation(SkosVocabulary::editorialNote));
    }

    /** @return list<string> */
    public function changeNotes(): array
    {
        return self::values($this->annotation(SkosVocabulary::changeNote));
    }

    /** @return list<\DateTimeImmutable|string> dcterms:created; values not typed xsd:dateTime stay lexical */
    public function created(): array
    {
        return $this->typedAnnotation('http://purl.org/dc/terms/created');
    }

    /** @return list<string> dcterms:creator */
    public function creators(): array
    {
        return self::values($this->annotation('http://purl.org/dc/terms/creator'));
    }

    /** The IRI string or lexical form of each term: what the flattened string bag carried. */
    private static function values(array $terms): array
    {
        return array_map(static fn (Iri|BlankNode|Literal $t): string => $t->value, $terms);
    }

    /**
     * Terms are "distinct and distinguishable" (RDF 1.1 §3.1): `==` deduplicates literal- and IRI-equal values
     * only within one term kind, so an IRI never merges with a literal of the same string.
     */
    private static function unique(array $terms): array
    {
        $out = [];
        foreach ($terms as $t) {
            foreach ($out as $u) {
                if ($u == $t) {
                    continue 2;
                }
            }
            $out[] = $t;
        }
        return $out;
    }

    /** Sorted by the terms' value; PHP's sort is stable, so equal values keep their order. */
    private static function sorted(array $terms): array
    {
        usort($terms, static fn (Iri|BlankNode|Literal $a, Iri|BlankNode|Literal $b): int => $a->value <=> $b->value);
        return $terms;
    }

    /** The annotation property's IRI string, or the generated enum case's value. */
    private static function resolveIri(string|\BackedEnum $p): string
    {
        return is_string($p) ? $p : (string) $p->value;
    }
}