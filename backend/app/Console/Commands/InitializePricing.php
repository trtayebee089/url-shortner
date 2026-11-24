<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Services\PricingCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitializePricing extends Command
{
    protected $signature = 'pricing:initialize {--force : Apply the requested catalog to existing plans}';
    protected $description = 'Initialize the 247 BD Starter, Pro and Premium pricing catalog';

    public function handle(): int
    {
        if (! $this->option('force')) { $this->error('Explicit --force required.'); return self::FAILURE; }
        DB::transaction(function () {
            foreach ([['starter', 'Starter', 0, 'A home for everything you create. Start sharing for free.'], ['pro', 'Pro', 900, 'Build your presence, with more ways to grow on the way.'], ['premium', 'Premium', 1900, 'Your next chapter, with our full planned toolkit.']] as $i => [$slug, $name, $price, $description]) {
                $plan = $i === 0 ? Plan::where('is_default', true)->firstOrFail() : Plan::where('slug', $slug)->first();
                if (! $plan && $slug === 'premium') $plan = Plan::where('slug', 'business')->first();
                $plan ??= new Plan;
                $data = ['name' => $name, 'description' => $description, 'currency' => 'USD', 'monthly_price' => $price, 'yearly_price' => $i === 0 ? 0 : null, 'sort_order' => $i, 'is_active' => true, 'is_public' => true, 'features' => ['Personal bio page', 'Templates and live preview', 'QR sharing', 'Views and clicks'], 'comparison_features' => PricingCatalog::defaults($slug)];
                if ($i !== 0) $data['slug'] = $slug;
                if ($plan->monthly_price !== $price) $data['stripe_monthly_price_id'] = null;
                if ($i !== 0) $data['stripe_yearly_price_id'] = null;
                $plan->fill($data)->save();
            }
        });
        $this->info('Pricing initialized. Existing subscription amounts and customer data preserved.');
        return self::SUCCESS;
    }
}
