<?php
if(PHP_SAPI!=='cli'||!str_starts_with(__DIR__,'/home/u246888667/domains/247.bd/bio-release-')){exit(1);}
$root='/home/u246888667/domains/247.bd/public_html/api';require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r=json_decode(file_get_contents(__DIR__.'/release-fixture.json'),true);$page=App\Models\BioPage::where('id',$r['page_id'])->where('user_id',$r['user_id'])->firstOrFail();$summary=app(App\Services\BioAnalytics::class)->summary($page,7);
$result=['passed'=>$summary['views']>0&&$summary['clicks']>0,'views'=>$summary['views'],'clicks'=>$summary['clicks'],'configured'=>$summary['configured'],'pending_analytics_jobs'=>Illuminate\Support\Facades\DB::table('jobs')->where('queue','analytics')->count(),'failed_jobs'=>Illuminate\Support\Facades\DB::table('failed_jobs')->count()];file_put_contents(__DIR__.'/release-analytics.json',json_encode($result));echo json_encode($result);
