<?php

namespace App\Services\Ugvos;

use App\Exceptions\UgvosApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Talks to the UGVOS admission API. Reading only. */
class UgvosClient
{
    public function isConfigured(): bool
    {
        return filled(config('ugvos.base_url')) && filled(config('ugvos.token'));
    }

    /**
     * One page of admissions.
     *
     * @param  array<string, mixed>  $query
     * @return array{data: list<array<string, mixed>>, meta: array{next_cursor: ?string, has_more: bool, last_synced_at: string}}
     */
    public function admissions(array $query): array
    {
        $body = $this->get('admissions', array_filter($query, fn ($value) => $value !== null));

        if (! is_array($body['data'] ?? null) || ! is_string($body['meta']['last_synced_at'] ?? null)
            || (($body['meta']['has_more'] ?? false) && ! is_string($body['meta']['next_cursor'] ?? null))) {
            throw new UgvosApiException('UGVOS sent an answer RICH cannot read.');
        }

        return $body;
    }

    /** One application, or null when UGVOS no longer has it. */
    public function admission(string $applicationId): ?array
    {
        return $this->get('admissions/'.rawurlencode($applicationId), [], missingIsNull: true)['data'] ?? null;
    }

    private function get(string $path, array $query, bool $missingIsNull = false): ?array
    {
        if (! $this->isConfigured()) {
            throw new UgvosApiException('Set UGVOS_API_BASE_URL and UGVOS_API_TOKEN first.');
        }

        $url = config('ugvos.base_url');
        if (app()->isProduction() && ! str_starts_with($url, 'https://')) {
            throw new UgvosApiException('UGVOS_API_BASE_URL must start with https:// in production.');
        }

        try {
            $response = Http::withToken(config('ugvos.token'))->acceptJson()->withoutRedirecting()
                ->connectTimeout(5)->timeout(config('ugvos.timeout'))
                ->get($url.'/api/v1/integrations/ugv-rich/'.$path, $query);
        } catch (ConnectionException) {
            throw new UgvosApiException('UGVOS could not be reached.', temporary: true);
        }

        $body = $response->json();

        // Only the API's own "not found": the whole API answers 404 while it is off.
        if ($missingIsNull && $response->status() === 404 && ($body['success'] ?? null) === false) {
            return null;
        }

        if (! $response->ok() || ($body['success'] ?? null) !== true) {
            throw new UgvosApiException(match (true) {
                $response->status() === 401 => 'UGVOS refused the API token.',
                $response->status() === 404 => 'The admission API is not turned on in UGVOS.',
                default => 'UGVOS answered with status '.$response->status().'.',
            }, temporary: $response->serverError() || in_array($response->status(), [408, 429], true));
        }

        return $body;
    }
}
