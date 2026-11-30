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
            $ready = $period !== null && $period->gradingComponents->isNotEmpty()
                && $period->gradingComponents->every(fn ($component) => $component->assessmentActivities->isNotEmpty()
                    && $component->assessmentActivities->contains('include_in_maximum', true));

            if (! $ready) {
                $components = [];
                foreach ($period?->gradingComponents ?? [] as $component) {
                    $components[$component->id] = ['raw' => null, 'maximum' => null, 'weighted' => null];
                }
                $results[$name] = ['status' => 'Not configured', 'grade' => null, 'components' => $components];

                continue;
            }

            $components = $period->gradingComponents->map(fn ($component) => [
                'weight' => (float) $component->weight,
                'activities' => $component->assessmentActivities->map(function ($activity) use ($scores): array {
                    $value = $scores->get($activity->id)?->value;

                    return [
                        'maximum' => (float) $activity->maximum,
                        'score' => $value === null ? null : (float) $value,
                        'allow_negative' => $activity->allow_negative,
                        'include_in_raw' => $activity->include_in_raw,
                        'include_in_maximum' => $activity->include_in_maximum,
                    ];
                })->all(),
            ])->all();
            $computed = $this->calculator->period($components, $base);
            $componentResults = [];
            foreach ($period->gradingComponents->values() as $index => $component) {
                $componentResults[$component->id] = $computed['components'][$index];
            }
            $results[$name] = ['status' => $computed['status'], 'grade' => $computed['grade'], 'components' => $componentResults];
        }

        $overall = $results[GradingPeriod::MIDTERM]['status'] === 'Not configured' || $results[GradingPeriod::FINAL]['status'] === 'Not configured'
            ? ['grade' => null, 'remark' => 'Not configured']
            : $this->calculator->overall($results[GradingPeriod::MIDTERM]['grade'], $results[GradingPeriod::FINAL]['grade']);

        return ['periods' => $results, 'overall' => $overall];
    }
}
