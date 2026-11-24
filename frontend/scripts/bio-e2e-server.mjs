import { spawn, spawnSync } from 'node:child_process'
import { mkdirSync, mkdtempSync, writeFileSync, readFileSync, realpathSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { resolve, join } from 'node:path'
import { randomBytes } from 'node:crypto'

const root=resolve('..'), backend=join(root,'backend'), temp=mkdtempSync(join(realpathSync.native(tmpdir()),'247bio-e2e-'))
const php=process.env.BIO_TEST_PHP || 'php'
const database=join(temp,'bio.sqlite');writeFileSync(database,'')
const inherited=Object.fromEntries(['PATH','SystemRoot','WINDIR','TEMP','TMP','COMSPEC'].filter(k=>process.env[k]).map(k=>[k,process.env[k]]))
const env={...inherited,DB_URL:'',DATABASE_URL:'',APP_ENV:'testing',APP_DEBUG:'false',APP_KEY:`base64:${randomBytes(32).toString('base64')}`,APP_URL:'http://127.0.0.1:8017',FRONTEND_URL:'http://127.0.0.1:3017',SHORT_URL_DOMAIN:'http://127.0.0.1:3017',DB_CONNECTION:'sqlite',DB_DATABASE:database,QUEUE_CONNECTION:'database',CACHE_STORE:'database',CACHE_PREFIX:`bio-e2e-${randomBytes(8).toString('hex')}`,SESSION_DRIVER:'array',MAIL_MAILER:'log',LOG_CHANNEL:'single',BIO_PAGES_ENABLED:'true',BIO_ANALYTICS_HASH_KEY:randomBytes(32).toString('hex'),CORS_ALLOWED_ORIGINS:'http://127.0.0.1:3017',RATE_LIMIT_API:'1000',RATE_LIMIT_AUTH:'100',RATE_LIMIT_ABUSE_REPORTS:'100',ANALYTICS_HASH_KEY:randomBytes(32).toString('hex')}
mkdirSync('test-results',{recursive:true});writeFileSync('test-results/bio-env.json',JSON.stringify(env))
const migrated=spawnSync(php,['artisan','migrate','--no-interaction'],{cwd:backend,env,stdio:'inherit'})
if(migrated.status!==0)process.exit(migrated.status||1)
const api=spawn(php,['-S','127.0.0.1:8017','-t','public','public/index.php'],{cwd:backend,env,stdio:'inherit',windowsHide:true})
const api2=spawn(php,['-S','127.0.0.1:8018','-t','public','public/index.php'],{cwd:backend,env,stdio:'inherit',windowsHide:true})
const ui=spawn(process.execPath,process.env.BIO_TEST_DEV?['node_modules/nuxt/bin/nuxt.mjs','dev','--host','127.0.0.1','--port','3017']:['.output/server/index.mjs'],{env:{...process.env,HOST:'127.0.0.1',PORT:'3017',NUXT_API_BASE:'http://127.0.0.1:8017/api/v1',NUXT_PUBLIC_API_BASE:'http://127.0.0.1:8017/api/v1',NUXT_PUBLIC_SITE_URL:'http://127.0.0.1:3017',NUXT_PUBLIC_SHORT_URL_DOMAIN:'http://127.0.0.1:3017',NUXT_PUBLIC_SUPPORT_EMAIL:'support@247.bd',NUXT_PUBLIC_ABUSE_EMAIL:'support@247.bd'},stdio:'inherit',windowsHide:true})
let nginx
if(process.env.BIO_TEST_NGINX){
  const prefix=join(temp,'nginx').replaceAll('\\','/')+'/'
  mkdirSync(join(prefix,'logs'),{recursive:true});mkdirSync(join(prefix,'temp'),{recursive:true})
  const server=readFileSync(join(root,'deploy/nginx/local.conf'),'utf8').replace('listen 80;','listen 127.0.0.1:8019;').replaceAll('backend:8000','127.0.0.1:8017').replaceAll('frontend:3000','127.0.0.1:3017').replace("img-src 'self' data:;","img-src 'self' data: http://127.0.0.1:8017;").replace("connect-src 'self'", "connect-src 'self' http://127.0.0.1:8017")
  const conf=join(prefix,'nginx.conf');writeFileSync(conf,`worker_processes 1;
pid logs/nginx.pid;
error_log logs/error.log;
events { worker_connections 128; }
http { ${server} }`)
  const args=['-p',prefix,'-c','nginx.conf']
  const checked=spawnSync(process.env.BIO_TEST_NGINX,[...args,'-t'],{stdio:'inherit',windowsHide:true})
  if(checked.status!==0){api.kill();api2.kill();ui.kill();process.exit(1)}
  nginx=spawn(process.env.BIO_TEST_NGINX,[...args,'-g','daemon off;'],{stdio:'inherit',windowsHide:true})
  process.on('exit',()=>spawnSync(process.env.BIO_TEST_NGINX,[...args,'-s','quit'],{windowsHide:true}))
}
const cleanup=()=>{nginx?.kill();api.kill();api2.kill();ui.kill()}
process.on('SIGTERM',cleanup);process.on('SIGINT',cleanup);process.on('exit',cleanup)
api.on('exit',code=>{if(code)process.exit(code)});ui.on('exit',code=>{if(code)process.exit(code)})
