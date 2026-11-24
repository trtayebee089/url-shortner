<?php
// Restores a fresh backup only into a private filesystem copy and rr1103_ SQL tables.
if (PHP_SAPI !== 'cli' || !str_starts_with(__DIR__, '/home/u246888667/domains/247.bd/bio-release-')) { exit(1); }
ini_set('memory_limit','512M');
$root='/home/u246888667/domains/247.bd/public_html/api';
require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$dir=__DIR__.'/backup/release-readiness';if(!is_dir($dir)){mkdir($dir,0700,true);}chmod($dir,0700);
$lock=fopen($dir.'/restore.lock','c');if(!flock($lock,LOCK_EX|LOCK_NB)){exit;}
if(is_file($dir.'/restore.done')){echo file_get_contents($dir.'/result.json');exit;}
$pdo=Illuminate\Support\Facades\DB::connection()->getPdo();$prefix='rr1103_';
$tables=$pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
foreach($tables as $table){if(str_starts_with($table,$prefix)){throw new RuntimeException('Restore namespace already exists; refusing to overwrite.');}}
$quote=fn($name)=>'`'.str_replace('`','``',$name).'`';
if(!is_file($dir.'/database.sql')){
 $out=fopen($dir.'/database.sql.partial','wb');chmod($dir.'/database.sql.partial',0600);fwrite($out,"SET FOREIGN_KEY_CHECKS=0;\n");$pdo->beginTransaction();
 try{
  foreach($tables as $table){$q=$quote($table);fwrite($out,$pdo->query('SHOW CREATE TABLE '.$q)->fetch(PDO::FETCH_NUM)[1].";\n");
   $columns=array_column(array_filter($pdo->query('SHOW FULL COLUMNS FROM '.$q)->fetchAll(PDO::FETCH_ASSOC),fn($c)=>!preg_match('/VIRTUAL GENERATED|STORED GENERATED|PERSISTENT/i',$c['Extra'])),'Field');$list=implode(',',array_map($quote,$columns));
   foreach($pdo->query('SELECT '.$list.' FROM '.$q) as $row){$values=[];foreach($columns as $name){$values[]=$row[$name]===null?'NULL':$pdo->quote((string)$row[$name]);}fwrite($out,'INSERT INTO '.$q.' ('.$list.') VALUES ('.implode(',',$values).");\n");}
  }$pdo->commit();fwrite($out,"SET FOREIGN_KEY_CHECKS=1;\n-- BACKUP COMPLETE\n");fclose($out);rename($dir.'/database.sql.partial',$dir.'/database.sql');
 }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}fclose($out);throw $e;}
}
if(!is_file($dir.'/api.zip')){
 $zip=new ZipArchive();if($zip->open($dir.'/api.zip.partial',ZipArchive::CREATE)!==true){throw new RuntimeException('Cannot create backup archive');}
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $entry){if($entry->isFile()&&!$entry->isLink()){$zip->addFile($entry->getPathname(),substr($entry->getPathname(),strlen($root)+1));}}
 $zip->close();rename($dir.'/api.zip.partial',$dir.'/api.zip');chmod($dir.'/api.zip',0600);
}
$restore=$dir.'/restored-api';if(!is_dir($restore)){mkdir($restore,0700);}
$zip=new ZipArchive();if($zip->open($dir.'/api.zip')!==true){throw new RuntimeException('Backup zip unreadable');}$restoredFiles=0;$storageFiles=0;
for($i=0;$i<$zip->numFiles;$i++){$stat=$zip->statIndex($i);$name=$stat['name'];if(str_contains($name,'..')||str_starts_with($name,'/')||str_contains($name,'\\')){throw new RuntimeException('Unsafe archive path');}
 $destination=$restore.'/'.$name;if(str_ends_with($name,'/')){continue;}if(!is_dir(dirname($destination))){mkdir(dirname($destination),0700,true);}$bytes=$zip->getFromIndex($i);if($bytes===false||hash('crc32b',$bytes)!==sprintf('%08x',$stat['crc'])){throw new RuntimeException('Archive integrity mismatch');}file_put_contents($destination,$bytes);chmod($destination,0600);if(hash_file('sha256',$destination)!==hash('sha256',$bytes)){throw new RuntimeException('Restored file hash mismatch');}$restoredFiles++;if(str_starts_with($name,'storage/')){$storageFiles++;}}
