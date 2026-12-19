<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The DataRange UML class (§7, Figure 6): DataRange := Datatype |
 * DataIntersectionOf | DataUnionOf | DataComplementOf | DataOneOf |
 * DatatypeRestriction — an *abstract* UML class, so "abstract UML classes …
 * are not intended to be instantiated" (§2.1) and this is an interface, never
 * a concrete class.
 *
 * A datatype used as a data range is a plain `string` IRI (Datatype := IRI,
 * §5.2), so the family type is `string|DataIntersectionOf|…|DatatypeRestriction`.
 * "All datatypes have arity one" (§7); n-ary data ranges are the syntax's
 * "hook" for extensions such as comparisons and arithmetic.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Data_Ranges
 * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
 */
interface DataRange
{
}
