<?php

namespace Splicewire\Composition\Attributes;

use Attribute;

/**
 * Declares a groundedness threshold on a Beat (ai-maturity-angle 06 rulings 3-6): after the beat
 * is expanded, the engine scores its block with a `composition.check` capability and, when the
 * score is below `min` and the node is not approved, holds the node for review and withholds its
 * children — the same hold `#[Pause]` declares, given by a score instead of unconditionally.
 *
 * Projected to the `x-splice-groundedness` keyword (provisional name) by
 * {@see \Splicewire\Composition\GenerationAttributesStrategy}; stripped by `forLlmStrict` like
 * every other `x-*`. The engine reads the keyword, never this attribute.
 *
 *  - `#[Groundedness(0.5)]` → `{min: 0.5}`: the engine's default check.
 *  - `#[Groundedness(0.5, check: 'composition.check.strict')]` → `{min, check}`, naming the check.
 *
 * The emitted value is always an object, so the grammar vocabulary (which reflects this constructor
 * as an object keyword) describes exactly what is emitted. The engine also accepts a bare number.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS)]
class Groundedness
{
    public function __construct(
        public float $min,
        public ?string $check = null,
    ) {
        // NAN compares false both ways, so the bounds test alone would accept it.
        if (! is_finite($min) || $min < 0.0 || $min > 1.0) {
            throw new \InvalidArgumentException("Groundedness min must be between 0 and 1, got {$min}.");
        }
    }

    /**
     * The `x-splice-groundedness` value: `{min}`, plus `check` when one is named.
     *
     * @return array{min: float, check?: string}
     */
    public function keyword(): array
    {
        return $this->check === null
            ? ['min' => $this->min]
            : ['min' => $this->min, 'check' => $this->check];
    }
}
