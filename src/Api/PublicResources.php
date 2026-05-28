<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Api;

use DigitalTunnel\JeelPay\DTOs\EducationalYear;
use DigitalTunnel\JeelPay\JeelPayClient;

class PublicResources
{
    public function __construct(
        protected readonly JeelPayClient $client,
    ) {}

    /**
     * Fetch the list of active educational years.
     *
     * Despite the `/v1/public/...` path, JeelPay requires the standard OAuth bearer
     * here — the endpoint returns 401 without it. Use the returned `id` (UUID) as
     * `educational_year_id` on Schooling student entries.
     *
     * The live response is Spring-paginated: `{ content: [...], pageable: {...}, ... }`.
     * Older builds may have used a flat array or a `{data: [...]}` envelope, so we
     * accept all three shapes.
     *
     * @return array<int, EducationalYear>
     */
    public function educationalYears(): array
    {
        $response = $this->client->get('v1/public/educational-years');

        $body = $response['body'];

        $rows = match (true) {
            is_array($body['content'] ?? null) => $body['content'],
            is_array($body[0] ?? null) => $body,
            is_array($body['data'] ?? null) => $body['data'],
            default => [],
        };

        $out = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $out[] = EducationalYear::fromArray($row);
            }
        }

        return $out;
    }
}
