<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\ValueObjects;

use InvalidArgumentException;

final readonly class Student
{
    public function __construct(
        public string $name,
        public string $nationalId,
        public string $entityId,
        public string $educationalYearId,
        public float $cost,
        public ?string $referenceId = null,
        public ?string $grade = null,
        public ?float $previousCosts = null,
        public ?bool $isCurrentlyEnrolled = null,
    ) {
        $this->validate();
    }

    /**
     * Convenience factory. The optional named args mirror the fields JeelPay's
     * risk model uses on top of the bare-minimum schooling payload — they were
     * production-validated in the SSR project and let JeelPay approve more
     * applicants without manual review.
     */
    public static function make(
        string $name,
        string $nationalId,
        string $entityId,
        string $educationalYearId,
        float $cost,
        ?string $referenceId = null,
        ?string $grade = null,
        ?float $previousCosts = null,
        ?bool $isCurrentlyEnrolled = null,
    ): self {
        return new self(
            $name,
            $nationalId,
            $entityId,
            $educationalYearId,
            $cost,
            $referenceId,
            $grade,
            $previousCosts,
            $isCurrentlyEnrolled,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'name' => $this->name,
            'national_id' => $this->nationalId,
            'entity_id' => $this->entityId,
            'educational_year_id' => $this->educationalYearId,
            'cost' => (float) number_format($this->cost, 2, '.', ''),
        ];

        if ($this->referenceId !== null && $this->referenceId !== '') {
            $data['reference_id'] = $this->referenceId;
        }

        if ($this->grade !== null && $this->grade !== '') {
            $data['grade'] = $this->grade;
        }

        if ($this->previousCosts !== null) {
            $data['previous_costs'] = (float) number_format($this->previousCosts, 2, '.', '');
        }

        if ($this->isCurrentlyEnrolled !== null) {
            $data['is_currently_enrolled'] = $this->isCurrentlyEnrolled;
        }

        return $data;
    }

    private function validate(): void
    {
        if ($this->name === '' || mb_strlen($this->name) > 255) {
            throw new InvalidArgumentException('Student name must be 1-255 characters.');
        }

        if (! preg_match('/^[12][0-9]{9}$/', $this->nationalId)) {
            throw new InvalidArgumentException('Student national_id must be 10 digits starting with 1 or 2.');
        }

        if ($this->cost < 0) {
            throw new InvalidArgumentException('Student cost must be non-negative.');
        }

        if ($this->previousCosts !== null && $this->previousCosts < 0) {
            throw new InvalidArgumentException('Student previous_costs must be non-negative.');
        }
    }
}
