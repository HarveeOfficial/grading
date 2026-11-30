<?php

use App\GradingCalculator;

test('calculates the workbook example without rounding when an originally blank exam is entered as zero', function () {
    $calculator = new GradingCalculator;
    $midterm = $calculator->period([
        ['weight' => 30, 'activities' => [['maximum' => 70, 'score' => 36]]],
        ['weight' => 10, 'activities' => [['maximum' => 15, 'score' => 12]]],
        ['weight' => 15, 'activities' => [['maximum' => 20, 'score' => 20]]],
        ['weight' => 45, 'activities' => [['maximum' => 50, 'score' => 37]]],
    ]);
    $final = $calculator->period([
        ['weight' => 30, 'activities' => [['maximum' => 30, 'score' => 30]]],
        ['weight' => 10, 'activities' => [['maximum' => 6, 'score' => 3]]],
        ['weight' => 15, 'activities' => [['maximum' => 10, 'score' => 10]]],
        ['weight' => 45, 'activities' => [['maximum' => 100, 'score' => 0]]],
    ]);
    $overall = $calculator->overall($midterm['grade'], $final['grade']);

    expect($midterm['components'][0]['weighted'])->toEqualWithDelta(15.428571428571427, 0.000000000001)
        ->and($midterm['grade'])->toEqualWithDelta(85.864285714285714, 0.000000000001)
        ->and($final['grade'])->toEqualWithDelta(75.0, 0.000000000001)
        ->and($overall['grade'])->toEqualWithDelta(80.43214285714285, 0.000000000001)
        ->and($overall['remark'])->toBe('Passed');
});

test('calculates missing scores as zero and marks the result incomplete', function () {
    $calculator = new GradingCalculator;
    $period = $calculator->period([
        ['weight' => 30, 'activities' => [
            ['maximum' => 10, 'score' => 0],
            ['maximum' => 20, 'score' => null],
        ]],
    ]);
    $overall = $calculator->overall($period['grade'], 80);

    expect($period['components'][0])->toBe(['raw' => 0.0, 'maximum' => 30.0, 'weighted' => 0.0, 'missing' => true])
        ->and($period['grade'])->toBe(50.0)
        ->and($period['status'])->toBe('INC')
        ->and($period['missing'])->toBeTrue()
        ->and($overall)->toBe(['grade' => 65.0, 'remark' => 'Failed']);
});

test('sums multiple activities before weighting a complete component', function () {
    $result = (new GradingCalculator)->period([
        ['weight' => 30, 'activities' => [
            ['maximum' => 20, 'score' => 12],
            ['maximum' => 50, 'score' => 24],
        ]],
    ]);

    expect($result['components'][0]['raw'])->toBe(36.0)
        ->and($result['components'][0]['maximum'])->toBe(70.0)
        ->and($result['components'][0]['weighted'])->toEqualWithDelta(15.428571428571427, 0.000000000001)
        ->and($result['status'])->toBe('Complete');
});

test('uses the configured base with the weighted total divided by two', function () {
    $result = (new GradingCalculator)->period([
        ['weight' => 100, 'activities' => [['maximum' => 10, 'score' => 10]]],
    ], 60.5);

    expect($result['grade'])->toBe(110.5);
});

test('rejects invalid grading bases', function (float $base) {
    (new GradingCalculator)->period([
        ['weight' => 100, 'activities' => [['maximum' => 10, 'score' => 10]]],
    ], $base);
})->with([-1.0, 100.000001, INF, NAN])->throws(InvalidArgumentException::class);

test('uses the exact overall grade for remarks', function (float $grade, string $remark) {
    $result = (new GradingCalculator)->overall($grade, $grade);

    expect($result['remark'])->toBe($remark);
})->with([
    'passing threshold' => [74.5, 'Passed'],
    'just below passing' => [74.499999, 'Failed'],
    'zero' => [0.0, 'Failed'],
    'negative' => [-0.001, 'IP'],
]);

test('rejects invalid assessment configurations and scores', function (array $components) {
    (new GradingCalculator)->period($components);
})->with([
    'no components' => [[]],
    'no activities' => [[['weight' => 30, 'activities' => []]]],
    'zero maximum' => [[['weight' => 30, 'activities' => [['maximum' => 0, 'score' => null]]]]],
    'score above maximum' => [[['weight' => 30, 'activities' => [['maximum' => 10, 'score' => 11]]]]],
    'negative score without permission' => [[['weight' => 30, 'activities' => [['maximum' => 10, 'score' => -1]]]]],
    'negative weight' => [[['weight' => -1, 'activities' => [['maximum' => 10, 'score' => 1]]]]],
])->throws(InvalidArgumentException::class);

test('accepts a negative score when configured to allow it', function () {
    $result = (new GradingCalculator)->period([
        ['weight' => 10, 'activities' => [['maximum' => 10, 'score' => -1, 'allow_negative' => true]]],
    ]);

    expect($result['grade'])->toBe(49.5);
});

test('preserves independent raw score and maximum dependencies', function () {
    $result = (new GradingCalculator)->period([
        ['weight' => 10, 'activities' => [
            ['maximum' => 15, 'score' => 15],
            ['maximum' => 3, 'score' => 3, 'include_in_raw' => false],
        ]],
    ]);

    expect($result['components'][0]['raw'])->toBe(15.0)
        ->and($result['components'][0]['maximum'])->toBe(18.0)
        ->and($result['components'][0]['weighted'])->toEqualWithDelta(15 / 18 * 10, 0.000000000001)
        ->and($result['status'])->toBe('Complete');
});

test('marks excluded activities with missing scores incomplete while calculating their grade as zero', function () {
    $result = (new GradingCalculator)->period([
        ['weight' => 10, 'activities' => [
            ['maximum' => 15, 'score' => 15],
            ['maximum' => 3, 'score' => null, 'include_in_raw' => false],
        ]],
    ]);

    expect($result['status'])->toBe('INC')
        ->and($result['missing'])->toBeTrue()
        ->and($result['grade'])->toEqualWithDelta(50 + (15 / 18 * 10) / 2, 0.000000000001);
});

test('rejects a component with no included maximum', function () {
    (new GradingCalculator)->period([
        ['weight' => 10, 'activities' => [
            ['maximum' => 10, 'score' => 8, 'include_in_maximum' => false],
        ]],
    ]);
})->throws(InvalidArgumentException::class, 'positive included maximum');
