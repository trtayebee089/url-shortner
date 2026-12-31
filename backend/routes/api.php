<?php

use App\Http\Controllers\Api\V1\AbuseReportController;
use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\ApiTokenController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\BioAvatarController;
use App\Http\Controllers\Api\V1\BioModerationController;
use App\Http\Controllers\Api\V1\BioPageController;
use App\Http\Controllers\Api\V1\BioDomainController;
use App\Http\Controllers\Api\V1\BioPublicController;
use App\Http\Controllers\Api\V1\BioSubscriberController;
use App\Http\Controllers\Api\V1\CustomerTrackingController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\LinkController;
use App\Http\Controllers\Api\V1\ManagementController;
use App\Http\Controllers\Api\V1\PackageFeedController;
use App\Http\Controllers\Api\V1\PlatformSettingsController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\QrCodeController;
use App\Http\Controllers\Api\V1\SocialAuthController;
use App\Http\Controllers\Api\V1\StaffAccessController;
use App\Http\Controllers\Api\V1\UnsubscribeController;
use App\Http\Controllers\Api\V1\VerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('plans', [BillingController::class, 'plans']);
    Route::prefix('auth')->group(function () {
        Route::get('google', [SocialAuthController::class, 'redirect'])->defaults('provider', 'google')->middleware('throttle:social-auth');
        Route::get('{provider}/redirect', [SocialAuthController::class, 'redirect'])->whereIn('provider', ['google', 'apple'])->middleware('throttle:social-auth');
        Route::match(['get', 'post'], '{provider}/callback', [SocialAuthController::class, 'callback'])->whereIn('provider', ['google', 'apple'])->middleware('throttle:social-auth');
        Route::post('social/exchange', [SocialAuthController::class, 'exchange'])->middleware('throttle:social-auth');
        Route::post('email/verification-proof', [VerificationController::class, 'consumeProof'])->middleware('throttle:auth');
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('email/verification-notification', [AuthController::class, 'resendVerification'])->middleware(['active', 'throttle:verification']);
        });
    });

    Route::post('links', [LinkController::class, 'store'])->middleware(['link.creator', 'throttle:link-create']);
    // Reached from follow-up emails, signed out. The token in the address is the only credential.
    Route::get('unsubscribe', [UnsubscribeController::class, 'show'])->middleware('throttle:30,1');
    Route::post('unsubscribe', [UnsubscribeController::class, 'update'])->middleware('throttle:30,1');
    Route::post('abuse-reports', [AbuseReportController::class, 'store'])->middleware('throttle:abuse-reports');

    // A new customer may pay for a plan before confirming their email address; everything else waits for verification.
    Route::prefix('billing')->middleware(['auth:sanctum', 'active', 'abilities:account:manage'])->group(function () {
        Route::get('/', [BillingController::class, 'show']);
        Route::get('invoices', [InvoiceController::class, 'customerIndex']);
        Route::get('invoices/{invoice}/download', [InvoiceController::class, 'customerDownload'])->middleware('throttle:30,1');
        Route::get('receipt', [BillingController::class, 'receipt'])->middleware('throttle:30,1');
        Route::post('checkout', [BillingController::class, 'checkout'])->middleware('throttle:auth');
        Route::delete('checkout', [BillingController::class, 'dismissCheckout'])->middleware('throttle:auth');
        Route::post('portal', [BillingController::class, 'portal'])->middleware('throttle:auth');
    });

    Route::middleware(['auth:sanctum', 'active', 'verified'])->group(function () {
        Route::get('tracking-settings', [CustomerTrackingController::class, 'show'])->middleware('abilities:account:manage');
        Route::put('tracking-settings', [CustomerTrackingController::class, 'update'])->middleware(['abilities:account:manage', 'throttle:30,1']);
        Route::prefix('management')->middleware(['abilities:admin'])->controller(ManagementController::class)->group(function () {
            Route::prefix('invoices')->middleware('superadmin')->controller(InvoiceController::class)->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store');
                Route::get('customers', 'recipientsIndex');
                Route::get('customers/{user}', 'recipient');
                Route::get('{invoice}', 'show');
                Route::put('{invoice}', 'update');
                Route::post('{invoice}/issue', 'issue');
                Route::post('{invoice}/send', 'send')->middleware('throttle:10,1');
                Route::post('{invoice}/paid', 'markPaid');
                Route::post('{invoice}/void', 'void');
                Route::get('{invoice}/download', 'download')->middleware('throttle:30,1');
            });
            Route::get('staff', [StaffAccessController::class, 'index'])->middleware('superadmin');
            Route::get('settings', [PlatformSettingsController::class, 'index'])->middleware('superadmin');
            Route::put('settings/{section}', [PlatformSettingsController::class, 'update'])->middleware('superadmin');
            Route::post('settings/branding/{kind}', [PlatformSettingsController::class, 'upload'])->middleware(['superadmin', 'throttle:10,1']);
            Route::delete('settings/branding/{kind}', [PlatformSettingsController::class, 'resetImage'])->middleware('superadmin');
            Route::post('staff', [StaffAccessController::class, 'create'])->middleware(['superadmin', 'throttle:auth']);
            Route::patch('staff/{user}', [StaffAccessController::class, 'update'])->middleware('superadmin');
            Route::post('staff/{user}/setup', [StaffAccessController::class, 'setup'])->middleware(['superadmin', 'throttle:auth']);
            Route::get('roles', [StaffAccessController::class, 'roles'])->middleware('superadmin');
            Route::post('roles', [StaffAccessController::class, 'saveRole'])->middleware('superadmin');
            Route::put('roles/{role}', [StaffAccessController::class, 'saveRole'])->middleware('superadmin');
            Route::get('overview', 'overview')->middleware('management.permission:overview.view');
            Route::get('customers', 'customers')->middleware('management.permission:customers.view');
            Route::get('customers/export', 'exportCustomers')->middleware(['management.permission:customers.view', 'throttle:20,1']);
            Route::get('customers/{user}', 'customer')->middleware('management.permission:customers.view');
            Route::patch('customers/{user}', 'updateCustomer')->middleware('management.permission:customers.manage');
            Route::post('customers/{user}/password-reset', 'resetPassword')->middleware(['management.permission:customers.manage', 'throttle:auth']);
            Route::get('plans', 'plans')->middleware('management.permission:plans.view');
            Route::post('plans', 'savePlan')->middleware('management.permission:plans.manage');
            Route::put('plans/{plan}', 'savePlan')->middleware('management.permission:plans.manage');
            Route::get('subscriptions', 'subscriptions')->middleware('management.permission:subscriptions.view');
            Route::post('subscriptions', 'assign')->middleware('management.permission:subscriptions.manage');
            Route::post('subscriptions/{subscription}/cancel', 'cancel')->middleware('management.permission:subscriptions.manage');
            Route::get('payments', 'payments')->middleware('management.permission:payments.view');
            Route::post('payments', 'recordPayment')->middleware('management.permission:payments.manage');
            Route::post('payments/{payment}/void', 'voidPayment')->middleware('management.permission:payments.manage');
            Route::get('audit', 'audit')->middleware('management.permission:audit.view');
        });
        Route::get('dashboard', DashboardController::class)->middleware('ability:links:read,analytics:read');
        Route::get('analytics', [AnalyticsController::class, 'index'])->middleware(['abilities:analytics:read', 'throttle:analytics']);
        Route::get('links', [LinkController::class, 'index'])->middleware('abilities:links:read');
        Route::get('links/{link}', [LinkController::class, 'show'])->middleware('abilities:links:read');
        Route::match(['put', 'patch'], 'links/{link}', [LinkController::class, 'update'])->middleware('abilities:links:write');
        Route::delete('links/{link}', [LinkController::class, 'destroy'])->middleware('abilities:links:write');
        Route::get('links/{link}/analytics', [AnalyticsController::class, 'show'])->middleware(['abilities:analytics:read', 'throttle:analytics']);
        Route::get('links/{link}/qr', QrCodeController::class)->middleware('abilities:links:read');
        Route::patch('profile', [ProfileController::class, 'update'])->middleware('abilities:account:manage');
        Route::put('profile/password', [ProfileController::class, 'password'])->middleware('abilities:account:manage');
        Route::get('api-tokens', [ApiTokenController::class, 'index'])->middleware('abilities:account:manage');
        Route::post('api-tokens', [ApiTokenController::class, 'store'])->middleware('abilities:account:manage');
        Route::delete('api-tokens/{token}', [ApiTokenController::class, 'destroy'])->middleware('abilities:account:manage');

        Route::prefix('admin')->middleware(['abilities:admin'])->group(function () {
            Route::get('stats', [AdminController::class, 'stats'])->middleware('management.permission:overview.view');
            Route::get('users', [AdminController::class, 'users'])->middleware('management.permission:customers.view');
            Route::get('links', [AdminController::class, 'links'])->middleware('management.permission:moderation.view');
            Route::get('abuse-reports', [AdminController::class, 'reports'])->middleware('management.permission:moderation.view');
            Route::post('links/{link}/disable', [AdminController::class, 'disable'])->middleware('management.permission:moderation.manage');
        });
    });
});

