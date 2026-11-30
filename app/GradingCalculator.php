<?php

namespace App;

use InvalidArgumentException;

class GradingCalculator
{
    /**
     * @param  list<array{weight: int|float, activities: list<array{maximum: int|float, score: int|float|null, allow_negative?: bool, include_in_raw?: bool, include_in_maximum?: bool}>}>  $components
     * @return array{components: list<array{raw: float, maximum: float, weighted: float, missing: bool}>, grade: float, status: 'Complete'|'INC', missing: bool}
     */
    public function period(array $components, float $base = 50.0): array
    {
        if ($components === []) {
            throw new InvalidArgumentException('A grading period must have at least one component.');
        }
        if (! is_finite($base) || $base < 0 || $base > 100) {
            throw new InvalidArgumentException('The grading base must be between 0 and 100.');
        }

        $results = [];
        $weightedTotal = 0.0;
        $missing = false;

        foreach ($components as $component) {
            $weight = $this->number($component['weight'], 'Component weight');
            if ($weight < 0 || $component['activities'] === []) {
                throw new InvalidArgumentException('A component must have a nonnegative weight and at least one activity.');
            }

            $raw = 0.0;
            $maximum = 0.0;
            $componentMissing = false;

            foreach ($component['activities'] as $activity) {
                $activityMaximum = $this->number($activity['maximum'], 'Activity maximum');
                if ($activityMaximum <= 0) {
                    throw new InvalidArgumentException('Activity maximum must be greater than zero.');
                }

                if ($activity['include_in_maximum'] ?? true) {
                    $maximum += $activityMaximum;
                }

                if ($activity['score'] === null) {
                    $componentMissing = true;
                    $missing = true;
                    $score = 0.0;
                } else {
                    $score = $this->number($activity['score'], 'Activity score');
                }

                if ($score > $activityMaximum || ($score < 0 && ! ($activity['allow_negative'] ?? false))) {
                    throw new InvalidArgumentException('Activity score is outside the permitted range.');
                }

                if ($activity['include_in_raw'] ?? true) {
                    $raw += $score;
                }
            }

            if ($maximum <= 0) {
                throw new InvalidArgumentException('A component must have a positive included maximum.');
            }

            $weighted = $raw / $maximum * $weight;
            $results[] = ['raw' => $raw, 'maximum' => $maximum, 'weighted' => $weighted, 'missing' => $componentMissing];
            $weightedTotal += $weighted;
        }

        return [
            'components' => $results,
            'grade' => $weightedTotal / 2 + $base,
            'status' => $missing ? 'INC' : 'Complete',
            'missing' => $missing,
        ];
    }

    /**
     * @return array{grade: float|null, remark: 'INC'|'IP'|'Failed'|'Passed'}
     */
    public function overall(?float $midterm, ?float $finalPeriod): array
    {
        if (($midterm !== null && ! is_finite($midterm)) || ($finalPeriod !== null && ! is_finite($finalPeriod))) {
            throw new InvalidArgumentException('Period grades must be finite.');
        }

        if ($midterm === null || $finalPeriod === null) {
            return ['grade' => null, 'remark' => 'INC'];
        }

        $grade = ($midterm + $finalPeriod) / 2;

        return [
            'grade' => $grade,
            'remark' => $grade >= 74.5 ? 'Passed' : ($grade < 0 ? 'IP' : 'Failed'),
        ];
    }

    private function number(int|float $value, string $label): float
    {
        if (! is_finite((float) $value)) {
            throw new InvalidArgumentException("{$label} must be finite.");
        }

        return (float) $value;
    }
}
