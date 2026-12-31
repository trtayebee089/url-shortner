<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Services\FollowUps\Messages;
use App\Services\FollowUps\Timing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class PlatformSettings
{
    private array $baseline;

    public function __construct()
    {
        $this->baseline = ['stripe' => config('services.stripe'), 'mail' => config('mail')];
    }

    public function stored(string $section): ?PlatformSetting
    {
        return Schema::hasTable('platform_settings') ? PlatformSetting::find($section) : null;
    }

    public function values(string $section): array
    {
        $defaults = match ($section) {
            'site' => ['name' => '247.bd', 'tagline' => 'Everything you are. One place to share it.', 'support_email' => 'support@247.bd', 'abuse_email' => 'support@247.bd', 'phone' => '', 'address' => '', 'copyright' => '247.bd'],
            'branding' => ['logo' => null, 'favicon' => null],
            'tracking' => ['enabled' => false, 'entries' => [], 'custom_head' => '', 'custom_body' => '', 'custom_consent' => true, 'custom_domains' => []],
            'feed' => ['enabled' => true, 'include_free' => true],
            // Off by default, and test mode on: a fresh install sends nothing, and switching on first reaches only the test address.
            'followups' => ['enabled' => false, 'test_mode' => true, 'test_email' => ''] + collect(Timing::DAYS)->mapWithKeys(fn ($day, $key) => ['day_'.$key => $day])->all(),
            'hosting' => ['enabled' => false, 'api_token' => '', 'username' => '', 'website' => '', 'dns_target' => ''],
            'stripe' => ['enabled' => (bool) ($this->baseline['stripe']['enabled'] ?? false), 'publishable_key' => '', 'secret' => $this->baseline['stripe']['secret'] ?? '', 'webhook_secret' => $this->baseline['stripe']['webhook_secret'] ?? ''],
            'smtp' => ['enabled' => ($this->baseline['mail']['default'] ?? 'log') === 'smtp', 'host' => $this->baseline['mail']['mailers']['smtp']['host'] ?? '', 'port' => (int) ($this->baseline['mail']['mailers']['smtp']['port'] ?? 587), 'encryption' => (($this->baseline['mail']['mailers']['smtp']['scheme'] ?? null) ?: ((int) ($this->baseline['mail']['mailers']['smtp']['port'] ?? 587) === 465 ? 'smtps' : 'smtp')) === 'smtps' ? 'ssl' : 'tls', 'username' => $this->baseline['mail']['mailers']['smtp']['username'] ?? '', 'password' => $this->baseline['mail']['mailers']['smtp']['password'] ?? '', 'from_address' => $this->baseline['mail']['from']['address'] ?? '', 'from_name' => $this->baseline['mail']['from']['name'] ?? '247.bd'],
        };

        return array_replace($defaults, $this->stored($section)?->payload ?? []);
    }

    public function publicSettings(): array
    {
        $branding = $this->values('branding');

        return [...$this->values('site'), 'logo_url' => $branding['logo'] ? url('/api/v1/site-assets/'.$branding['logo']) : null, 'favicon_url' => $branding['favicon'] ? url('/api/v1/site-assets/'.$branding['favicon']) : null, 'tracking' => AdvertisingTracking::publicConfig($this->values('tracking')), 'custom_code' => AdvertisingTracking::publicCustom($this->values('tracking'))];
    }

    public function adminSettings(): array
    {
        $result = [];
        foreach (['site', 'branding', 'stripe', 'smtp', 'tracking', 'feed', 'hosting', 'followups'] as $section) {
            $values = $this->values($section);
            foreach ($section === 'stripe' ? ['secret', 'webhook_secret'] : ($section === 'smtp' ? ['password'] : ($section === 'hosting' ? ['api_token'] : [])) as $key) {
                $values[$key.'_configured'] = filled($values[$key]);
                unset($values[$key]);
            }
            $result[$section] = ['values' => $values, 'version' => $this->stored($section)?->version ?? 0, 'configured_in_admin' => $this->stored($section) !== null];
        }
        $result['followup_messages'] = collect(Messages::LABELS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'timed' => isset(Timing::DAYS[$key]), 'sent' => Schema::hasTable('followup_sends') ? DB::table('followup_sends')->where('key', $key)->where('test', false)->count() : 0])->values()->all();
        $result['public'] = $this->publicSettings();
        $result['stripe_webhook_url'] = url('/api/v1/billing/stripe/webhook');
        $result['feed_urls'] = ['xml' => rtrim(config('shortener.frontend_url'), '/').'/feeds/packages.xml', 'csv' => rtrim(config('shortener.frontend_url'), '/').'/feeds/packages.csv'];

        return $result;
    }

    public function applyRuntime(): void
    {
        if ($this->stored('stripe')) {
            $stripe = $this->values('stripe');
            config(['services.stripe' => array_replace($this->baseline['stripe'] ?? [], $stripe)]);
        }
        // An untouched section keeps the existing hosting mail configuration intact.
        $stored = $this->stored('smtp');
        if ($stored) {
            $smtp = $this->values('smtp');
            $mail = $this->baseline['mail'];
            $mail['default'] = $smtp['enabled'] ? 'smtp' : 'log';
            $mail['from'] = ['address' => $smtp['from_address'], 'name' => $smtp['from_name']];
            $mail['mailers']['smtp'] = array_replace($mail['mailers']['smtp'], ['url' => null, 'scheme' => $smtp['encryption'] === 'ssl' ? 'smtps' : 'smtp', 'host' => $smtp['host'], 'port' => $smtp['port'], 'username' => $smtp['username'], 'password' => $smtp['password'], 'auto_tls' => $smtp['encryption'] !== 'none', 'require_tls' => $smtp['encryption'] === 'tls', 'timeout' => 10]);
            config(['mail' => $mail]);
            if (app()->resolved('mail.manager')) {
                Mail::purge('smtp');
            }
        }
    }
}
