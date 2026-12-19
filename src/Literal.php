<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The structural Literal (§5.7): "Each literal consists of a lexical form,
 * which is a string, and a datatype." The grammar refines the lexical form
 * into three productions — typedLiteral, stringLiteralNoLanguage,
 * stringLiteralWithLanguage — all abbreviations of rdf:PlainLiteral literals:
 * "The observable behavior of OWL 2 implementation MUST be as if these
 * shortcuts were expanded during parsing" (§5.7), so this class always stores
 * the expanded structural form: the lexical form carried in the rdf:PlainLiteral
 * lexical space (plain literals "abc@lang" — RDF:PLAINLITERAL, cited by §5.7)
 * and the datatype IRI.
 *
 * Distinct from Zerotoprod\Rdf\Literal (zero-to-prod/rdf), which models
 * the RDF-level term where a simple literal's datatype IRI is *absent*; this
 * class models the OWL 2 structural literal where the datatype is a
 * *component* — "Two literals are structurally equivalent if and only if both
 * the lexical form and the datatype are structurally equivalent" (§5.7).
 * Hydration accepts the RDF/PHP term shape (`value`/`lang`/`datatype`) and
 * applies the expansion rules itself. The RDF-level term being expanded is
 * specified in representing-rdf-concepts-in-php.md.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Literals
 * @see https://www.w3.org/TR/rdf11-concepts/#section-Graph-Literal
 */
final readonly class Literal
{
    use DataModel;

    public function __construct(
        ?string $lexicalForm = null,
        ?string $datatype = null,
    ) {
        if ($lexicalForm === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([self::lexicalForm => $lexicalForm, self::datatype => $datatype]);
        $this->lexicalForm = $self->lexicalForm;
        $this->datatype = $self->datatype;
    }

    /** The context key for the lexical form (§5.7: lexicalForm := quotedString).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public const lexicalForm = 'lexicalForm';

    /**
     * The lexical form. For an rdf:PlainLiteral literal this is the *plain
     * literal lexical form* "abc@" / "abc@langTag" (§5.7's expansion MUST:
     * "abc"@en abbreviates "abc@en"^^rdf:PlainLiteral); for typed literals it
     * is the quotedString's characters. "The lexical form of each literal
     * occurring in an OWL 2 DL ontology MUST belong to the lexical space of
     * the literal's datatype" (§5.7) — lexical-space membership is the
     * datatype's mapping (XSD / RDF:PLAINLITERAL), not re-validated here.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    #[Describe(['from' => self::lexicalForm, 'required' => true, 'cast' => [self::class, 'castLexicalForm']])]
    public string $lexicalForm;

    /** The context key for the datatype IRI (§5.7: Literal's datatype).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public const datatype = 'datatype';

    /**
     * The datatype IRI — always present in the structural form. The casts
     * implement §5.7's expansion rules: an RDF term without a datatype IRI
     * and without a language tag abbreviates "abc@"^^rdf:PlainLiteral
     * ({@see Vocabulary::PlainLiteral}); a language tag (carried in the RDF
     * term's `lang` key) folds into the lexical form ("abc@en") with datatype
     * rdf:PlainLiteral; an asserted datatype IRI is kept as-is ("literals
     * whose datatype is rdf:PlainLiteral can be abbreviated … these
     * abbreviations are purely syntactic shortcuts and are thus not reflected
     * in the structural specification", §5.7).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    #[Describe(['from' => self::datatype, 'cast' => [self::class, 'castDatatype']])]
    public string $datatype;

    /**
     * The lexical form as carried by the context — the RDF/PHP term's `value`
     * key when the structural key is absent — with the plain-literal lexical
     * form's language suffix applied (§5.7's expansion MUST).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public static function castLexicalForm(mixed $value, array $context): string
    {
        $lexical = $context[self::lexicalForm] ?? $context['value'] ?? $value;
        $lexical = Hydration::single($lexical);
        if (!is_string($lexical) || $lexical === '') {
            throw new PropertyRequiredException(
                'Property $lexicalForm is required (§5.7: Literal := typedLiteral | stringLiteralNoLanguage | stringLiteralWithLanguage).'
            );
        }
        $lang = $context['lang'] ?? null;
        $datatype = $context[self::datatype] ?? null;
        if (is_string($lang) && $lang !== '') {
            return self::plainLiteralForm($lexical, $lang);
        }
        if ($datatype === null || $datatype === Vocabulary::PlainLiteral) {
            return self::plainLiteralForm($lexical, '');
        }

        return $lexical;
    }

    /**
     * The datatype IRI as carried by the context, normalized by §5.7's
     * expansion rules (see the property docblock).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public static function castDatatype(mixed $value, array $context): string
    {
        $datatype = $context[self::datatype] ?? $value;
        $lang = $context['lang'] ?? null;
        if (is_string($lang) && $lang !== '') {
            // "abc@langTag"^^rdf:PlainLiteral — §5.7 expansion MUST.
            return Vocabulary::PlainLiteral;
        }
        if (is_string($datatype) && $datatype !== '') {
            return Hydration::single($datatype);
        }

        return Vocabulary::PlainLiteral; // "abc@"^^rdf:PlainLiteral — §5.7 expansion MUST.
    }

    /**
     * The plain-literal lexical form: the language tag, when present, is
     * appended after the `@` (U+40) separator (§2.3's languageTag terminal);
     * a form already carrying `@langTag` passes through as carried.
     */
    private static function plainLiteralForm(string $lexical, string $lang): string
    {
        if (str_contains($lexical, '@')) {
            return $lexical; // already a plain-literal lexical form ("abc@" / "abc@langTag")
        }

        return $lexical . '@' . $lang;
    }

    /**
     * The language tag, iff the literal is an rdf:PlainLiteral with a
     * non-empty tag, derived from the lexical form's trailing "@langTag"
     * (§5.7); null otherwise. Convenience accessor — the structural form is
     * still just (lexicalForm, datatype).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Literals
     */
    public function languageTag(): ?string
    {
        if ($this->datatype !== Vocabulary::PlainLiteral) {
            return null;
        }
        $i = strrpos($this->lexicalForm, '@');

        return $i === false || $i === strlen($this->lexicalForm) - 1
            ? null
            : substr($this->lexicalForm, $i + 1);
    }
}
