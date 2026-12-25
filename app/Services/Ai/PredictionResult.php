<?php

namespace App\Services\Ai;

readonly class PredictionResult
{
    /**
     * @param  list<PredictionItem>  $predictions
     */
    public function __construct(
        public string $modelVersion,
        public array $predictions,
        public int $latencyMs,
    ) {}

    public function top(): ?PredictionItem
    {
        return $this->predictions[0] ?? null;
    }

    /**
     * @return list<array{label_key: string, confidence: float}>
     */
    public function predictionsToArray(): array
    {
        return array_map(
            static fn (PredictionItem $item): array => $item->toArray(),
            $this->predictions
        );
    }
}
