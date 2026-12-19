<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

use Zerotoprod\DataModel\DataModel;
use Zerotoprod\DataModel\Describe;
use Zerotoprod\DataModel\PropertyRequiredException;

/**
 * The AnonymousIndividual UML class (§5.6.2): an anonymous individual is
 * "identified by a local node ID rather than a global IRI"
 * (AnonymousIndividual := nodeID; the nodeID terminal, §2.3/§13.1 — "a
 * finite sequence of characters matching the BLANK_NODE_LABEL production of
 * [SPARQL]"). Anonymous individuals are structurally equivalent iff their node
 * IDs are equal, and the axiom closure treats them "standardized apart" (§5.6.2,
 * §11) — so the nodeID is the identity, not the IRI.
 *
 * @see https://www.w3.org/TR/owl2-syntax/#Anonymous_Individuals
 * @see https://www.w3.org/TR/owl2-syntax/#General_Definitions
 */
final readonly class AnonymousIndividual
{
    use DataModel;

    public function __construct(?string $nodeID = null)
    {
        if ($nodeID === null) {
            return; // from() instantiation: from() hydrates this instance next
        }
        $this->nodeID = $nodeID;
    }

    /** The context key for the node ID (§5.6.2).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Anonymous_Individuals
     */
    public const nodeID = 'nodeID';

    /**
     * The node ID — "a finite sequence of characters matching the
     * BLANK_NODE_LABEL production of [SPARQL]" (§2.3, §13.1). Stored as
     * carried; "standardized apart" renaming is a closure-time operation
     * (§5.6.2), not performed here.
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Anonymous_Individuals
     */
    #[Describe(['from' => self::nodeID, 'required' => true, 'cast' => [self::class, 'castNodeID']])]
    public string $nodeID;

    /**
     * The node ID as carried; an RDF/PHP blank-node term
     * (`'type' => 'bnode'`, whose `value` carries the bare label) normalizes
     * to the `'_:'`-prefixed BLANK_NODE_LABEL shape, whose leading `_:`
     * belongs to the [SPARQL] production itself (§2.11's bag rule).
     *
     * @see https://www.w3.org/TR/owl2-syntax/#Anonymous_Individuals
     */
    public static function castNodeID(mixed $value, array $context): string
    {
        $nodeID = $context[self::nodeID] ?? $value;
        if (!is_array($nodeID) && Hydration::isBlankNodeTerm($context)) {
            $nodeID = $context; // the term shape carries the bare label in 'value' (§2.11)
        }
        if (is_array($nodeID) && Hydration::isBlankNodeTerm($nodeID)) {
            return '_:' . $nodeID['value'];
        }
        $nodeID = Hydration::single($nodeID);
        if (is_string($nodeID) && $nodeID !== '') {
            return $nodeID;
        }

        throw new PropertyRequiredException(
            'Property $nodeID is required (§5.6.2: AnonymousIndividual := nodeID).'
        );
    }
}
