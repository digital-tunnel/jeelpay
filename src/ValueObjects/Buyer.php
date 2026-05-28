<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\ValueObjects;

use InvalidArgumentException;

final readonly class Buyer
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $mobileNumber,
        public ?string $email = null,
        public ?string $nationalId = null,
    ) {
        $this->validate();
    }

    public static function make(
        string $firstName,
        string $lastName,
        string $mobileNumber,
        ?string $email = null,
        ?string $nationalId = null,
    ): self {
        return new self($firstName, $lastName, $mobileNumber, $email, $nationalId);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'mobile_number' => $this->mobileNumber,
        ];

        if ($this->email !== null && $this->email !== '') {
            $data['email'] = $this->email;
        }

        if ($this->nationalId !== null && $this->nationalId !== '') {
            $data['national_id'] = $this->nationalId;
        }

        return $data;
    }

    private function validate(): void
    {
        if ($this->firstName === '' || mb_strlen($this->firstName) > 255) {
            throw new InvalidArgumentException('Buyer first_name must be 1-255 characters.');
        }

        if ($this->lastName === '' || mb_strlen($this->lastName) > 255) {
            throw new InvalidArgumentException('Buyer last_name must be 1-255 characters.');
        }

        if (! preg_match('/^5[0-9]{8}$/', $this->mobileNumber)) {
            throw new InvalidArgumentException(
                'Buyer mobile_number must be a 9-digit Saudi mobile starting with 5 (e.g. 512345678).',
            );
        }

        if ($this->nationalId !== null && $this->nationalId !== '' && ! preg_match('/^[12][0-9]{9}$/', $this->nationalId)) {
            throw new InvalidArgumentException('Buyer national_id must be 10 digits starting with 1 or 2.');
        }

        if ($this->email !== null && mb_strlen($this->email) > 255) {
            throw new InvalidArgumentException('Buyer email must be 0-255 characters.');
        }
    }
}
