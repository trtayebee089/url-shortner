<?php

namespace App\Services;

use App\Rules\SafeHttpUrl;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BioDocument
{
    public function username(string $value): string
    {
        $name = strtolower($value);
        Validator::make(['username' => $name], ['username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9](?:[a-z0-9_-]*[a-z0-9])$/', Rule::notIn(config('bio.reserved'))]])->validate();

        return $name;
    }

    public function empty(): array
    {
        return ['schema_version' => 1, 'profile' => ['name' => '', 'bio' => '', 'avatar' => null, 'socials' => []], 'appearance' => ['theme' => 'minimal', 'background' => '#f8fafc', 'text' => '#172033', 'accent' => '#6d28d9', 'button' => '#ffffff', 'button_text' => '#172033', 'shape' => 'rounded', 'font' => 'sans', 'gradient' => false], 'blocks' => []];
    }

    public function validate(array $document): array
    {
        if (strlen(json_encode($document, JSON_THROW_ON_ERROR)) > 65536) {
            throw ValidationException::withMessages(['document' => 'Document exceeds 64 KB.']);
        }
        $data = Validator::make($document, [
            'schema_version' => ['required', 'integer', Rule::in([1])],
            'profile' => ['required', 'array:name,bio,avatar,socials'],
            'profile.name' => ['present', 'nullable', 'string', 'max:60'],
            'profile.bio' => ['present', 'nullable', 'string', 'max:160'],
            'profile.avatar' => ['present', 'nullable', 'string', 'regex:/^bio-avatars\/[a-f0-9-]+\.webp$/'],
            'profile.socials' => ['present', 'array', 'max:10'],
            'profile.socials.*' => ['array:id,platform,url,visible'],
            'appearance' => ['required', 'array:theme,background,text,accent,button,button_text,shape,font,gradient'],
            'appearance.theme' => ['required', Rule::in(['minimal', 'creator', 'business', 'bold'])],
            'appearance.shape' => ['required', Rule::in(['rounded', 'square', 'pill'])],
            'appearance.font' => ['required', Rule::in(['sans', 'serif', 'bangla'])],
            'appearance.gradient' => ['required', 'boolean'],
            'blocks' => ['present', 'array', 'max:50'],
            'blocks.*' => ['array:id,type,order,visible,data'],
            'blocks.*.id' => ['required', 'uuid', 'distinct:strict'],
            'blocks.*.type' => ['required', Rule::in(['link', 'heading', 'text', 'social', 'email'])],
            'blocks.*.order' => ['required', 'integer', 'min:0', 'max:49', 'distinct'],
            'blocks.*.visible' => ['required', 'boolean'],
            'blocks.*.data' => ['required', 'array'],
        ] + collect(['background', 'text', 'accent', 'button', 'button_text'])->mapWithKeys(fn ($k) => ['appearance.'.$k => ['required', 'regex:/^#[a-fA-F0-9]{6}$/']])->all())->validate();
        foreach ($data['blocks'] as $i => $block) {
            $rules = match ($block['type']) {
                'link' => ['platform' => ['nullable', Rule::in(['facebook', 'messenger', 'instagram', 'tiktok', 'youtube', 'whatsapp', 'website'])], 'title' => ['required', 'string', 'max:160'], 'url' => ['required', new SafeHttpUrl]],
                'heading' => ['text' => ['required', 'string', 'max:160']],
                'text' => ['text' => ['required', 'string', 'max:1000']],
                'social' => ['label' => ['nullable', 'string', 'max:60']],
                'email' => ['title' => ['required', 'string', 'max:120'], 'button' => ['nullable', 'string', 'max:30']],
            };
            $data['blocks'][$i]['id'] = strtolower($block['id']);
            $data['blocks'][$i]['data'] = Validator::make($block['data'], $rules)->validate();
            if ($block['type'] === 'link') {
                $this->safe($block['data']['url']);
            }
        }
        $seen = array_column($data['blocks'], 'id');
        if (count(array_unique($seen)) !== count($seen)) {
            throw ValidationException::withMessages(['document' => 'Every content block needs a distinct UUID.']);
        }
        foreach ($data['profile']['socials'] as $i => $social) {
            $s = Validator::make($social, ['id' => ['required', 'uuid'], 'platform' => ['required', Rule::in(['facebook', 'messenger', 'instagram', 'tiktok', 'youtube', 'whatsapp', 'website'])], 'url' => ['required', new SafeHttpUrl], 'visible' => ['required', 'boolean']])->validate();
            $s['id'] = strtolower($s['id']);
            if (in_array($s['id'], $seen, true)) {
                throw ValidationException::withMessages(['document' => 'Every block and social action needs a distinct UUID.']);
            }
            $seen[] = $s['id'];
            $this->safe($s['url']);
            if ($s['platform'] === 'whatsapp' && ! preg_match('~^https://wa\.me/[1-9][0-9]{7,14}$~', $s['url'])) {
                throw ValidationException::withMessages(['document' => 'Use a valid international WhatsApp number.']);
            }
            $data['profile']['socials'][$i] = $s;
        }
        $data['profile']['name'] ??= '';
        $data['profile']['bio'] ??= '';
        foreach ([['background', 'text'], ['button', 'button_text']] as [$background, $foreground]) {
            if ($this->contrast($data['appearance'][$background], $data['appearance'][$foreground]) < 4.5) {
                throw ValidationException::withMessages(['appearance' => 'Choose colors with at least 4.5:1 text contrast.']);
            }
        }
        usort($data['blocks'], fn ($a, $b) => $a['order'] <=> $b['order']);

        return $data;
    }

    private function contrast(string $a, string $b): float
    {
        $luminance = function (string $hex): float {
            $rgb = [];
            foreach ([1, 3, 5] as $offset) {
                $c = hexdec(substr($hex, $offset, 2)) / 255;
                $rgb[] = $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            }

            return $rgb[0] * 0.2126 + $rgb[1] * 0.7152 + $rgb[2] * 0.0722;
        };
        $x = $luminance($a);
        $y = $luminance($b);

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    public function safe(string $url): void
    {
        Validator::make(['url' => $url], ['url' => ['required', new SafeHttpUrl]])->validate();
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (config('shortener.blocked_domains', []) as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                throw ValidationException::withMessages(['url' => 'This destination is blocked.']);
            }
        }
        if ($host === parse_url(config('shortener.frontend_url'), PHP_URL_HOST) && str_starts_with((string) parse_url($url, PHP_URL_PATH), '/@')) {
            throw ValidationException::withMessages(['url' => 'Bio redirect loops are not allowed.']);
        }
    }

    public function actions(array $document): array
    {
        $links = [];
        foreach ($document['blocks'] as $b) {
            if ($b['visible'] && $b['type'] === 'link') {
                $links[$b['id']] = ['url' => $b['data']['url'], 'title' => $b['data']['title']];
            }
        }
        foreach ($document['profile']['socials'] as $s) {
            if ($s['visible']) {
                $links[$s['id']] = ['url' => $s['url'], 'title' => ucfirst($s['platform'])];
            }
        }

        return $links;
    }
}
