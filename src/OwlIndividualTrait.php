<?php

declare(strict_types=1);

namespace Zerotoprod\Owl2;

/**
 * Implements {@see OwlIndividualInterface} for a generated individual class: a singleton holding its
 * {@see OwlIndividual}, which the class sets in its constructor.
 *
 * The using class declares `private function __construct()` and assigns `$this->owl`; `instance()` returns the
 * one shared object, so `===` holds between two lookups of the same individual.
 */
trait OwlIndividualTrait
{
    private static ?self $instance = null;

    private readonly OwlIndividual $owl;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function owl(): OwlIndividual
    {
        return $this->owl;
    }

    public function iri(): string
    {
        return $this->owl->iri;
    }

    public function label(): string
    {
        return $this->owl->label;
    }

    public function definition(): ?string
    {
        return $this->owl->definition;
    }

    public function annotations(): array
    {
        return $this->owl->annotations;
    }

    public function inherited(): array
    {
        return $this->owl->inherited;
    }
}
