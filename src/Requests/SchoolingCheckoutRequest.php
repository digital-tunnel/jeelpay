<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Requests;

use DigitalTunnel\JeelPay\ValueObjects\Buyer;
use DigitalTunnel\JeelPay\ValueObjects\Student;
use DigitalTunnel\JeelPay\ValueObjects\Urls;
use InvalidArgumentException;

final class SchoolingCheckoutRequest
{
    private ?Buyer $buyer = null;

    /** @var array<int, Student> */
    private array $students = [];

    private ?Urls $urls = null;

    private ?string $referenceId = null;

    private ?string $schoolName = null;

    /** @var array<string, scalar> */
    private array $metadata = [];

    public static function make(): self
    {
        return new self;
    }

    public function buyer(Buyer $buyer): self
    {
        $clone = clone $this;
        $clone->buyer = $buyer;

        return $clone;
    }

    public function addStudent(Student $student): self
    {
        $clone = clone $this;
        $clone->students[] = $student;

        return $clone;
    }

    /**
     * @param  array<int, Student>  $students
     */
    public function students(array $students): self
    {
        foreach ($students as $student) {
            if (! $student instanceof Student) {
                throw new InvalidArgumentException('All entries must be Student instances.');
            }
        }

        $clone = clone $this;
        $clone->students = array_values($students);

        return $clone;
    }

    public function urls(Urls $urls): self
    {
        $clone = clone $this;
        $clone->urls = $urls;

        return $clone;
    }

    public function redirectUrls(string $redirectUrl, string $notificationUrl): self
    {
        return $this->urls(Urls::make($redirectUrl, $notificationUrl));
    }

    public function referenceId(?string $referenceId): self
    {
        $clone = clone $this;
        $clone->referenceId = $referenceId;

        return $clone;
    }

    /**
     * Human-readable school name surfaced in JeelPay's risk-review UI alongside
     * the per-student `entity_id`. Optional but strongly recommended — JeelPay
     * agents reading the application can disambiguate branches faster.
     */
    public function schoolName(?string $schoolName): self
    {
        $clone = clone $this;
        $clone->schoolName = $schoolName;

        return $clone;
    }

    /**
     * @param  array<string, scalar>  $metadata
     */
    public function metadata(array $metadata): self
    {
        $clone = clone $this;
        $clone->metadata = $metadata;

        return $clone;
    }

    public function with(string $key, mixed $value): self
    {
        $clone = clone $this;
        $clone->metadata[$key] = $value;

        return $clone;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->buyer === null) {
            throw new InvalidArgumentException('Buyer is required.');
        }

        if ($this->students === []) {
            throw new InvalidArgumentException('At least one student is required.');
        }

        if ($this->urls === null) {
            throw new InvalidArgumentException('redirect_url + notification_url are required.');
        }

        $data = [
            'buyer' => $this->buyer->toArray(),
            'students' => array_map(fn (Student $s) => $s->toArray(), $this->students),
            'urls' => $this->urls->toArray(),
        ];

        if ($this->schoolName !== null && $this->schoolName !== '') {
            $data['school_name'] = $this->schoolName;
        }

        if ($this->referenceId !== null && $this->referenceId !== '') {
            $data['reference_id'] = $this->referenceId;
        }

        if ($this->metadata !== []) {
            $data['metadata'] = $this->metadata;
        }

        return $data;
    }
}
