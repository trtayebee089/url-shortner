<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\AdvertisingTracking;
use App\Services\BillingService;
use App\Services\FollowUps\Timing;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformSettingsController extends Controller
{
    public function index(PlatformSettings $settings)
    {
        return response()->json(['data' => $settings->adminSettings()])->header('Cache-Control', 'private, no-store');
    }

    public function publicSettings(PlatformSettings $settings)
    {
        return response()->json(['data' => $settings->publicSettings()])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, string $section, PlatformSettings $settings)
    {
        abort_unless(in_array($section, ['site', 'stripe', 'smtp', 'tracking', 'feed', 'hosting', 'followups']), 404);
        if ($section === 'tracking') {
            $request->validate(['version' => ['required', 'integer', 'min:0']]);
            $values = AdvertisingTracking::validate($request->all(), true);
            $this->save($request, 'tracking', $values, (int) $request->input('version'), ['enabled', 'entries', 'custom_head', 'custom_body', 'custom_consent', 'custom_domains']);

            return response()->json(['data' => $settings->adminSettings(), 'message' => 'Tracking settings saved.'])->header('Cache-Control', 'private, no-store');
        }
        $rules = match ($section) {
            'feed' => ['enabled' => ['required', 'boolean'], 'include_free' => ['required', 'boolean']],
            'followups' => ['enabled' => ['required', 'boolean'], 'test_mode' => ['required', 'boolean'], 'test_email' => ['nullable', 'email:rfc', 'max:254']] + collect(Timing::DAYS)->mapWithKeys(fn ($day, $key) => ['day_'.$key => ['sometimes', 'integer', 'between:1,60']])->all(),
            'hosting' => ['enabled' => ['required', 'boolean'], 'api_token' => ['nullable', 'string', 'max:500'], 'username' => ['nullable', 'string', 'regex:/^[a-z0-9_]+$/i', 'max:64'], 'website' => ['nullable', 'string', 'regex:/^[a-z0-9.-]+$/i', 'max:191'], 'dns_target' => ['nullable', 'string', 'regex:/^[a-z0-9.:-]+$/i', 'max:191']],
            'site' => ['name' => ['required', 'string', 'max:80'], 'tagline' => ['nullable', 'string', 'max:240'], 'support_email' => ['required', 'email:rfc', 'max:254'], 'abuse_email' => ['required', 'email:rfc', 'max:254'], 'phone' => ['nullable', 'string', 'max:60'], 'address' => ['nullable', 'string', 'max:500'], 'copyright' => ['required', 'string', 'max:120']],
            'stripe' => ['enabled' => ['required', 'boolean'], 'publishable_key' => ['nullable', 'string', 'regex:/^pk_(test|live)_[A-Za-z0-9]+$/', 'max:255'], 'secret' => ['nullable', 'string', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/', 'max:255'], 'webhook_secret' => ['nullable', 'string', 'regex:/^whsec_[A-Za-z0-9]+$/', 'max:255']],
            'smtp' => ['enabled' => ['required', 'boolean'], 'host' => ['required', 'string', 'regex:/^[a-zA-Z0-9.-]+$/', 'max:253'], 'port' => ['required', 'integer', 'min:1', 'max:65535'], 'encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])], 'username' => ['nullable', 'string', 'max:255'], 'password' => ['nullable', 'string', 'max:1000'], 'from_address' => ['required', 'email:rfc', 'max:254'], 'from_name' => ['required', 'string', 'max:100']],
        };
        $data = $request->validate(['version' => ['required', 'integer', 'min:0'], ...$rules]);
        $version = $data['version'];
        unset($data['version']);
        foreach ($section === 'stripe' ? ['secret', 'webhook_secret'] : ($section === 'smtp' ? ['password'] : ($section === 'hosting' ? ['api_token'] : [])) as $key) {
            if (blank($data[$key] ?? null)) {
                unset($data[$key]);
            }
        }
        $effective = array_replace($settings->values($section), $data);
        if ($section === 'stripe' && $effective['enabled']) {
            foreach (['secret', 'webhook_secret'] as $key) {
                if (blank($effective[$key])) {
                    throw ValidationException::withMessages([$key => 'Configure this credential before enabling Stripe.']);
                }
            }
            if (filled($effective['publishable_key']) && str_contains($effective['publishable_key'], '_live_') !== str_contains($effective['secret'], '_live_')) {
                throw ValidationException::withMessages(['publishable_key' => 'Publishable and secret keys must use the same Stripe mode.']);
            }
        }
        if ($section === 'followups') {
            $effective['test_email'] = (string) ($effective['test_email'] ?? '');
            // Checked on the saved values too, so the order also holds when only one of two days is changed.
            foreach (Timing::SERIES as $series) {
                foreach (array_slice($series, 1) as $index => $key) {
                    if ($effective['day_'.$key] <= $effective['day_'.$series[$index]]) {
                        throw ValidationException::withMessages(['day_'.$key => 'A later reminder must be sent on a later day than the one before it.']);
                    }
                }
            }
        }
        if ($section === 'hosting' && $effective['enabled']) {
            foreach (['api_token', 'username', 'website', 'dns_target'] as $key) {
                if (blank($effective[$key])) {
                    throw ValidationException::withMessages([$key => 'Fill this in before turning custom domains on.']);
                }
            }
        }
        $this->save($request, $section, $effective, $version, array_keys($data));

        return response()->json(['data' => $settings->adminSettings(), 'message' => ucfirst($section).' settings saved.'])->header('Cache-Control', 'private, no-store');
    }

    public function upload(Request $request, string $kind, PlatformSettings $settings)
    {
        abort_unless(in_array($kind, ['logo', 'favicon']), 404);
        $data = $request->validate(['version' => ['required', 'integer', 'min:0'], 'image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=16,min_height=16,max_width=8000,max_height=8000']]);
        abort_unless(function_exists('imagecreatefromstring'), 503, 'Image processing is unavailable.');
        $dimensions = getimagesize($request->file('image')->getRealPath());
        abort_unless($dimensions && $dimensions[0] * $dimensions[1] <= 16000000, 422, 'Image must contain no more than 16 million pixels.');
        $source = @imagecreatefromstring(file_get_contents($request->file('image')->getRealPath()));
        abort_unless($source, 422, 'Unable to decode this image.');
        $scale = min(1, ($kind === 'favicon' ? 512 : 1536) / imagesx($source), ($kind === 'favicon' ? 512 : 768) / imagesy($source));
        $w = max(1, (int) round(imagesx($source) * $scale));
        $h = max(1, (int) round(imagesy($source) * $scale));
        $output = imagecreatetruecolor($kind === 'favicon' ? 512 : $w, $kind === 'favicon' ? 512 : $h);
        imagealphablending($output, false);
        imagesavealpha($output, true);
        imagefill($output, 0, 0, imagecolorallocatealpha($output, 0, 0, 0, 127));
        imagecopyresampled($output, $source, (int) ((imagesx($output) - $w) / 2), (int) ((imagesy($output) - $h) / 2), 0, 0, $w, $h, imagesx($source), imagesy($source));
        ob_start();
        imagepng($output);
        $bytes = ob_get_clean();
        imagedestroy($source);
        imagedestroy($output);
        $filename = $kind.'-'.Str::uuid().'.png';
        abort_unless(Storage::disk('local')->put('site-assets/'.$filename, $bytes), 503, 'Image storage is unavailable.');
        try {
            $this->save($request, 'branding', [...$settings->values('branding'), $kind => $filename], (int) $data['version'], [$kind]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete('site-assets/'.$filename);
            throw $error;
        }

        return response()->json(['data' => $settings->adminSettings(), 'message' => ucfirst($kind).' updated.'])->header('Cache-Control', 'private, no-store');
    }

    public function resetImage(Request $request, string $kind, PlatformSettings $settings)
    {
        abort_unless(in_array($kind, ['logo', 'favicon']), 404);
        $data = $request->validate(['version' => ['required', 'integer', 'min:0']]);
        $this->save($request, 'branding', [...$settings->values('branding'), $kind => null], (int) $data['version'], [$kind]);

        return response()->json(['data' => $settings->adminSettings(), 'message' => 'Default image restored.']);
    }

    public function image(string $file)
    {
        abort_unless(preg_match('/^(logo|favicon)-[a-f0-9-]{36}\.png$/', $file), 404);
        abort_unless(Storage::disk('local')->exists('site-assets/'.$file), 404);

        return response(Storage::disk('local')->get('site-assets/'.$file), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    private function save(Request $request, string $section, array $values, int $version, array $fields): void
    {
        DB::transaction(function () use ($request, $section, $values, $version, $fields) {
            // A stable parent row also serializes the first insert for a section.
            DB::table('users')->where('role', 'superadmin')->orderBy('id')->lockForUpdate()->first();
            $record = PlatformSetting::where('section', $section)->lockForUpdate()->first();
            abort_unless(($record?->version ?? 0) === $version, 409, 'Settings changed in another session. Reload before saving.');
            PlatformSetting::updateOrCreate(['section' => $section], ['payload' => $values, 'version' => $version + 1]);
            app(BillingService::class)->audit($request->user(), 'settings.'.$section.'.updated', 'settings', 0, ['fields' => $fields]);
        });
    }
}
