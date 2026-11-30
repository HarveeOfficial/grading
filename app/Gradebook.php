<?php

namespace App;

use App\Models\GradingPeriod;
use App\Models\StudentScore;
use Illuminate\Support\Collection;

class Gradebook
{
    public function __construct(private GradingCalculator $calculator) {}

    /**
     * @param  Collection<int, GradingPeriod>  $periods
     * @param  Collection<int, StudentScore>  $scores
     * @return array{periods: array, overall: array}
     */
    public function calculate(Collection $periods, Collection $scores, float $base): array
    {
        $scores = $scores->keyBy('assessment_activity_id');
        $results = [];
        foreach ([GradingPeriod::MIDTERM, GradingPeriod::FINAL] as $name) {
            $period = $periods->firstWhere('name', $name);
            $components = [];
            $configured = $period !== null && $period->gradingComponents->isNotEmpty();
            $complete = true;
            $missing = false;
            $calculable = true;
            $weightedTotal = 0.0;

            foreach ($period?->gradingComponents ?? [] as $component) {
                $activities = $component->assessmentActivities->map(function ($activity) use ($scores): array {
                    $value = $scores->get($activity->id)?->value;

                    return [
                        'maximum' => (float) $activity->maximum,
                        'score' => $value === null ? null : (float) $value,
                        'allow_negative' => $activity->allow_negative,
                        'include_in_raw' => $activity->include_in_raw,
                        'include_in_maximum' => $activity->include_in_maximum,
                    ];
                })->all();

                if ($activities === [] || ! $component->assessmentActivities->contains('include_in_maximum', true)) {
                    $configured = false;
                    $complete = false;
                    $calculable = false;
                    $components[$component->id] = ['raw' => null, 'maximum' => null, 'weighted' => null, 'missing' => false];

                    continue;
                }

                $computed = $this->calculator->period([[
                    'weight' => (float) $component->weight,
                    'activities' => $activities,
                ]], $base);
                $componentResult = $computed['components'][0];
                $components[$component->id] = $componentResult;
                if ($componentResult['missing']) {
                    $complete = false;
                    $missing = true;
                }
                $weightedTotal += $componentResult['weighted'];
            }

            $results[$name] = [
                'status' => ! $configured ? 'Not configured' : ($complete ? 'Complete' : 'INC'),
                'grade' => $configured && $calculable ? $weightedTotal / 2 + $base : null,
                'missing' => $missing,
                'components' => $components,
            ];
        }

        $overall = $results[GradingPeriod::MIDTERM]['status'] === 'Not configured' || $results[GradingPeriod::FINAL]['status'] === 'Not configured'
            ? ['grade' => null, 'remark' => 'Not configured']
            : $this->calculator->overall($results[GradingPeriod::MIDTERM]['grade'], $results[GradingPeriod::FINAL]['grade']);
        $overall['missing'] = $results[GradingPeriod::MIDTERM]['missing'] || $results[GradingPeriod::FINAL]['missing'];

        return ['periods' => $results, 'overall' => $overall];
    }
}
