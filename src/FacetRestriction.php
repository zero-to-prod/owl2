<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * One (constrainingFacet, restrictionValue) pair of a DatatypeRestriction
 * (§7.5): "A datatype restriction DatatypeRestriction(DT F1 lt1 … Fn ltn)
 * consists of a unary datatype DT and n pairs (Fi, lti) … multiple pairs are
 * interpreted conjunctively"; §7.5 types the pair members independently
 * (constrainingFacet := IRI, restrictionValue := Literal), so the pair is
 * modeled explicitly as a structured value rather than two parallel loose
 * fields (Figure 6).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
 * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
 */
final readonly class FacetRestriction
{
    use DataModel;

    public function __construct(?string $facet = null, ?Literal $value = null)
    {
        if ($facet === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $self = self::from([self::facet => $facet, self::value => $value]);
        $this->facet = $self->facet;
        $this->value = $self->value;
    }

    /** The context key for the constraining facet IRI (§7.5: constrainingFacet := IRI).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public const facet = 'facet';

    /**
     * The constraining facet IRI. §7.5 types it as a bare IRI; the Facet enum
     * (§4's normative facet set) is the accepted vocabulary and is what the
     * cast resolves against — an IRI outside §4's normative facets is stored
     * as asserted but fails Facet::tryFrom, which the OWL 2 DL facet-space
     * check ("each pair (Fi, vi) MUST be contained in the facet space of DT",
     * §7.5) flags in the validation layer.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    #[Describe(['from' => self::facet, 'cast' => [self::class, 'castFacet']])]
    public string $facet;

    /** The context key for the restriction value (§7.5: restrictionValue := Literal).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public const value = 'value';

    /**
     * The constraining value literal (§7.5).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    #[Describe(['from' => self::value, 'cast' => [self::class, 'castValue']])]
    public Literal $value;

    /**
     * The facet IRI as carried — a Facet case resolves to its IRI — or, in
     * the §7.5 RDF-block shape (`_:y xsd:minInclusive "5"^^xsd:integer`), the
     * bag's facet-IRI predicate key itself.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public static function castFacet(mixed $value, array $context): string
    {
        $bag = is_array($value) ? $value : $context;
        if (is_array($bag)) {
            if (isset($bag[self::facet])) {
                $facet = $bag[self::facet];
            } elseif (($key = self::bagFacetKey($bag)) !== null) {
                return $key; // §7.5's RDF block: the facet IRI is the predicate key.
            } else {
                $facet = null;
            }
        } else {
            $facet = $value;
        }
        if ($facet instanceof Facet) {
            $facet = $facet->value;
        }
        $facet = Hydration::single($facet);
        if (is_string($facet) && $facet !== '') {
            return $facet;
        }

        throw new PropertyRequiredException(
            'Property $facet is required (§7.5: constrainingFacet := IRI).'
        );
    }

    /**
     * The constraining value literal as carried — a Literal passes through;
     * an RDF/PHP term shape or a bare string (a plain-literal abbreviation,
     * §5.7) hydrates through the expansion casts.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Datatype_Restrictions
     */
    public static function castValue(mixed $value, array $context): Literal
    {
        $raw = Hydration::single($context[self::value] ?? $value);
        if ($raw instanceof Literal) {
            return $raw;
        }
        if (is_array($raw) && Hydration::isLiteralTerm($raw)) {
            return Literal::from($raw); // the RDF/PHP term shape (§2.11)
        }
        $bag = is_array($raw) ? $raw : $context;
        if (is_array($bag) && !isset($bag[self::value]) && ($key = self::bagFacetKey($bag)) !== null && isset($bag[$key])) {
            $raw = Hydration::single($bag[$key]); // the §7.5 RDF block shape
        }
        if ($raw instanceof Literal) {
            return $raw;
        }
        if (is_string($raw) || is_array($raw)) {
            return Literal::from(is_array($raw) ? $raw : [Literal::lexicalForm => $raw]);
        }

        throw new PropertyRequiredException(
            'Property $value is required (§7.5: restrictionValue := Literal).'
        );
    }

    /**
     * The bag's facet-IRI predicate key, when the pair is carried in the
     * §7.5 RDF-block shape.
     */
    private static function bagFacetKey(array $bag): ?string
    {
        foreach ($bag as $key => $_) {
            if (is_string($key) && str_contains($key, '://')
                && !in_array($key, [self::facet, self::value, Literal::datatype], true)) {
                return $key;
            }
        }

        return null;
    }
}
