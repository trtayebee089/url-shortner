<?php
// CLI-only acceptance fixture. Contains no deployed passwords or tokens.
if (PHP_SAPI !== 'cli' || !str_starts_with(__DIR__, '/home/u246888667/domains/247.bd/bio-release-')) { exit(1); }
$root='/home/u246888667/domains/247.bd/public_html/api';
require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\User;
use App\Models\BioPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
$mode=$argv[1]??'status';$file=__DIR__.'/release-fixture.json';
function saveFixture(array $r):void {global $file;file_put_contents($file,json_encode($r));chmod($file,0600);}
function httpCall(string $method,string $url,?array $body=null,?string $token=null,bool $multipart=false):array {
 $c=curl_init($url);$headers=['Accept: application/json','User-Agent: 247URL-Release-Acceptance/1.0'];if($token){$headers[]='Authorization: Bearer '.$token;}
 if($body!==null&&!$multipart){$headers[]='Content-Type: application/json';}
 curl_setopt_array($c,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers]);if($body!==null){curl_setopt($c,CURLOPT_POSTFIELDS,$multipart?$body:json_encode($body));}
 $content=curl_exec($c);$r=['status'=>curl_getinfo($c,CURLINFO_HTTP_CODE),'ms'=>round(curl_getinfo($c,CURLINFO_TOTAL_TIME)*1000),'json'=>json_decode($content?:'{}',true),'body'=>$content];$err=curl_errno($c);curl_close($c);if($err){throw new RuntimeException('HTTP transport failure '.$err);}return $r;
}
function api(string $method,string $path,?array $data=null,?string $token=null,bool $multipart=false):array {
 $r=httpCall($method,'https://api.247.bd/api/v1/'.$path,$data,$token,$multipart);if($r['status']>=300){throw new RuntimeException('Acceptance API '.$path.' returned '.$r['status']);}return $r;
}
function ownerToken(array &$r):string {$login=api('POST','auth/login',['email'=>$r['email'],'password'=>$r['password']]);$r['login_ms']=$login['ms'];$r['token']=$login['json']['data']['token'];saveFixture($r);return $r['token'];}
function publicStatus(string $username):int {return httpCall('GET','https://247.bd/@'.$username)['status'];}
function outboundStatus(string $username,string $key):int {return httpCall('GET','https://api.247.bd/@'.$username.'/out/'.$key)['status'];}
if($mode==='setup'){
 if(is_file($file)){echo "Release fixture already registered.\n";exit;}
 $base=getenv('RELEASE_TEST_EMAIL');if(!$base||!filter_var($base,FILTER_VALIDATE_EMAIL)){throw new RuntimeException('Set RELEASE_TEST_EMAIL to a monitored plus-address-capable inbox.');}[$local,$domain]=explode('@',$base,2);$suffix=bin2hex(random_bytes(4));$r=['email'=>$local.'+247release1103'.$suffix.'@'.$domain,'password'=>bin2hex(random_bytes(24)).'Aa1!','username'=>'release-check-'.$suffix];saveFixture($r);
 $response=api('POST','auth/register',['name'=>'247URL release verification','email'=>$r['email'],'password'=>$r['password'],'password_confirmation'=>$r['password']]);
 $r['user_id']=$response['json']['data']['user']['id'];$r['token']=$response['json']['data']['token'];$r['registration_ms']=$response['ms'];saveFixture($r);
 echo json_encode(['registration_status'=>$response['status'],'registration_ms'=>$r['registration_ms'],'verification_queued'=>true,'username'=>$r['username']]);
}elseif($mode==='publish'){
 $r=json_decode(file_get_contents($file),true);$u=User::findOrFail($r['user_id']);if(!$u->hasVerifiedEmail()){echo "Waiting for the real inbox verification link.\n";exit;}
 if(isset($r['page_id'])){echo json_encode(['url'=>'https://247.bd/@'.$r['username'],'already_published'=>true]);exit;}
 $token=ownerToken($r);$page=api('POST','bio-page',['username'=>$r['username']],$token)['json']['data'];
 $doc=app(App\Services\BioDocument::class)->empty();$doc['profile']['name']='247URL release check';$doc['profile']['bio']='বাংলা ও English · Temporary acceptance profile for Android and iPhone testing.';
 foreach(['Home'=>'https://247.bd/','Features'=>'https://247.bd/features','Contact'=>'https://247.bd/contact'] as $title=>$url){$doc['blocks'][]=['id'=>(string)Illuminate\Support\Str::uuid(),'type'=>'link','order'=>count($doc['blocks']),'visible'=>true,'data'=>['title'=>$title,'url'=>$url]];}
 $doc['profile']['socials'][]=['id'=>(string)Illuminate\Support\Str::uuid(),'platform'=>'website','url'=>'https://247.bd/','visible'=>true];
 $page=api('PATCH','bio-page',['draft_version'=>$page['draft_version'],'document'=>$doc],$token)['json']['data'];
 $img=imagecreatetruecolor(128,128);imagefill($img,0,0,imagecolorallocate($img,36,79,58));$png=__DIR__.'/release-avatar.png';imagepng($img,$png);imagedestroy($img);
 $page=api('POST','bio-page/avatar',['draft_version'=>$page['draft_version'],'avatar'=>new CURLFile($png,'image/png','release.png')],$token,true)['json']['data'];
 api('POST','bio-page/publish',['draft_version'=>$page['draft_version']],$token);$qr=api('GET','bio-page/qr',null,$token);if(!str_contains($qr['body'],'<svg')){throw new RuntimeException('QR invalid');}file_put_contents(__DIR__.'/release-qr.svg',$qr['body']);
 $r['page_id']=BioPage::where('user_id',$u->id)->value('id');$r['block_key']=$doc['blocks'][0]['id'];$r['avatar']=$page['avatar'];$r['published']=true;saveFixture($r);
 $public=['username'=>$r['username'],'url'=>'https://247.bd/@'.$r['username'],'page_status'=>publicStatus($r['username']),'login_ms'=>$r['login_ms'],'registration_ms'=>$r['registration_ms'],'verified_inbox'=>true,'qr'=>true];file_put_contents(__DIR__.'/release-public.json',json_encode($public));echo json_encode($public);
}elseif($mode==='moderate'){
 if(is_file(__DIR__.'/release-moderation.done')){echo file_get_contents(__DIR__.'/release-moderation.json');exit;}
 $r=json_decode(file_get_contents($file),true);$page=BioPage::findOrFail($r['page_id']);$owner=ownerToken($r);
 $report=api('POST','abuse-reports',['bio_username'=>$r['username'],'reason'=>'other','details'=>'Authorized release acceptance test. This is an isolated test profile.']);
 $staff=User::create(['name'=>'Temporary release moderator','email'=>'release-moderator-'.bin2hex(random_bytes(4)).'@example.invalid','password'=>Hash::make(bin2hex(random_bytes(32))),'role'=>'support','status'=>'active']);$staff->forceFill(['email_verified_at'=>now()])->save();
 try{
  if(!$staff->canManage('moderation.manage')){throw new RuntimeException('Support role lacks moderation permission.');}
  $token=$staff->createToken('temporary-release-moderation',['admin'],now()->addMinutes(10))->plainTextToken;
  $inspection=api('GET','admin/bio-pages/'.$page->id,null,$token);$reports=api('GET','admin/abuse-reports',null,$token);$ownReport=DB::table('abuse_reports')->where('bio_page_id',$page->id)->exists();
  api('PATCH','admin/bio-pages/'.$page->id,['action'=>'suspend','reason'=>'Authorized test suspension of release fixture only'],$token);
  $suspendedPage=publicStatus($r['username']);$suspendedOutbound=outboundStatus($r['username'],$r['block_key']);if($suspendedPage!==410||$suspendedOutbound!==410){throw new RuntimeException('Suspension routing failed');}
  api('PATCH','admin/bio-pages/'.$page->id,['action'=>'restore','reason'=>'Authorized test restoration after inspection'],$token);$restored=publicStatus($r['username']);if($restored!==404){throw new RuntimeException('Restoration must leave page unpublished');}
  $history=api('GET','admin/bio-pages/'.$page->id.'/history',null,$token);$audit=DB::table('admin_audit_logs')->where('subject_type','bio_page')->where('subject_id',$page->id)->whereIn('action',['bio.suspend','bio.restore'])->count();
  $saved=api('GET','bio-page',null,$owner)['json']['data'];api('POST','bio-page/publish',['draft_version'=>$saved['draft_version']],$owner);$republished=publicStatus($r['username']);
  $result=['report_status'=>$report['status'],'report_saved'=>$ownReport,'staff_inspect_status'=>$inspection['status'],'staff_report_list_status'=>$reports['status'],'suspended_public'=>$suspendedPage,'suspended_outbound'=>$suspendedOutbound,'restored_unpublished'=>$restored,'moderation_audit_entries'=>$audit,'republished_public'=>$republished];file_put_contents(__DIR__.'/release-moderation.json',json_encode($result));file_put_contents(__DIR__.'/release-moderation.done','passed');echo json_encode($result);
 }finally{$staff->tokens()->delete();$staff->delete();}
}elseif($mode==='status'){
 $r=json_decode(file_get_contents($file),true);$u=User::where('id',$r['user_id']??0)->where('email',$r['email'])->first();echo json_encode(['account_exists'=>(bool)$u,'email_verified'=>(bool)$u?->hasVerifiedEmail(),'username'=>$r['username'],'profile_published'=>isset($r['page_id'])&&BioPage::where('id',$r['page_id'])->value('status')==='published','default_jobs'=>DB::table('jobs')->where('queue','default')->count(),'failed_jobs'=>DB::table('failed_jobs')->count()]);
}elseif($mode==='cleanup'){
 $r=json_decode(file_get_contents($file),true);$u=User::where('id',$r['user_id']??0)->where('email',$r['email'])->first();if($u&&preg_match('/^[^@]+\+247release1103[a-f0-9]{8}@[^@]+$/',$u->email)){
  DB::transaction(function()use($r,$u){if(isset($r['page_id'])){DB::table('admin_audit_logs')->where('subject_type','bio_page')->where('subject_id',$r['page_id'])->delete();DB::table('abuse_reports')->where('bio_page_id',$r['page_id'])->delete();BioPage::where('id',$r['page_id'])->where('user_id',$u->id)->update(['published_revision_id'=>null]);BioPage::where('user_id',$u->id)->delete();}$u->tokens()->delete();$u->delete();});if(isset($r['avatar'])&&preg_match('~^bio-avatars/[a-f0-9-]{36}\.webp$~',$r['avatar'])){Storage::disk('local')->delete($r['avatar']);}
 }file_put_contents(__DIR__.'/release-cleanup.done','Temporary acceptance account, profile, avatar, report and audit rows removed.');echo "Temporary release fixture removed.\n";
}else{exit(1);}
