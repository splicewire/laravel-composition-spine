<?php

namespace Splicewire\Composition\NodeActions\Takes;

use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

#[Title('Node takes')]
class NodeTakeCollectionData extends Data
{
    /** @param list<NodeTakeData> $data */
    public function __construct(#[DataCollectionOf(NodeTakeData::class)] public array $data) {}
}