// Stripe authenticates deliveries using the raw-body signature, not a browser token.
Route::post('v1/billing/stripe/webhook', [BillingController::class, 'webhook']);
Route::get('v1/site-settings', [PlatformSettingsController::class, 'publicSettings']);
// Called by the public site's server before it redirects a short code.
Route::get('v1/short-codes/{shortCode}/status', [\App\Http\Controllers\RedirectController::class, 'status'])->where('shortCode', '[A-Za-z0-9_-]{3,64}');
Route::get('v1/package-feed.{format}', [PackageFeedController::class, 'show'])->whereIn('format', ['xml', 'csv']);
Route::get('v1/site-assets/{file}', [PlatformSettingsController::class, 'image']);

// Link-in-bio beta. All owner operations retain the existing account token boundary.
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('bio-capabilities', fn () => response()->json(['data' => ['enabled' => (bool) config('bio.enabled')]]));
    Route::get('bio-usernames/{username}/availability', [BioPageController::class, 'availability'])->middleware('throttle:bio-username');
    Route::get('public/bio-pages/{username}', [BioPublicController::class, 'show']);
    Route::post('public/bio-pages/{username}/views', [BioPublicController::class, 'view'])->middleware('throttle:bio-view');
    Route::get('public/bio-domains/{host}', [BioDomainController::class, 'resolve'])->where('host', '[A-Za-z0-9.-]{4,191}');
    Route::post('public/bio-pages/{username}/subscribers', [BioSubscriberController::class, 'store'])->middleware('throttle:bio-subscribe');
    Route::get('public/bio-avatars/{file}', [BioAvatarController::class, 'image'])->where('file', '[a-f0-9-]{36}\.webp');
    Route::middleware(['auth:sanctum', 'active', 'verified', 'abilities:account:manage'])->group(function () {
        Route::get('bio-page', [BioPageController::class, 'show']);
        Route::post('bio-page', [BioPageController::class, 'store'])->middleware('throttle:bio-write');
        Route::patch('bio-page', [BioPageController::class, 'update']);
        Route::post('bio-page/publish', [BioPageController::class, 'publish']);
        Route::post('bio-page/unpublish', [BioPageController::class, 'unpublish']);
        Route::get('bio-page/qr', [BioPageController::class, 'qr']);
        Route::get('bio-page/analytics', [BioPageController::class, 'analytics'])->middleware('throttle:analytics');
        Route::post('bio-page/avatar', [BioAvatarController::class, 'store'])->middleware('throttle:bio-write');
        Route::delete('bio-page/avatar', [BioAvatarController::class, 'destroy']);
        Route::get('bio-page/domain', [BioDomainController::class, 'show']);
        Route::post('bio-page/domain', [BioDomainController::class, 'store'])->middleware('throttle:bio-write');
        Route::post('bio-page/domain/check', [BioDomainController::class, 'check'])->middleware('throttle:bio-write');
        Route::delete('bio-page/domain', [BioDomainController::class, 'destroy'])->middleware('throttle:bio-write');
        Route::get('bio-page/subscribers', [BioSubscriberController::class, 'index']);
        Route::get('bio-page/subscribers/export', [BioSubscriberController::class, 'export'])->middleware('throttle:20,1');
        Route::put('bio-page/subscribers/webhook', [BioSubscriberController::class, 'webhook'])->middleware('throttle:bio-write');
        Route::delete('bio-page/subscribers/{subscriber}', [BioSubscriberController::class, 'destroy'])->whereNumber('subscriber');
    });
    Route::prefix('admin/bio-pages')->middleware(['auth:sanctum', 'active', 'verified', 'abilities:admin'])->group(function () {
        Route::get('/', [BioModerationController::class, 'index'])->middleware('management.permission:moderation.view');
        Route::get('{bioPage}', [BioModerationController::class, 'show'])->middleware('management.permission:moderation.view');
        Route::get('{bioPage}/history', [BioModerationController::class, 'history'])->middleware('management.permission:moderation.view');
        Route::patch('{bioPage}', [BioModerationController::class, 'update'])->middleware('management.permission:moderation.manage');
    });
});
