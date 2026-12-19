<?php

use App\Services\PricingCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the Lite entry tier and yearly prices to an installed Starter/Pro/Premium
     * catalog. It only fills gaps: prices an administrator has already set, and
     * catalogs that were never initialized, are left alone.
     */
    public function up(): void
    {
        if (! DB::table('plans')->where('slug', 'premium')->exists()) {
            return;
        }
        // Yearly costs ten months of the monthly price.
        foreach (['pro' => 900, 'premium' => 1900] as $slug => $monthly) {
            DB::table('plans')->where('slug', $slug)->where('monthly_price', $monthly)->whereNull('yearly_price')
                ->update(['yearly_price' => $monthly * 10, 'updated_at' => now()]);
        }
        if (DB::table('plans')->where('slug', 'lite')->exists()) {
            return;
        }
        // Make room directly after the free plan.
        DB::table('plans')->where('is_default', false)->increment('sort_order');
        $first = DB::table('plans')->where('is_default', true)->value('sort_order') ?? 0;
        DB::table('plans')->insert([
            'name' => 'Lite', 'slug' => 'lite', 'description' => 'The essentials, with a little more room to measure what works.',
            'currency' => 'USD', 'monthly_price' => 300, 'yearly_price' => 3000, 'sort_order' => $first + 1,
            'is_active' => true, 'is_public' => true, 'is_default' => false,
            'features' => json_encode(['Personal bio page', 'Templates and live preview', 'QR sharing', 'Views and clicks']),
            'comparison_features' => json_encode(PricingCatalog::defaults('lite')),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Keep the plan if anyone has subscribed to it.
        $lite = DB::table('plans')->where('slug', 'lite')->value('id');
        if ($lite && ! DB::table('subscriptions')->where('plan_id', $lite)->exists()) {
            DB::table('plans')->where('id', $lite)->delete();
        }
    }
};
