<?php

declare(strict_types=1);

use DigitalTunnel\JeelPay\ValueObjects\Student;

it('serialises a student matching the documented schema', function () {
    $student = Student::make(
        name: 'Nasser Al-jbreen',
        nationalId: '2098765432',
        entityId: 'school-uuid',
        educationalYearId: 'year-uuid',
        cost: 8500.0,
        referenceId: 'student_grade5_001',
    );

    expect($student->toArray())->toBe([
        'name' => 'Nasser Al-jbreen',
        'national_id' => '2098765432',
        'entity_id' => 'school-uuid',
        'educational_year_id' => 'year-uuid',
        'cost' => 8500.0,
        'reference_id' => 'student_grade5_001',
    ]);
});

it('rejects an invalid student national id', function () {
    Student::make('A', '1234', 'e', 'y', 100.0);
})->throws(InvalidArgumentException::class, 'national_id');

it('emits the optional risk-context fields when provided', function () {
    $student = Student::make(
        name: 'Sara',
        nationalId: '2098765432',
        entityId: 'school-uuid',
        educationalYearId: 'year-uuid',
        cost: 5000.0,
        grade: 'Grade 5',
        previousCosts: 1500.0,
        isCurrentlyEnrolled: true,
    );

    $data = $student->toArray();

    expect($data['grade'])->toBe('Grade 5')
        ->and($data['previous_costs'])->toBe(1500.0)
        ->and($data['is_currently_enrolled'])->toBe(true);
});

it('omits the optional risk-context fields when not set', function () {
    $student = Student::make('A', '2098765432', 'e', 'y', 100.0);

    $data = $student->toArray();

    expect($data)->not->toHaveKey('grade')
        ->and($data)->not->toHaveKey('previous_costs')
        ->and($data)->not->toHaveKey('is_currently_enrolled');
});

it('preserves an explicit is_currently_enrolled=false (no false-positive omission)', function () {
    $student = Student::make('A', '2098765432', 'e', 'y', 100.0, isCurrentlyEnrolled: false);

    expect($student->toArray()['is_currently_enrolled'])->toBe(false);
});

it('rejects negative previous_costs', function () {
    Student::make('A', '2098765432', 'e', 'y', 100.0, previousCosts: -50.0);
})->throws(InvalidArgumentException::class, 'previous_costs');
