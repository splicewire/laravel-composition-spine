<?php

use Schemastud\DataSchemas\Generators\Generator;
use Spatie\LaravelData\Data;
use Splicewire\Composition\Attributes\Beat;
use Splicewire\Composition\Attributes\BeatKind;
use Splicewire\Composition\Attributes\Groundedness;
use Splicewire\Composition\GenerationAttributesStrategy;
use Splicewire\Composition\KeywordVocabulary;
use Splicewire\Composition\Vocabulary\GrammarVocabulary;

/**
 * ai-maturity-angle 32 (ticket 06 ruling 5) — `#[Groundedness]` projects a groundedness threshold to
 * the `x-splice-groundedness` keyword through the shared bindings: always a `{min}` object, with
 * `check` when a check capability is named, so the emitted value is exactly the described shape. The engine reads the keyword onto its Beat.
 */
#[Beat(BeatKind::Expandable)]
#[Groundedness(0.6)]
class ClassGroundednessFixture extends Data
{
    public function __construct(
        public string $body = '',
    ) {}
}

#[Beat(BeatKind::Expandable)]
#[Groundedness(0.4, check: 'composition.check.strict')]
class NamedCheckGroundednessFixture extends Data
{
    public function __construct(
        public string $body = '',
    ) {}
}

class PropertyGroundednessFixture extends Data
{
    public function __construct(
        #[Beat(BeatKind::Expandable)]
        #[Groundedness(0.5)]
        public array $sections = [],
    ) {}
}

it('projects a class-level threshold as a {min} object', function () {
    $vocab = KeywordVocabulary::shared();
    $keywords = GenerationAttributesStrategy::classKeywords(new ReflectionClass(ClassGroundednessFixture::class));

    expect($keywords[$vocab->groundedness()])->toBe(['min' => 0.6]);
});

it('projects the {min, check} object form when a check is named', function () {
    $vocab = KeywordVocabulary::shared();
    $keywords = GenerationAttributesStrategy::classKeywords(new ReflectionClass(NamedCheckGroundednessFixture::class));

    expect($keywords[$vocab->groundedness()])->toBe(['min' => 0.4, 'check' => 'composition.check.strict']);
});

it('projects a property-level threshold onto the field schema', function () {
    $vocab = KeywordVocabulary::shared();
    $schema = app(Generator::class)->generate(new ReflectionClass(PropertyGroundednessFixture::class));

    expect($schema['properties']['sections'][$vocab->groundedness()])->toBe(['min' => 0.5]);
});

it('rejects a threshold outside 0 to 1', function () {
    new Groundedness(1.5);
})->throws(InvalidArgumentException::class);

it('rejects a non-finite threshold', function (float $min) {
    // PHP compares NAN false both ways, so a bounds test alone would accept it.
    new Groundedness($min);
})->with(['NAN' => [NAN], 'INF' => [INF], '-INF' => [-INF]])
    ->throws(InvalidArgumentException::class, 'Groundedness min must be');

it('names the keyword through the vocabulary (prefix-agnostic)', function () {
    expect((new KeywordVocabulary('splice'))->groundedness())->toBe('x-splice-groundedness')
        ->and((new KeywordVocabulary('alt'))->groundedness())->toBe('x-alt-groundedness')
        ->and(KeywordVocabulary::shared()->engineKeywords())->toHaveKey('groundedness');
});

it('is described by the grammar vocabulary as the {min, check?} object it emits', function () {
    $vocabulary = new GrammarVocabulary(new KeywordVocabulary('splice'));
    $described = $vocabulary->toJsonSchema()['properties']['x-splice-groundedness'];

    expect($described['type'])->toBe('object')
        ->and($described['properties'])->toBe(['min' => ['type' => 'number'], 'check' => ['type' => 'string']])
        ->and($described['required'])->toBe(['min'])
        ->and($described)->not->toHaveKey('oneOf');

    $typescript = $vocabulary->toTypeScript();

    expect($typescript)->toContain("export interface GroundednessThreshold {\n  min: number;\n  check?: string;\n}")
        ->and($typescript)->toContain("'x-splice-groundedness'?: GroundednessThreshold;");
});
