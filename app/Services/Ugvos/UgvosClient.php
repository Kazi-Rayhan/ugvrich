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
     * The admissions with one of these phone numbers (01XXXXXXXXX), or with one
     * of these application ids. UGVOS takes a limited number at a time.
     *
     * @param  'phones'|'application_ids'  $by
     * @param  list<string>  $values
     * @return array{data: list<mixed>, meta: array{next_after: ?int, has_more: bool}}
     */
    public function lookup(string $by, array $values, ?int $after = null): array
    {
        $body = $this->post('admissions/lookup', array_filter([$by => $values, 'after' => $after], fn ($value) => $value !== null));

        if (! is_array($body['data'] ?? null) || ! is_bool($body['meta']['has_more'] ?? null)
            || ($body['meta']['has_more'] && ! is_int($body['meta']['next_after'] ?? null))) {
            throw new UgvosApiException('UGVOS sent an answer RICH cannot read.');
        }

        return $body;
    }

    private function post(string $path, array $data): array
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
                ->post($url.'/api/v1/integrations/ugv-rich/'.$path, $data);
        } catch (ConnectionException) {
            throw new UgvosApiException('UGVOS could not be reached.', temporary: true);
        }

        $body = $response->json();

        if (! $response->ok() || ($body['success'] ?? null) !== true) {
            throw new UgvosApiException(match (true) {
                $response->status() === 401 => 'UGVOS refused the API token.',
                $response->status() === 404 => 'The admission lookup is not available in UGVOS: the API is off, or UGVOS has not been updated.',
                default => 'UGVOS answered with status '.$response->status().'.',
            }, temporary: $response->serverError() || in_array($response->status(), [408, 429], true));
        }

        return $body;
    }
}
