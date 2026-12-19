<?php

namespace App\Services;

use App\Models\CustomerTrackingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdvertisingTracking
{
    public const PROVIDERS = ['meta', 'google_ads', 'tiktok', 'google_tag_manager'];

    public static function validate(array $input, bool $admin = false, int $limit = 50): array
    {
        $data = Validator::make($input, [
            'enabled' => ['required', 'boolean'],
            'entries' => ['present', 'array', 'max:50'],
            'entries.*.name' => ['required', 'string', 'max:80'],
            'entries.*.provider' => ['required', Rule::in($admin ? self::PROVIDERS : ['meta', 'google_ads', 'tiktok'])],
            'entries.*.tag_id' => ['required', 'string', 'max:80'],
            'entries.*.enabled' => ['required', 'boolean'],
            'entries.*.conversion_label' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,100}$/'],
            'entries.*.conversion_event' => ['nullable', Rule::in($admin ? ['sign_up', 'purchase', 'select_plan', 'begin_checkout'] : ['bio_link_click'])],
            // Raw head/body code is a site-owner capability only; customer input never reaches these keys.
            ...($admin ? [
                'custom_head' => ['nullable', 'string', 'max:20000'],
                'custom_body' => ['nullable', 'string', 'max:20000'],
                'custom_consent' => ['sometimes', 'boolean'],
                'custom_domains' => ['sometimes', 'array', 'max:30'],
                'custom_domains.*' => ['string', 'max:253', 'regex:/^(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i'],
            ] : []),
        ])->validate();
        if ($admin) {
            $data['custom_head'] = trim((string) ($data['custom_head'] ?? ''));
            $data['custom_body'] = trim((string) ($data['custom_body'] ?? ''));
            $data['custom_consent'] = (bool) ($data['custom_consent'] ?? true);
            $data['custom_domains'] = array_values(array_unique(array_map('strtolower', $data['custom_domains'] ?? [])));
        }
        $seen = [];
        foreach ($data['entries'] as $index => &$entry) {
            $entry['tag_id'] = trim($entry['tag_id']);
            $pattern = match ($entry['provider']) {
                'meta' => '/^[0-9]{5,25}$/',
                'google_ads' => '/^AW-[0-9]{5,20}$/',
                'tiktok' => '/^[A-Z0-9]{10,40}$/',
                'google_tag_manager' => '/^GTM-[A-Z0-9]{4,20}$/',
            };
            if (! preg_match($pattern, $entry['tag_id'])) {
                throw ValidationException::withMessages(["entries.$index.tag_id" => 'Enter a valid tracking ID for the selected provider.']);
            }
            $key = $entry['provider'].':'.$entry['tag_id'];
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(["entries.$index.tag_id" => 'This tracking ID is already listed.']);
            }
            $seen[$key] = true;
            $entry = array_intersect_key($entry, array_flip(['name', 'provider', 'tag_id', 'enabled', 'conversion_label', 'conversion_event']));
            if ($entry['provider'] !== 'google_ads') {
                unset($entry['conversion_label'], $entry['conversion_event']);
            } elseif (! empty($entry['conversion_label']) && empty($entry['conversion_event'])) {
                throw ValidationException::withMessages(["entries.$index.conversion_event" => 'Choose the action used for this conversion label.']);
            }
        }
        unset($entry);
        if ($data['enabled'] && count(array_filter($data['entries'], fn ($entry) => $entry['enabled'])) > $limit) {
            throw ValidationException::withMessages(['entries' => "Your package allows $limit active tracking IDs."]);
        }

        return $data;
    }

    public static function publicConfig(array $values, int $limit = 50): array
    {
        if (empty($values['enabled']) || $limit < 1) {
            return ['enabled' => false, 'entries' => []];
        }
        $entries = array_slice(array_values(array_filter($values['entries'] ?? [], fn ($entry) => $entry['enabled'])), 0, $limit);

        return ['enabled' => count($entries) > 0, 'entries' => array_map(fn ($entry) => array_intersect_key($entry, array_flip(['provider', 'tag_id', 'conversion_label', 'conversion_event'])), $entries)];
    }

    /** Site-wide custom code for the page head and body, or null when none is active. */
    public static function publicCustom(array $values): ?array
    {
        $head = (string) ($values['custom_head'] ?? '');
        $body = (string) ($values['custom_body'] ?? '');
        if (empty($values['enabled']) || ($head === '' && $body === '')) {
            return null;
        }

        return ['head' => $head, 'body' => $body, 'consent' => (bool) ($values['custom_consent'] ?? true), 'domains' => array_values($values['custom_domains'] ?? [])];
    }

    public function customerConfig(User $user): array
    {
        $plan = app(BillingService::class)->plan($user);
        $record = CustomerTrackingSetting::find($user->id);

        return ['values' => $record?->payload ?? ['enabled' => false, 'entries' => []], 'version' => $record?->version ?? 0, 'limit' => (int) ($plan?->tracking_limit ?? 0), 'plan_name' => $plan?->name ?? 'Current package'];
    }

    public function customerPublic(User $user): array
    {
        $config = $this->customerConfig($user);

        return self::publicConfig($config['values'], $config['limit']);
    }
}
