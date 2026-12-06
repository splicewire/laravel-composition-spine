<?php

namespace Splicewire\Composition\Steering;

/**
 * One declared steering axis: what its payload looks like and how its survivors merge.
 *
 * The resolver never opens a payload, and still doesn't. Both fields are NAMES the medium acts on:
 * `payloadSchema` is the `$id` an editor or validator looks the payload's shape up by, and `merge`
 * names the rule the medium's own façade applies to the survivors on this axis (music unions verbatim
 * cue lines; image joins prompt text and collects negatives apart). Neither is interpreted here.
 */
final class SteeringAxis
{
    /**
     * @param  string  $axis  the full dotted key, `<medium>.<axis>` (e.g. `image.palette`)
     * @param  string  $payloadSchema  the `$id` of the JSON Schema the axis's payload conforms to
     * @param  string  $merge  the name of the medium-owned rule that merges this axis's survivors
     * @param  string|null  $description  what the axis steers, for people choosing one
     */
    public function __construct(
        public readonly string $axis,
        public readonly string $payloadSchema,
        public readonly string $merge,
        public readonly ?string $description = null,
    ) {}

    /** The first key segment: `image` for `image.palette`. */
    public function medium(): string
    {
        return explode('.', $this->axis, 2)[0];
    }
}
