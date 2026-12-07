<?php

namespace Splicewire\Composition;

use Splicewire\Composition\Vocabulary\GrammarVocabulary;

/**
 * The single chokepoint for this engine's schema keywords. Both the emit side (schema generation /
 * grammar) and every read site (the interpreter's grammar walk, prose discipline) route through one
 * instance, so a keyword name is defined in exactly one place.
 *
 * Two tiers, one rule:
 *  - ENGINE-PRIVATE keywords are namespaced `x-{prefix}-*`. The current composition prefix is the
 *    seam TIER `splice` (composition-spine is a `splicewire/*` paid engine), emitting `x-splice-*`;
 *    legacy prefixes (`swc`, and the bare empty prefix) still READ via {@see detectPrefix()}. The
 *    prefix keeps these keywords out of the shared OpenAPI `x-` commons; it is config-driven, so a
 *    host may override it, and it falls out per-engine because each engine ships its own spine-data.
 *  - BASE/STANDARD vocabulary (`@id`, `x-dereference`) is NOT prefixed — like JSON Schema's `$ref` it is
 *    base-owned (canonical home: the `rushing/laravel-json-reference` leaf) and means the same thing
 *    across every engine. A cross-engine handle only works if the keyword carrying it is unprefixed.
 */
class KeywordVocabulary
{
    /**
     * Accessors that name a base/standard keyword this vocabulary references but does NOT own — unprefixed,
     * cross-engine, canonical home the `laravel-json-reference` leaf. Excluded from {@see engineKeywords()}.
     */
    private const BaseAccessors = ['dereference'];

    public function __construct(public string $prefix = 'splice') {}

    /**
     * The shared, config-driven vocabulary: the container singleton when one is bound (so every emit and
     * read site agrees on the prefix), else a default-prefix instance for bare unit contexts.
     */
    public static function shared(): self
    {
        if (function_exists('app')) {
            try {
                if (app()->bound(self::class)) {
                    return app(self::class);
                }
            } catch (\Throwable) {
                // No container reachable — fall through to the default prefix.
            }
        }

        return new self;
    }

    /**
     * The vocabulary that AUTHORED a persisted schema, detected from its own keyword keys. A stored antenna
     * schema is only interpretable by the vocab that wrote it — keyword prefixes change over time (a legacy
     * schema carries bare `x-beat` or legacy `x-swc-beat`, a current one `x-splice-beat`), so re-derivation (regenerate / refine)
     * must read a schema through its OWN prefix, not the reader's active one. Falls back to {@see shared()}
     * when no engine keyword is present (nothing to detect).
     *
     * @param  array<string, mixed>  $schema  a collapsed JSON Schema carrying `x-*` keywords
     */
    public static function forSchema(array $schema): self
    {
        $prefix = self::detectPrefix($schema);

        return $prefix === null ? self::shared() : new self($prefix);
    }

    /**
     * The keyword prefix a schema was authored with, found by scanning (recursively) for its `beat`
     * keyword: bare `x-beat` → the legacy empty prefix (`''`); `x-{prefix}-beat` → `{prefix}` (current
     * `x-splice-beat` → `splice`, legacy `x-swc-beat` → `swc`). Returns null when no beat keyword is present.
     *
     * @param  array<string, mixed>  $schema
     */
    private static function detectPrefix(array $schema): ?string
    {
        foreach ($schema as $key => $value) {
            if (is_string($key)) {
                if ($key === 'x-beat') {
                    return '';
                }
                if (preg_match('/^x-(.+)-beat$/', $key, $m) === 1) {
                    return $m[1];
                }
            }

            if (is_array($value)) {
                $nested = self::detectPrefix($value);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    public function beat(): string
    {
        return $this->engine('beat');
    }

    public function cache(): string
    {
        return $this->engine('cache');
    }

    public function generate(): string
    {
        return $this->engine('generate');
    }

    public function ground(): string
    {
        return $this->engine('ground');
    }

    public function grounding(): string
    {
        return $this->engine('grounding');
    }

    public function groundedness(): string
    {
        return $this->engine('groundedness');
    }

    public function maxDepth(): string
    {
        return $this->engine('max-depth');
    }

    public function pause(): string
    {
        return $this->engine('pause');
    }

    public function polish(): string
    {
        return $this->engine('polish');
    }

    public function prose(): string
    {
        return $this->engine('prose');
    }

    public function proseNote(): string
    {
        return $this->engine('prose-note');
    }

    public function repeat(): string
    {
        return $this->engine('repeat');
    }

    /**
     * The reserved, UNPREFIXED dereference dispatch keyword (base/standard vocabulary). Named here so the
     * read-side verb has a home from day one; its handler dispatch is wired by the dereference-seam issue.
     */
    public function dereference(): string
    {
        return 'x-dereference';
    }

    /**
     * Every keyword this vocabulary names, as `accessor => keyword string`
     * (e.g. `'beat' => 'x-splice-beat'`, `'dereference' => 'x-dereference'`).
     *
     * Derived by reflecting the public, no-argument, string-returning accessors on this
     * class — the accessors ARE the source of truth, so a newly added keyword accessor
     * joins the vocabulary automatically with no second hand-maintained list to drift.
     * Both the describer ({@see GrammarVocabulary})
     * and its coverage guard consume this, so every named keyword must be described.
     *
     * @return array<string, string>
     */
    public function keywords(): array
    {
        $out = [];

        foreach ((new \ReflectionClass($this))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->getNumberOfParameters() > 0) {
                continue;
            }

            $type = $method->getReturnType();
            if ($type instanceof \ReflectionNamedType && $type->getName() === 'string') {
                $out[$method->getName()] = $method->invoke($this);
            }
        }

        ksort($out);

        return $out;
    }

    /**
     * The engine-private keywords this vocabulary OWNS — {@see keywords()} minus the base/standard keywords
     * it merely references (canonical home: the `laravel-json-reference` leaf). This is the set a composition
     * describer must cover; the base keywords carry their description elsewhere and are unioned into any
     * export at the composition point.
     *
     * @return array<string, string>
     */
    public function engineKeywords(): array
    {
        $out = $this->keywords();

        foreach (self::BaseAccessors as $accessor) {
            unset($out[$accessor]);
        }

        return $out;
    }

    private function engine(string $name): string
    {
        return $this->prefix === ''
            ? "x-{$name}"
            : "x-{$this->prefix}-{$name}";
    }
}
