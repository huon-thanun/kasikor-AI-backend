<?php

namespace App\Services\Ai;

interface DiseasePredictor
{
    public function predict(string $absoluteImagePath): PredictionResult;
}
