<?php

// Private, CLI-only, one-release runner. Never upload this inside public_html.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = '/home/u246888667/domains/247.bd/public_html/api';
$release = __DIR__;
if (realpath($root) !== $root || !str_starts_with($release, '/home/u246888667/domains/247.bd/bio-release-')) {
    throw new RuntimeException('Unexpected release location.');
}
$mode = $argv[1] ?? 'prepare';
if (!in_array($mode, ['prepare', 'install', 'enable', 'status'], true)) { exit(1); }
$backup = $release.'/backup';
if (!is_dir($backup)) { mkdir($backup, 0700); }
chmod($release, 0700);
$lock = fopen($release.'/release.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) { exit(0); }
if (is_file($release.'/'.$mode.'.done')) { echo "$mode already completed.\n"; exit; }
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql' || PHP_VERSION_ID < 80400) {
    throw new RuntimeException('Expected PHP 8.4+ and MySQL-compatible production connection.');
}
$manifest = json_decode(file_get_contents($release.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$migration = 'database/migrations/2026_11_03_000000_create_bio_pages.php';
foreach ($manifest as $file => $hash) {
    if (!preg_match('~^(app|config|routes|database/migrations|public)/[A-Za-z0-9_/.-]+\.(php|yaml)$~', $file) || str_contains($file, '..') || hash_file('sha256', $release.'/backend/'.$file) !== $hash) {
        throw new RuntimeException('Release manifest mismatch.');
    }
    if (str_ends_with($file, '.php')) { token_get_all(file_get_contents($release.'/backend/'.$file), TOKEN_PARSE); }
}
function writeBioEnv(string $root, array $values): void {
    $file = $root.'/.env';
    $contents = file_get_contents($file);
    foreach ($values as $key => $value) {
        $pattern = '/^'.preg_quote($key, '/').'=[^\r\n]*$/m';
        $contents = preg_match($pattern, $contents) ? preg_replace($pattern, $key.'='.$value, $contents) : rtrim($contents)."\n$key=$value\n";
    }
    file_put_contents($file.'.bio-release', $contents, LOCK_EX);
    chmod($file.'.bio-release', fileperms($file) & 0777);
    rename($file.'.bio-release', $file);
}
if ($mode === 'prepare') {
    if (!function_exists('imagewebp') || !extension_loaded('zip') || !is_writable($root.'/storage/app/private')) { throw new RuntimeException('GD/WebP, ZipArchive or persistent storage check failed.'); }
    $image = imagecreatetruecolor(32, 32);
    ob_start(); imagewebp($image); $bytes = ob_get_clean(); imagedestroy($image);
    if (!$bytes || !imagecreatefromstring($bytes)) { throw new RuntimeException('WebP round trip failed.'); }
    copy($root.'/.env', $backup.'/environment'); chmod($backup.'/environment', 0600);
    if (!is_file($backup.'/database.sql')) {
        $out = fopen($backup.'/database.sql.partial', 'wb'); chmod($backup.'/database.sql.partial', 0600);
        fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n");
        $pdo->beginTransaction();
        try {
            foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $quoted = '`'.str_replace('`', '``', $table).'`';
                fwrite($out, $pdo->query('SHOW CREATE TABLE '.$quoted)->fetch(PDO::FETCH_NUM)[1].";\n");
                $rows = $pdo->query('SELECT * FROM '.$quoted);
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $columns = implode(',', array_map(fn ($name) => '`'.str_replace('`', '``', $name).'`', array_keys($row)));
                    $values = implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                    fwrite($out, 'INSERT INTO '.$quoted.' ('.$columns.') VALUES ('.$values.");\n");
                }
            }
            $pdo->commit(); fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n-- BACKUP COMPLETE\n"); fclose($out);
            rename($backup.'/database.sql.partial', $backup.'/database.sql');
        } catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } fclose($out); throw $e; }
    }
    $zip = new ZipArchive();
    if ($zip->open($backup.'/storage.zip', ZipArchive::CREATE) !== true) { throw new RuntimeException('Cannot create storage backup.'); }
    $storage = $root.'/storage';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($storage, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isFile() && !$file->isLink()) { $zip->addFile($file->getPathname(), substr($file->getPathname(), strlen($storage) + 1)); }
    }
    $zip->close(); chmod($backup.'/storage.zip', 0600);
    foreach ($manifest as $file => $hash) {
        if (is_file($root.'/'.$file)) { @mkdir(dirname($backup.'/code/'.$file), 0700, true); copy($root.'/'.$file, $backup.'/code/'.$file); }
    }
    // Run the real migration against disposable prefixed shadow tables on this SQL engine.
    $original = config('database.default');
    $connection = config('database.connections.'.$original);
    $connection['prefix'] = 'bpf1103_';
    config(['database.connections.bio_preflight' => $connection]);
    Illuminate\Support\Facades\DB::setDefaultConnection('bio_preflight');
    Illuminate\Support\Facades\Schema::clearResolvedInstance('db.schema');
    $schema = Illuminate\Support\Facades\Schema::connection('bio_preflight');
    foreach (['users','abuse_reports','bio_pages','bio_page_revisions','bio_block_keys','bio_page_events','bio_page_daily_stats','bio_page_daily_visitors','bio_block_daily_stats'] as $table) {
        if ($schema->hasTable($table)) { throw new RuntimeException('Preflight shadow namespace is not empty.'); }
    }
    try {
        $schema->create('users', fn ($t) => $t->id());
        $schema->create('abuse_reports', function ($t) { $t->id(); $t->string('short_code', 64); });
        $probeMigration = require $release.'/backend/'.$migration;
        $probeMigration->up();
        $db = Illuminate\Support\Facades\DB::connection('bio_preflight');
        $db->table('users')->insert(['id' => 1]);
        $pageData = ['user_id'=>1,'username'=>'RaceUser','draft_document'=>'{}'];
        $db->table('bio_pages')->insert($pageData);
        if ($db->table('bio_pages')->value('normalized_username') !== 'raceuser') { throw new RuntimeException('Generated username normalization failed.'); }
        $db->table('users')->insert(['id' => 2]);
        if ($db->table('bio_pages')->insertOrIgnore(['user_id'=>2,'username'=>'RACEUSER','draft_document'=>'{}']) !== 0) { throw new RuntimeException('Username uniqueness failed.'); }
        $probeMigration->down();
    } finally {
        // Only these newly created, release-specific shadow tables may be removed.
        $probe = Illuminate\Support\Facades\DB::connection('bio_preflight');
        $probe->statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (['bio_block_daily_stats','bio_page_daily_visitors','bio_page_daily_stats','bio_page_events','bio_block_keys','bio_page_revisions','bio_pages','abuse_reports','users'] as $table) { $schema->dropIfExists($table); }
        $probe->statement('SET FOREIGN_KEY_CHECKS=1');
        Illuminate\Support\Facades\DB::setDefaultConnection($original);
        Illuminate\Support\Facades\Schema::clearResolvedInstance('db.schema');
    }
    file_put_contents($release.'/prepare.done', json_encode(['php'=>PHP_VERSION,'sql_engine'=>$pdo->getAttribute(PDO::ATTR_SERVER_VERSION),'files'=>count($manifest),'webp'=>true,'backup'=>true]));
    echo 'PREPARED: PHP '.PHP_VERSION.'; SQL '.$pdo->getAttribute(PDO::ATTR_SERVER_VERSION).'; WebP, shadow migration, normalization/uniqueness and private backups passed.'.PHP_EOL;
} elseif ($mode === 'install') {
    if (!is_file($release.'/prepare.done')) { throw new RuntimeException('Prepare must finish first.'); }
    if (!is_file($backup.'/api-complete.zip')) {
        $zip = new ZipArchive();
        if ($zip->open($backup.'/api-complete.zip.partial', ZipArchive::CREATE) !== true) { throw new RuntimeException('Cannot create full API backup.'); }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && !$file->isLink()) { $zip->addFile($file->getPathname(), substr($file->getPathname(), strlen($root) + 1)); }
        }
        if (!$zip->close()) { throw new RuntimeException('Full API backup failed.'); }
        chmod($backup.'/api-complete.zip.partial', 0600);
        rename($backup.'/api-complete.zip.partial', $backup.'/api-complete.zip');
    }
    foreach ($manifest as $file => $hash) {
        @mkdir(dirname($root.'/'.$file), 0755, true);
        copy($release.'/backend/'.$file, $root.'/'.$file.'.bio-release');
        rename($root.'/'.$file.'.bio-release', $root.'/'.$file);
    }
    $settings = ['BIO_PAGES_ENABLED'=>'false'];
    $existing = file_get_contents($root.'/.env');
    if (!preg_match('/^BIO_ANALYTICS_HASH_KEY=["\x27]?([a-zA-Z0-9]{32,})/m', $existing)) { $settings['BIO_ANALYTICS_HASH_KEY'] = bin2hex(random_bytes(32)); }
    writeBioEnv($root, $settings);
    file_put_contents($release.'/install.done', 'installed');
    echo "Backend source installed; beta remains disabled.\n";
} elseif ($mode === 'enable') {
    if (!is_file($release.'/backend-ready.done')) { throw new RuntimeException('Backend migration/cache checks must finish first.'); }
    writeBioEnv($root, ['BIO_PAGES_ENABLED'=>'true']);
    file_put_contents($release.'/enable.done', 'enabled');
    echo "Beta flag enabled; rebuild configuration next.\n";
} else {
    echo json_encode(['prepared'=>is_file($release.'/prepare.done'),'installed'=>is_file($release.'/install.done'),'backend_ready'=>is_file($release.'/backend-ready.done'),'enabled'=>is_file($release.'/enable.done'),'bio_tables'=>Illuminate\Support\Facades\Schema::hasTable('bio_pages'),'webp'=>function_exists('imagewebp')]).PHP_EOL;
}
