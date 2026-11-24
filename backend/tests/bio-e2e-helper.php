<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

// Test-only CLI helper. Refuses real environments and non-temporary databases.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || config('database.default') !== 'sqlite' || ! str_contains(config('database.connections.sqlite.database'), '247bio-e2e-')) {
    throw new RuntimeException('Only the isolated bio E2E database is allowed.');
}
if (($argv[1] ?? '') === 'verify') {
    $user = User::where('email', $argv[2])->firstOrFail();
    echo URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), ['id' => $user->id, 'hash' => sha1($user->email)]);
} elseif (($argv[1] ?? '') === 'staff') {
    $u = User::create(['name' => 'Local test moderator', 'email' => 'moderator@example.test', 'password' => Hash::make(Str::random(40)), 'role' => 'superadmin', 'status' => 'active']);
    $u->forceFill(['email_verified_at' => now()])->save();
    echo $u->createToken('local-e2e', ['*'], now()->addHour())->plainTextToken;
}
