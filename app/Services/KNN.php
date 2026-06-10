<?php

namespace App\Services;

class KNN
{
    private $trainingData = [];
    private $k = 3;
    private $mins = [];
    private $maxs = [];

    public function __construct($k = 3)
    {
        $this->k = $k;
    }

    public function train($data, $features)
    {
        $this->calculateBounds($data, $features);
        $this->trainingData = $this->normalizeData($data, $features);
    }

    private function calculateBounds($data, $features)
    {
        foreach ($features as $feature) {
            $values = array_column($data, $feature);
            $this->mins[$feature] = min($values);
            $this->maxs[$feature] = max($values);
        }
    }

    private function normalizeData($data, $features)
    {
        $normalized = [];
        foreach ($data as $item) {
            $newItem = $item;
            foreach ($features as $feature) {
                $range = $this->maxs[$feature] - $this->mins[$feature];
                $newItem[$feature] = $range == 0 ? 0 : ($item[$feature] - $this->mins[$feature]) / $range;
            }
            $normalized[] = $newItem;
        }
        return $normalized;
    }

    private function euclideanDistance($a, $b, $features)
    {
        $sum = 0;
        foreach ($features as $feature) {
            $sum += pow($a[$feature] - $b[$feature], 2);
        }
        return sqrt($sum);
    }

    public function predict($sample, $features)
    {
        // Normalize sample
        $normalizedSample = $sample;
        foreach ($features as $feature) {
            $range = $this->maxs[$feature] - $this->mins[$feature];
            $normalizedSample[$feature] = $range == 0 ? 0 : ($sample[$feature] - $this->mins[$feature]) / $range;
        }

        $distances = [];
        foreach ($this->trainingData as $trainItem) {
            $dist = $this->euclideanDistance($normalizedSample, $trainItem, $features);
            $distances[] = [
                'distance' => $dist,
                'label' => $trainItem['tepat_waktu']
            ];
        }

        // Sort by distance
        usort($distances, function ($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });

        // Take K nearest
        $neighbors = array_slice($distances, 0, $this->k);
        $labels = array_column($neighbors, 'label');
        $counts = array_count_values($labels);
        arsort($counts);

        return array_key_first($counts);
    }

    public function calculateAccuracy($testData, $features)
    {
        if (empty($testData)) return 0;

        $correct = 0;
        foreach ($testData as $item) {
            $prediction = $this->predict($item, $features);
            if ($prediction == $item['tepat_waktu']) {
                $correct++;
            }
        }

        return ($correct / count($testData)) * 100;
    }
}
