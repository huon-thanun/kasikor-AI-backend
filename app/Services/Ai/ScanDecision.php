<?php

namespace App\Services\Ai;

class ScanDecision
{
    public const STATUS_OK = 'ok';

    public const STATUS_LOW_CONFIDENCE = 'low_confidence';

    public const LOW_CONFIDENCE_MESSAGE_KM = 'មិនអាចកំណត់ជំងឺបានច្បាស់ សូមថតស្លឹកម្តងទៀតឲ្យជិត និងមានពន្លឺល្អ ឬសួរមន្ត្រីកសិកម្ម។';

    public function __construct(
        protected ?float $confidenceThreshold = null,
        protected ?float $cropMixMaxConfidence = null,
    ) {}

    /**
     * Decide whether Top-3 predictions represent a confident diagnosis or low_confidence.
     *
     * @param  list<PredictionItem>  $predictions
     * @return 'ok'|'low_confidence'
     */
    public function decide(array $predictions): string
    {
        if ($predictions === []) {
            return self::STATUS_LOW_CONFIDENCE;
        }

        $top = $predictions[0];
        $threshold = $this->confidenceThreshold ?? (float) config('ai.confidence_threshold', 0.60);
        $cropMixMax = $this->cropMixMaxConfidence ?? (float) config('ai.crop_mix_max_confidence', 0.85);

        if ($top->confidence < $threshold) {
            return self::STATUS_LOW_CONFIDENCE;
        }

        $topThree = array_slice($predictions, 0, 3);
        $distinctCrops = array_unique(array_map(
            static fn (PredictionItem $item): string => $item->cropKey(),
            $topThree
        ));

        if (count($distinctCrops) > 1 && $top->confidence < $cropMixMax) {
            return self::STATUS_LOW_CONFIDENCE;
        }

        return self::STATUS_OK;
    }
}
