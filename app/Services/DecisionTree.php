<?php

namespace App\Services;

class DecisionTree
{
    private $tree;
    private $accuracy = 0;

    public function train($data, $features)
    {
        $this->tree = $this->buildTree($data, $features);
    }

    private function buildTree($data, $features)
    {
        $labels = array_column($data, 'tepat_waktu');

        // If all labels are the same, return that label
        if (count(array_unique($labels)) === 1) {
            return $labels[0];
        }

        // If no features left, return the majority label
        if (empty($features)) {
            return $this->majorityLabel($labels);
        }

        $bestFeature = $this->chooseBestFeature($data, $features);
        $tree = ['feature' => $bestFeature, 'branches' => []];

        $featureValues = array_unique(array_column($data, $bestFeature));
        $remainingFeatures = array_diff($features, [$bestFeature]);

        foreach ($featureValues as $value) {
            $subset = array_filter($data, function ($item) use ($bestFeature, $value) {
                return $item[$bestFeature] == $value;
            });

            if (empty($subset)) {
                $tree['branches'][$value] = $this->majorityLabel($labels);
            } else {
                $tree['branches'][$value] = $this->buildTree($subset, $remainingFeatures);
            }
        }

        return $tree;
    }

    private function entropy($labels)
    {
        $counts = array_count_values($labels);
        $entropy = 0;
        $total = count($labels);

        foreach ($counts as $count) {
            $p = $count / $total;
            $entropy -= $p * log($p, 2);
        }

        return $entropy;
    }

    private function informationGain($data, $feature)
    {
        $totalEntropy = $this->entropy(array_column($data, 'tepat_waktu'));
        $values = array_unique(array_column($data, $feature));
        $weightedEntropy = 0;
        $totalCount = count($data);

        foreach ($values as $value) {
            $subset = array_filter($data, function ($item) use ($feature, $value) {
                return $item[$feature] == $value;
            });
            $subsetLabels = array_column($subset, 'tepat_waktu');
            $weightedEntropy += (count($subset) / $totalCount) * $this->entropy($subsetLabels);
        }

        return $totalEntropy - $weightedEntropy;
    }

    private function chooseBestFeature($data, $features)
    {
        $bestGain = -1;
        $bestFeature = null;

        foreach ($features as $feature) {
            $gain = $this->informationGain($data, $feature);
            if ($gain > $bestGain) {
                $bestGain = $gain;
                $bestFeature = $feature;
            }
        }

        return $bestFeature;
    }

    private function majorityLabel($labels)
    {
        $counts = array_count_values($labels);
        arsort($counts);
        return array_key_first($counts);
    }

    public function predict($sample)
    {
        return $this->traverseTree($this->tree, $sample);
    }

    private function traverseTree($node, $sample)
    {
        if (!is_array($node)) {
            return $node;
        }

        $feature = $node['feature'];
        $value = $sample[$feature];

        if (isset($node['branches'][$value])) {
            return $this->traverseTree($node['branches'][$value], $sample);
        }

        // If value not found in branches, return majority label of this node (if available)
        // For simplicity, we can just return a default or the most frequent label in training
        return 'Tidak'; // Default fallback
    }

    public function calculateAccuracy($testData)
    {
        if (empty($testData)) return 0;

        $correct = 0;
        foreach ($testData as $item) {
            $prediction = $this->predict($item);
            if ($prediction == $item['tepat_waktu']) {
                $correct++;
            }
        }

        $this->accuracy = ($correct / count($testData)) * 100;
        return $this->accuracy;
    }
}
