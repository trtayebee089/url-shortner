<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = '/home/u246888667/domains/247.bd/public_html/api';
if (!str_starts_with(__DIR__, '/home/u246888667/domains/247.bd/bio-release-')) { exit(1); }
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$recordFile = __DIR__.'/probe.json';
$mode = $argv[1] ?? 'status';
if ($mode === 'create') {
    if (is_file($recordFile)) { echo "Probe already exists.\n"; exit; }
    if (!config('bio.enabled')) { throw new RuntimeException('Beta is not enabled.'); }
    $suffix = bin2hex(random_bytes(5));
    $user = App\Models\User::create(['name'=>'Deployment verification','email'=>'deploy-'.$suffix.'@example.invalid','password'=>Illuminate\Support\Facades\Hash::make(bin2hex(random_bytes(32))),'role'=>'user','status'=>'active']);
    $user->forceFill(['email_verified_at'=>now()])->save();
    $record = ['user_id'=>$user->id,'email'=>$user->email,'username'=>'deploy-'.$suffix];
    file_put_contents($recordFile, json_encode($record)); chmod($recordFile, 0600);
    $token = $user->createToken('isolated-deployment-probe', ['account:manage'], now()->addMinutes(15));
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $call = function (string $method, string $path, array $data = [], array $files = []) use ($app, $kernel, $token) {
        Illuminate\Support\Facades\Auth::forgetGuards();
        $headers = ['HTTP_ACCEPT'=>'application/json','HTTP_AUTHORIZATION'=>'Bearer '.$token->plainTextToken];
        if (!$files) { $headers['CONTENT_TYPE']='application/json'; }
        $request = Illuminate\Http\Request::create('https://api.247.bd/api/v1/'.$path, $method, $files ? $data : [], [], $files, $headers, $files ? null : json_encode($data));
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        if ($response->getStatusCode() >= 300) { throw new RuntimeException('Probe API '.$path.' returned '.$response->getStatusCode().': '.substr($response->getContent(),0,300)); }
        return $response;
    };
    try {
        $call('POST','bio-page',['username'=>$record['username']]);
        $doc = app(App\Services\BioDocument::class)->empty();
        $doc['profile']['name'] = '247URL deployment check';
        $doc['profile']['bio'] = 'সফল প্রকাশ পরীক্ষা · Temporary verification profile';
        $key = (string) Illuminate\Support\Str::uuid();
        $doc['blocks'][] = ['id'=>$key,'type'=>'link','order'=>0,'visible'=>true,'data'=>['title'=>'Verification link','url'=>'https://example.com/247url-deployment?source=bio']];
        $call('PATCH','bio-page',['draft_version'=>1,'document'=>$doc]);
        $image = imagecreatetruecolor(128,128); imagefill($image,0,0,imagecolorallocate($image,109,40,217));
        $png = __DIR__.'/probe-avatar.png'; imagepng($image,$png); imagedestroy($image);
        $avatar = $call('POST','bio-page/avatar',['draft_version'=>2],['avatar'=>new Illuminate\Http\UploadedFile($png,'probe.png','image/png',null,true)]);
        $avatarData = json_decode($avatar->getContent(),true)['data'];
        $call('POST','bio-page/publish',['draft_version'=>$avatarData['draft_version']]);
        $qr = $call('GET','bio-page/qr');
        if (!str_contains($qr->getContent(),'<svg')) { throw new RuntimeException('QR output is invalid.'); }
        $record += ['page_id'=>App\Models\BioPage::where('user_id',$user->id)->value('id'),'block_key'=>$key,'avatar'=>$avatarData['avatar']];
        file_put_contents($recordFile,json_encode($record));
        file_put_contents(__DIR__.'/probe-public.json',json_encode(['username'=>$record['username'],'block_key'=>$key,'avatar'=>$record['avatar'],'url'=>'https://247.bd/@'.$record['username']]));
        echo "Private owner API smoke passed: claim, draft, raster upload, publish and QR.\n";
    } finally { $token->accessToken->delete(); }
} elseif ($mode === 'status') {
    $r = json_decode(file_get_contents($recordFile),true);
    $page = App\Models\BioPage::findOrFail($r['page_id']);
    $stats = app(App\Services\BioAnalytics::class)->summary($page,7);
    $result = ['username'=>$r['username'],'status'=>$page->status,'views'=>$stats['views'],'clicks'=>$stats['clicks'],'visitor_days'=>$stats['visitor_days'],'engagement_rate'=>$stats['engagement_rate'],'last_updated'=>$stats['last_updated'],'avatar_exists'=>Illuminate\Support\Facades\Storage::disk('local')->exists($r['avatar']),'analytics_configured'=>$stats['configured'],'queue'=>config('queue.default'),'pending_analytics_jobs'=>Illuminate\Support\Facades\DB::table('jobs')->where('queue','analytics')->count(),'failed_jobs'=>Illuminate\Support\Facades\DB::table('failed_jobs')->count(),'raw_probe_events'=>Illuminate\Support\Facades\DB::table('bio_page_events')->where('bio_page_id',$page->id)->count()];
    file_put_contents(__DIR__.'/probe-status.json',json_encode($result));
    echo json_encode($result).PHP_EOL;
} elseif ($mode === 'cleanup') {
    if (is_file(__DIR__.'/probe-cleanup.done')) { exit; }
    $r = json_decode(file_get_contents($recordFile),true);
    $user = App\Models\User::where('id',$r['user_id'])->where('email',$r['email'])->first();
    if ($user && preg_match('/^deploy-[a-f0-9]{10}@example\.invalid$/',$user->email)) {
        Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            App\Models\BioPage::where('user_id',$user->id)->update(['published_revision_id'=>null]);
            App\Models\BioPage::where('user_id',$user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        });
        if (isset($r['avatar']) && preg_match('~^bio-avatars/[a-f0-9-]{36}\.webp$~',$r['avatar'])) { Illuminate\Support\Facades\Storage::disk('local')->delete($r['avatar']); }
    }
    file_put_contents(__DIR__.'/probe-cleanup.done','removed isolated deployment account/page/avatar');
    echo "Temporary probe account, page and avatar removed.\n";
} else { exit(1); }
