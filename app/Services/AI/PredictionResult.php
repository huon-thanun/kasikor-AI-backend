<?php

namespace App\Services\AI;

readonly class PredictionResult
{
    /**
     * @param  list<PredictionItem>  $top3
     */
    public function __construct(
        public array $top3,
        public string $modelVersion,
    ) {}

    public function topLabel(): ?string
    {
        return $this->top3[0]->labelKey ?? null;
    }

    public function topConfidence(): float
    {
        return $this->top3[0]->confidence ?? 0.0;
    }

    /**
     * @return list<array{label_key: string, confidence: float}>
     */
    public function top3ToArray(): array
    {
        return array_map(
            static fn (PredictionItem $item): array => $item->toArray(),
            $this->top3
        );
    }
}
