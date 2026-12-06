<?php

namespace Splicewire\Composition\Steering;

/**
 * Folds declared contributions into the set that survives, by one rule:
 *
 *   **Contributions layer across axes and override within an axis. Declaration order is precedence.**
 *
 * That is the whole mechanism. It is medium-agnostic because it never opens a payload — one knob,
 * what the axis is, decides everything. Music buckets by a render axis, so an album's house mood and
 * a song's mood collide and the song (declared first) wins. Prose buckets by the angle's own
 * identity, so nothing ever collides and the same rule reads as pure layering.
 *
 * The generic tier was extracted FROM the music side, which has the richer algebra and the spike
 * mileage behind it; text is the degenerate case. Not the other way round.
 *
 * **Unregistered axes are reported, never refused.** When a {@see SteeringAxisCatalog} is in hand
 * (passed in, or bound in the container), every axis the contributions name that the catalog does not
 * declare is listed on {@see ResolvedSteering::unregisteredAxes()}. The fold itself is unchanged by
 * it: refusing belongs to the Profile store, at write, and prose's unsegmented angle identities are in
 * no catalog on purpose.
 */
final class SteeringResolver
{
    public function __construct(private ?SteeringAxisCatalog $catalog = null) {}

    /**
     * @param  iterable<SteeringContribution>  $contributions  ordered, most-specific first
     */
    public function resolve(iterable $contributions): ResolvedSteering
    {
        $survivors = [];
        $named = [];

        foreach ($contributions as $contribution) {
            $named[$contribution->axis] = true;

            // First declaration on an axis wins; later ones are the override that never fires when
            // axis and identity are the same thing.
            if (isset($survivors[$contribution->axis])) {
                continue;
            }

            $survivors[$contribution->axis] = $contribution;
        }

        $catalog = $this->catalog ?? self::boundCatalog();

        $unregistered = $catalog === null
            ? null
            : array_values(array_filter(array_keys($named), fn (string $axis) => ! $catalog->has($axis)));

        return new ResolvedSteering(array_values($survivors), unregistered: $unregistered);
    }

    /**
     * The container's catalog, when one is bound. Callers construct this class with `new`, so the
     * binding is looked up here rather than injected; no container, or no binding, means no report.
     */
    private static function boundCatalog(): ?SteeringAxisCatalog
    {
        if (! class_exists(\Illuminate\Container\Container::class)) {
            return null;
        }

        $container = \Illuminate\Container\Container::getInstance();

        if (! $container->bound(SteeringAxisCatalog::class)) {
            return null;
        }

        $catalog = $container->make(SteeringAxisCatalog::class);

        return $catalog instanceof SteeringAxisCatalog ? $catalog : null;
    }
}
