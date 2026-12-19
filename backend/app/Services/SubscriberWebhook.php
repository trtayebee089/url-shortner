<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Sends new subscribers to an address chosen by the page owner, without letting that address reach internal systems. */
class SubscriberWebhook
{
    /** Returns the addresses the host resolves to, or throws when the URL is not a public HTTPS address. */
    public function check(string $url): array
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (strlen($url) > 2048 || ($parts['scheme'] ?? '') !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass']) || ! in_array($parts['port'] ?? 443, [443, 8443], true)) {
            throw ValidationException::withMessages(['webhook_url' => 'Use a public https:// address.']);
        }
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);
        if ($addresses === []) {
            throw ValidationException::withMessages(['webhook_url' => 'This address could not be found.']);
        }
        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw ValidationException::withMessages(['webhook_url' => 'Use a public https:// address.']);
            }
        }

        return $addresses;
    }

    protected function resolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(fn ($record) => $record['ip'] ?? $record['ipv6'] ?? null, $records)));
    }

    public function send(string $url, array $payload): bool
    {
        try {
            $addresses = $this->check($url);
            $host = parse_url($url, PHP_URL_HOST);
            $port = parse_url($url, PHP_URL_PORT) ?: 443;
            // Pin the connection to the address that was just checked, and never follow redirects.
            $options = filter_var($host, FILTER_VALIDATE_IP) ? [] : ['curl' => [CURLOPT_RESOLVE => [$host.':'.$port.':'.$addresses[0]]]];

            return Http::timeout(5)->connectTimeout(3)->withoutRedirecting()->withOptions($options)
                ->withHeaders(['User-Agent' => '247bd-webhook/1.0'])->asJson()->post($url, $payload)->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
