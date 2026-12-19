<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root='/home/u246888667/domains/247.bd/public_html/api';
if (!str_starts_with(__DIR__, '/home/u246888667/domains/247.bd/bio-release-')) { exit(1); }
if (is_file(__DIR__.'/auth-baseline.done')) { echo file_get_contents(__DIR__.'/auth-baseline.json'); exit; }
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
$r=['php'=>PHP_VERSION,'hash_driver'=>config('hashing.driver'),'bcrypt_rounds'=>config('hashing.bcrypt.rounds'),'mail_driver'=>config('mail.default'),'smtp_timeout'=>config('mail.mailers.smtp.timeout'),'queue'=>config('queue.default')];
$start=microtime(true); DB::select('select 1'); $r['database_ms']=round((microtime(true)-$start)*1000);
$password=bin2hex(random_bytes(15)).'Aa!';$email='auth-probe-'.bin2hex(random_bytes(5)).'@example.invalid';
$start=microtime(true);$hash=Hash::make($password);$r['hash_make_ms']=round((microtime(true)-$start)*1000);
$start=microtime(true);Hash::check($password,$hash);$r['hash_check_ms']=round((microtime(true)-$start)*1000);
Notification::fake();
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
$start=microtime(true);
$req=Illuminate\Http\Request::create('https://api.247.bd/api/v1/auth/register','POST',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json','REMOTE_ADDR'=>'127.0.0.1'],json_encode(['name'=>'Isolated auth timing probe','email'=>$email,'password'=>$password,'password_confirmation'=>$password]));
$res=$kernel->handle($req);$kernel->terminate($req,$res);$r['register_without_mail_ms']=round((microtime(true)-$start)*1000);$r['register_status']=$res->getStatusCode();
$user=App\Models\User::where('email',$email)->first();
try {
 if ($user) {
  $user->forceFill(['email_verified_at'=>now()])->save();
  $curl=curl_init('https://api.247.bd/api/v1/auth/login');curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['email'=>$email,'password'=>$password]),CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);
  $body=curl_exec($curl);$r['http_login_status']=curl_getinfo($curl,CURLINFO_HTTP_CODE);$r['http_login_ms']=round(curl_getinfo($curl,CURLINFO_TOTAL_TIME)*1000);$token=json_decode($body ?: '{}',true)['data']['token']??null;curl_close($curl);
  if ($token) { $curl=curl_init('https://api.247.bd/api/v1/dashboard');curl_setopt_array($curl,[CURLOPT_HTTPHEADER=>['Accept: application/json','Authorization: Bearer '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);curl_exec($curl);$r['http_dashboard_status']=curl_getinfo($curl,CURLINFO_HTTP_CODE);$r['http_dashboard_ms']=round(curl_getinfo($curl,CURLINFO_TOTAL_TIME)*1000);curl_close($curl); }
 }
} finally { if($user) { $user->tokens()->delete(); $user->delete(); } }
if ($r['mail_driver']==='smtp') {
 $host=config('mail.mailers.smtp.host');$port=(int)config('mail.mailers.smtp.port');$scheme=config('mail.mailers.smtp.scheme');$start=microtime(true);$socket=@stream_socket_client(($scheme==='smtps'?'ssl://':'tcp://').$host.':'.$port,$errNo,$errText,5);$r['smtp_connect_ms']=round((microtime(true)-$start)*1000);$r['smtp_connected']=(bool)$socket;if($socket){fclose($socket);}
}
$r['probe_removed']=!App\Models\User::where('email',$email)->exists();
file_put_contents(__DIR__.'/auth-baseline.json',json_encode($r));chmod(__DIR__.'/auth-baseline.json',0600);file_put_contents(__DIR__.'/auth-baseline.done','done');echo json_encode($r);
