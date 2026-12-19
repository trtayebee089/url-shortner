<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Attaches customers' domains to the hosting account through the Hostinger API, so the site answers on them. */
class HostingDomains
{
    public function __construct(private PlatformSettings $settings) {}

    public function config(): array
    {
        return $this->settings->values('hosting');
    }

    public function enabled(): bool
    {
        $config = $this->config();

        return $config['enabled'] && filled($config['api_token']) && filled($config['username']) && filled($config['website']) && filled($config['dns_target']);
    }

    /** @return array{accessible: bool, txt: ?string} */
    public function verify(string $domain): array
    {
        $data = $this->call('post', '/api/hosting/v1/domains/verify-ownership', ['domain' => $domain])->json();

        return ['accessible' => (bool) ($data['is_accessible'] ?? false), 'txt' => $data['txt_to_verify'] ?? null];
    }

    public function attach(string $domain): void
    {
        if (! in_array($domain, $this->attached(), true)) {
            $this->call('post', $this->base(), ['parked_domain' => $domain]);
        }
    }

    public function detach(string $domain): void
    {
        if (in_array($domain, $this->attached(), true)) {
            $this->call('delete', $this->base().'/'.rawurlencode($domain));
        }
    }

    /** @return list<string> */
    private function attached(): array
    {
        return array_values(array_filter(array_column($this->call('get', $this->base())->json() ?? [], 'domain')));
    }

    private function base(): string
    {
        $config = $this->config();

        return '/api/hosting/v1/accounts/'.rawurlencode($config['username']).'/websites/'.rawurlencode($config['website']).'/parked-domains';
    }

    private function call(string $method, string $path, array $data = []): Response
    {
        $response = Http::withToken($this->config()['api_token'])->acceptJson()->timeout(20)->connectTimeout(5)->{$method}('https://developers.hostinger.com'.$path, $data);
        if ($response->failed()) {
            // The provider's message is safe to show; the token never appears in it.
            throw new RuntimeException(mb_substr((string) ($response->json('message') ?? 'The hosting provider returned an error ('.$response->status().').'), 0, 300));
        }

        return $response;
    }
}
