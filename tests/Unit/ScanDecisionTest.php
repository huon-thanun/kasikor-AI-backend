<?php

use App\Services\Ai\PredictionItem;
use App\Services\Ai\ScanDecision;

test('returns ok when top confidence meets threshold and crops are consistent', function () {
    $decision = new ScanDecision(confidenceThreshold: 0.60, cropMixMaxConfidence: 0.85);

    $status = $decision->decide([
        new PredictionItem('Tomato___Bacterial_spot', 0.72),
        new PredictionItem('Tomato___Septoria_leaf_spot', 0.21),
        new PredictionItem('Tomato___Early_blight', 0.05),
    ]);

    expect($status)->toBe(ScanDecision::STATUS_OK);
});

test('returns low_confidence when top confidence is below threshold', function () {
    $decision = new ScanDecision(confidenceThreshold: 0.60, cropMixMaxConfidence: 0.85);

    $status = $decision->decide([
        new PredictionItem('Tomato___Bacterial_spot', 0.54),
        new PredictionItem('Tomato___Septoria_leaf_spot', 0.30),
        new PredictionItem('Tomato___Early_blight', 0.10),
    ]);

    expect($status)->toBe(ScanDecision::STATUS_LOW_CONFIDENCE);
});

test('returns low_confidence when top3 has mixed crops and top confidence is below crop mix max', function () {
    $decision = new ScanDecision(confidenceThreshold: 0.60, cropMixMaxConfidence: 0.85);

    $status = $decision->decide([
        new PredictionItem('Tomato___Bacterial_spot', 0.7118),
        new PredictionItem('Tomato___Septoria_leaf_spot', 0.2652),
        new PredictionItem('Pepper,_bell___Bacterial_spot', 0.0044),
    ]);

    expect($status)->toBe(ScanDecision::STATUS_LOW_CONFIDENCE);
});

test('returns ok when top3 has mixed crops but top confidence meets or exceeds crop mix max', function () {
    $decision = new ScanDecision(confidenceThreshold: 0.60, cropMixMaxConfidence: 0.85);

    $status = $decision->decide([
        new PredictionItem('Tomato___Bacterial_spot', 0.88),
        new PredictionItem('Tomato___Septoria_leaf_spot', 0.09),
        new PredictionItem('Pepper,_bell___Bacterial_spot', 0.01),
    ]);

    expect($status)->toBe(ScanDecision::STATUS_OK);
});
