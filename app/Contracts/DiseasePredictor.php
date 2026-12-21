<?php

namespace App\Contracts;

use App\Services\AI\PredictionResult;

interface DiseasePredictor
{
    public function predict(string $absoluteImagePath): PredictionResult;
}
