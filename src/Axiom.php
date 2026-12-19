<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * The Axiom UML class (§9, Figure 12): Axiom := Declaration | ClassAxiom |
 * ObjectPropertyAxiom | DataPropertyAxiom | DatatypeDefinition | HasKey |
 * Assertion | AnnotationAxiom — an *abstract* UML class, so "abstract UML
 * classes … are not intended to be instantiated" (§2.1) and this is an
 * interface, never a concrete class.
 *
 * Every concrete axiom class carries the shared axiomAnnotations association
 * (`axiomAnnotations := { Annotation }`, §9). "Axiom annotations have no
 * effect on the semantics of axioms … In contrast, axiom annotations do affect
 * structural equivalence" (§9). Class identity — one class per production — is
 * the axiom-kind discriminator: structural equivalence requires "instances of
 * the same UML class" (§2.1).
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Axioms
 * @see https://www.w3.org/TR/owl2-syntax/#Structural_Specification
 */
interface Axiom
{
}
