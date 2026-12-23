<?php

namespace Database\Seeders;

use App\Models\Disease;
use Illuminate\Database\Seeder;
use RuntimeException;

class DiseaseSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/classes.json');

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Disease classes file not found at [{$path}].");
        }

        $raw = file_get_contents($path);
        if (! is_string($raw)) {
            throw new RuntimeException("Unable to read disease classes file at [{$path}].");
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['classes']) || ! is_array($decoded['classes'])) {
            throw new RuntimeException("Invalid JSON format in [{$path}]: missing 'classes' array.");
        }

        foreach ($decoded['classes'] as $entry) {
            if (! is_array($entry) || ! isset($entry['label_key']) || ! is_string($entry['label_key'])) {
                continue;
            }

            $labelKey = trim($entry['label_key']);
            if ($labelKey === '' || ! str_contains($labelKey, '___')) {
                continue;
            }

            [$cropKey, $condition] = explode('___', $labelKey, 2);

            $cropNameEn = self::humanize($cropKey);
            $nameEn = self::humanize($condition);
            $isHealthy = strtolower(trim($condition)) === 'healthy';

            $existing = Disease::query()->where('label_key', $labelKey)->first();

            if ($existing !== null) {
                $existing->update([
                    'crop_key' => $cropKey,
                    'crop_name_en' => $cropNameEn,
                    'name' => "{$cropNameEn} - {$nameEn}",
                    'name_en' => $nameEn,
                    'is_healthy' => $isHealthy,
                ]);
            } else {
                Disease::create([
                    'label_key' => $labelKey,
                    'crop_key' => $cropKey,
                    'crop_name_en' => $cropNameEn,
                    'name' => "{$cropNameEn} - {$nameEn}",
                    'name_en' => $nameEn,
                    'name_km' => null,
                    'is_healthy' => $isHealthy,
                    'description_km' => null,
                    'symptoms_km' => null,
                    'care_guide_km' => null,
                    'status' => 'active',
                    'is_published' => false,
                ]);
            }
        }
    }

    protected static function humanize(string $value): string
    {
        $spaced = str_replace('_', ' ', $value);
        $collapsed = preg_replace('/\s+/', ' ', $spaced);

        return trim(is_string($collapsed) ? $collapsed : $spaced);
    }
}
