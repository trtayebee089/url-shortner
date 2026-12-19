<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Services\PricingCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitializePricing extends Command
{
    /**
     * Prices are in cents. Yearly plans cost ten months, so paying yearly gives two months free.
     * [slug, name, monthly, yearly, description]
     */
    public const CATALOG = [
        ['starter', 'Starter', 0, 0, 'A home for everything you create. Start sharing for free.'],
        ['lite', 'Lite', 300, 3000, 'The essentials, with a little more room to measure what works.'],
        ['pro', 'Pro', 900, 9000, 'Build your presence, with more ways to grow on the way.'],
        ['premium', 'Premium', 1900, 19000, 'Your next chapter, with our full planned toolkit.'],
    ];

    protected $signature = 'pricing:initialize {--force : Apply the requested catalog to existing plans}';

    protected $description = 'Initialize the 247.bd Starter, Lite, Pro and Premium pricing catalog';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Explicit --force required.');

            return self::FAILURE;
        }
        DB::transaction(function () {
            foreach (self::CATALOG as $i => [$slug, $name, $monthly, $yearly, $description]) {
                $plan = $i === 0 ? Plan::where('is_default', true)->firstOrFail() : Plan::where('slug', $slug)->first();
                if (! $plan && $slug === 'premium') {
                    $plan = Plan::where('slug', 'business')->first();
                }
                $plan ??= new Plan;
                $data = ['name' => $name, 'description' => $description, 'currency' => 'USD', 'monthly_price' => $monthly, 'yearly_price' => $yearly, 'sort_order' => $i, 'is_active' => true, 'is_public' => true, 'features' => ['Personal bio page', 'Templates and live preview', 'QR sharing', 'Views and clicks'], 'comparison_features' => PricingCatalog::defaults($slug)];
                if ($i !== 0) {
                    $data['slug'] = $slug;
                }
                // A linked Stripe price is only valid for the amount it was created with.
                if ($plan->monthly_price !== $monthly) {
                    $data['stripe_monthly_price_id'] = null;
                }
                if ($plan->yearly_price !== $yearly) {
                    $data['stripe_yearly_price_id'] = null;
                }
                $plan->fill($data)->save();
            }
        });
        $this->info('Pricing initialized. Existing subscription amounts and customer data preserved.');

        return self::SUCCESS;
    }
}
