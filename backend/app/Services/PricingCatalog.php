<?php

namespace App\Services;

class PricingCatalog
{
    // This registry describes shipped capabilities, not marketing claims or plan entitlements.
    public const FEATURES = [
        'bio_page' => ['label' => 'Personal bio page', 'group' => 'Create your space', 'implemented' => true],
        'username' => ['label' => 'Your own 247.bd/@username', 'group' => 'Create your space', 'implemented' => true],
        'link_blocks' => ['label' => 'Links and social icons', 'group' => 'Create your space', 'implemented' => true],
        'short_links' => ['label' => 'Short links and custom aliases', 'group' => 'Create your space', 'implemented' => true],
        'themes' => ['label' => 'Templates, colors and fonts', 'group' => 'Make it yours', 'implemented' => true],
        'live_preview' => ['label' => 'Live preview, drafts and publishing', 'group' => 'Make it yours', 'implemented' => true],
        'remove_branding' => ['label' => 'Remove 247.bd branding', 'group' => 'Make it yours', 'implemented' => true],
        'custom_domain' => ['label' => 'Custom domain for your bio page', 'group' => 'Make it yours', 'implemented' => true],
        'qr' => ['label' => 'Downloadable QR code and sharing', 'group' => 'Share and understand', 'implemented' => true],
        'bio_analytics' => ['label' => 'Bio page views and link clicks', 'group' => 'Share and understand', 'implemented' => true],
        'link_analytics' => ['label' => 'Short-link analytics', 'group' => 'Share and understand', 'implemented' => true],
        'api_access' => ['label' => 'Short-link developer API', 'group' => 'Share and understand', 'implemented' => true],
        'email_collection' => ['label' => 'Email collection and integrations', 'group' => 'Grow your audience', 'implemented' => true],
        'scheduling' => ['label' => 'Social media scheduling', 'group' => 'Grow your audience', 'implemented' => false],
        'digital_products' => ['label' => 'Sell digital products', 'group' => 'Grow your audience', 'implemented' => false],
        'ai_tools' => ['label' => 'AI content tools', 'group' => 'Grow your audience', 'implemented' => false],
    ];

    public static function decorate(?array $rows): array
    {
        return array_map(fn ($row) => array_merge($row, [
            'status' => ($row['included'] ?? false)
                ? ((self::FEATURES[$row['key']]['implemented'] ?? false) ? 'available' : 'upcoming')
                : 'unavailable',
        ]), $rows ?? []);
    }

    public static function defaults(string $tier): array
    {
        // Each paid tier adds to the one below it: Lite removes branding, Pro adds
        // email collection, Premium includes everything.
        $extras = ['lite' => ['remove_branding'], 'pro' => ['remove_branding', 'email_collection']];
        // Shipped features that are nevertheless reserved for paid plans.
        $paidOnly = ['remove_branding', 'api_access', 'email_collection', 'custom_domain'];

        return array_map(function ($key, $feature) use ($tier, $extras, $paidOnly) {
            $included = $tier === 'premium' || in_array($key, $extras[$tier] ?? [], true)
                || ($feature['implemented'] && ! in_array($key, $paidOnly, true))
                || ($key === 'api_access' && $tier !== 'starter');
            return ['key' => $key, 'label' => $feature['label'], 'group' => $feature['group'], 'value' => '', 'included' => $included];
        }, array_keys(self::FEATURES), array_values(self::FEATURES));
    }
}
