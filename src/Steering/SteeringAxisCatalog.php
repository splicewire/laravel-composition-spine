<?php

namespace Splicewire\Composition\Steering;

/**
 * The declared steering axes, as the spine is allowed to see them: a lookup and nothing else.
 *
 * Axes are medium-namespaced dotted keys (`image.palette`, `music.mood`), and the registry that holds
 * them is a popcorn `Registry` that lives OUTSIDE this package (laravel-satellite-composition). The
 * spine requires no popcorn: it states the two questions its resolver asks and lets whoever owns the
 * registry answer them. Binding an implementation in the container is what turns reporting on; with
 * nothing bound, {@see SteeringResolver} folds exactly as it always has and reports nothing.
 *
 * The resolver only REPORTS what this catalog does not know. Refusing is a write-time act, done where
 * a Profile is stored, because the resolver also serves prose, whose angles bucket by their own
 * unsegmented identity and are, by design, in no catalog.
 */
interface SteeringAxisCatalog
{
    /** Whether `$axis` is a declared axis, matched exactly (a medium on its own is not an axis). */
    public function has(string $axis): bool;

    /** The declaration for `$axis`, or null when it is not declared. */
    public function entry(string $axis): ?SteeringAxis;
}