$zip->close();if(!is_file($restore.'/.env')||!is_file($restore.'/vendor/autoload.php')||!is_file($restore.'/artisan')){throw new RuntimeException('Incomplete full code/environment restore');}
function sqlStatements(string $sql):Generator {
 $buffer='';$state=null;$n=strlen($sql);
 for($i=0;$i<$n;$i++){$ch=$sql[$i];$buffer.=$ch;if($state!==null){if($ch==='\\'&&$state!=='`'&&$i+1<$n){$buffer.=$sql[++$i];continue;}if($ch===$state){if($i+1<$n&&$sql[$i+1]===$state){$buffer.=$sql[++$i];}else{$state=null;}}}elseif($ch==="'"||$ch==='"'||$ch==='`'){$state=$ch;}elseif($ch===';'){yield trim($buffer);$buffer='';}}
}
$created=[];$expected=[];$verified=0;$rows=0;
try{
 $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
 foreach(sqlStatements(file_get_contents($dir.'/database.sql')) as $statement){
  if(preg_match('/^SET FOREIGN_KEY_CHECKS=/',$statement)){continue;}
  if(preg_match('/^CREATE TABLE `([^`]+)`/',$statement,$m)){$table=$m[1];if(!in_array($table,$tables,true)){throw new RuntimeException('Unexpected backup table');}$shadow=$prefix.$table;
   $statement=preg_replace('/^CREATE TABLE `[^`]+`/','CREATE TABLE '.$quote($shadow),$statement,1);
   $statement=preg_replace_callback('/REFERENCES `([^`]+)`/',function($m)use($tables,$prefix,$quote){if(!in_array($m[1],$tables,true)){throw new RuntimeException('Unexpected foreign target');}return 'REFERENCES '.$quote($prefix.$m[1]);},$statement);
   $statement=preg_replace_callback('/CONSTRAINT `([^`]+)`/',fn($m)=>'CONSTRAINT '.$quote($prefix.substr($m[1],0,44).'_'.substr(hash('sha256',$m[1]),0,8)),$statement);
   $pdo->exec($statement);$created[]=$shadow;$expected[$table]=0;
  }elseif(preg_match('/^INSERT INTO `([^`]+)`/',$statement,$m)){$table=$m[1];if(!array_key_exists($table,$expected)){throw new RuntimeException('Insert outside restored tables');}$statement=preg_replace('/^INSERT INTO `[^`]+`/','INSERT INTO '.$quote($prefix.$table),$statement,1);$pdo->exec($statement);$expected[$table]++;}
  else{throw new RuntimeException('Unexpected backup SQL statement');}
 }
 foreach($expected as $table=>$count){$actual=(int)$pdo->query('SELECT COUNT(*) FROM '.$quote($prefix.$table))->fetchColumn();if($actual!==$count){throw new RuntimeException('Restored row count mismatch');}$verified++;$rows+=$actual;}
}finally{foreach(array_reverse($created) as $table){if(!str_starts_with($table,$prefix)){throw new RuntimeException('Unsafe cleanup target');}$pdo->exec('DROP TABLE IF EXISTS '.$quote($table));}$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}
$result=['passed'=>true,'sql_tables_restored_and_verified'=>$verified,'sql_row_counts_match'=>true,'shadow_tables_removed'=>true,'code_files_restored_and_hash_verified'=>$restoredFiles,'storage_files_restored_and_hash_verified'=>$storageFiles,'environment_restored_privately'=>true,'backup_sql_sha256'=>hash_file('sha256',$dir.'/database.sql'),'backup_api_sha256'=>hash_file('sha256',$dir.'/api.zip'),'completed_utc'=>gmdate('c')];
file_put_contents($dir.'/result.json',json_encode($result));chmod($dir.'/result.json',0600);file_put_contents($dir.'/restore.done','Verified isolated restore.');echo json_encode($result);
