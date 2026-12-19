<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The ClassExpression UML class (§8, Figure 7): "In the structural
 * specification of OWL 2, class expressions are represented by ClassExpression"
 * — an *abstract* UML class, so "abstract UML classes … are not intended to be
 * instantiated" (§2.1) and this is an interface, never a concrete class.
 *
 * A named class is a plain `string` IRI (Class := IRI, §5.1), so the family
 * type everywhere is `string|ObjectIntersectionOf|…|DataExactCardinality` —
 * seventeen concrete forms (§8.1–§8.5, Figures 7–11).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Class_Expressions
 * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
 */
interface ClassExpression
{
}
