import { test, expect } from '@playwright/test'
import { readFileSync, writeFileSync } from 'node:fs'
import { spawnSync } from 'node:child_process'
import { resolve } from 'node:path'

function php(args:string[]){const env=JSON.parse(readFileSync('test-results/bio-env.json','utf8'));const r=spawnSync(process.env.BIO_TEST_PHP||'php',args,{cwd:resolve('../backend'),env,encoding:'utf8'});if(r.status!==0)throw new Error(r.stderr||r.stdout);return r.stdout.trim()}
test('authentication forms cannot submit before the frontend loads', async ({ browser }) => {
  const context = await browser.newContext({ javaScriptEnabled: false })
  try {
    const page = await context.newPage()
    await page.goto('/register')
    await expect(page.getByRole('textbox', { name: 'Full name' })).toBeDisabled()
    await expect(page.getByRole('button', { name: 'Create account', exact: true })).toBeDisabled()
    await expect(page.getByText('JavaScript is required to create an account.')).toBeVisible()

    await page.goto('/login')
    await expect(page.getByRole('textbox', { name: 'Email address' })).toBeDisabled()
    await expect(page.getByRole('button', { name: 'Sign in', exact: true })).toBeDisabled()
  }
  finally {
    await context.close()
  }
})

test('complete bio publishing, sharing, analytics, moderation and shortener journey',async({page,browser,request})=>{
  const errors:string[]=[];page.on('pageerror',e=>errors.push(e.message))
  const email=`bio-${Date.now()}@example.test`,password='LocalBioTest!2026'
  await page.goto('/register');await page.locator('#name').fill('Bio Test');await page.locator('#email').fill(email);await page.locator('#password').fill(password);await page.locator('#password-confirmation').fill(password);await page.getByRole('button',{name:'Create account',exact:true}).click();await expect(page).toHaveURL(/verify-email/)
  const verification=php(['tests/bio-e2e-helper.php','verify',email]);await page.goto(verification);await expect(page).toHaveURL(/login/)
  await page.locator('#email').fill(email);await page.locator('#password').fill(password);await page.getByRole('button',{name:'Sign in',exact:true}).click();await expect(page).toHaveURL(/dashboard$/)
  await page.getByRole('link',{name:'My page',exact:true}).click();await page.locator('#bio-username').fill('bio-creator');await page.getByRole('button',{name:'Check availability'}).click();await expect(page.getByText('is available',{exact:false})).toBeVisible();await page.getByRole('button',{name:'Claim username'}).click()
  await page.getByTestId('bio-name').fill('ফাহিম Creator');await page.getByTestId('bio-bio').fill('আমার সব লিংক এক জায়গায়')
  for(let i=0;i<3;i++){await page.getByLabel('Link title',{exact:true}).nth(i).fill(`Link ${i+1}`);await page.getByLabel('Destination URL',{exact:true}).nth(i).fill(`https://example.com/bio-${i+1}?source=bio`)}
  await page.getByRole('button',{name:'+ Add social',exact:true}).click();await page.getByLabel('Profile URL',{exact:true}).fill('https://facebook.com/example')
  const avatarImage=await page.locator('.bio-avatar').screenshot();await page.locator('input[type=file]').setInputFiles({name:'avatar.png',mimeType:'image/png',buffer:avatarImage});await expect(page.getByRole('status').filter({hasText:'Photo updated'})).toBeVisible()
  await page.getByRole('button',{name:'Save draft',exact:true}).click();await expect(page.getByText('Draft saved.',{exact:true})).toBeVisible();await page.reload();await expect(page.getByTestId('bio-name')).toHaveValue('ফাহিম Creator')
  const staleCookie=(await page.context().cookies()).find(c=>c.name==='url_shortener_auth_token')!
  const staleHeaders={Authorization:`Bearer ${decodeURIComponent(staleCookie.value)}`,Accept:'application/json'}
  const saved=(await (await request.get('http://127.0.0.1:8017/api/v1/bio-page',{headers:staleHeaders})).json()).data
  expect((await request.patch('http://127.0.0.1:8017/api/v1/bio-page',{headers:staleHeaders,data:{draft_version:saved.draft_version,document:saved.draft_document}})).ok()).toBe(true)
  await page.getByTestId('bio-bio').fill('Unsaved conflicting change');await page.getByRole('button',{name:'Save draft',exact:true}).click();await expect(page.getByRole('alert').filter({hasText:'A newer draft'})).toBeVisible()
  page.once('dialog',d=>d.accept());await page.getByRole('button',{name:'Reload saved draft'}).click();await expect(page.getByTestId('bio-bio')).toHaveValue('আমার সব লিংক এক জায়গায়')
  await page.getByRole('button',{name:'Design',exact:false}).click();await page.getByRole('button',{name:'Apply In bloom template',exact:true}).click();await page.getByRole('button',{name:'Publish',exact:true}).click();await expect(page.getByRole('heading',{name:'Your page is live!'})).toBeVisible()
  await page.context().grantPermissions(['clipboard-read','clipboard-write']);await page.getByRole('button',{name:'Copy link',exact:true}).click();await expect(page.getByRole('status').filter({hasText:'Link copied'})).toBeVisible()
  const download=page.waitForEvent('download');await page.getByRole('button',{name:'Download QR'}).click();expect((await download).suggestedFilename()).toMatch(/\.svg$/)
  const context=await browser.newContext(),visitor=await context.newPage()
  const response=await visitor.goto('/@bio-creator');expect(response?.status()).toBe(200);await expect(visitor.getByRole('heading',{name:'ফাহিম Creator'})).toBeVisible();expect(await visitor.locator('.bio-link').count()).toBe(3)
  if(process.env.BIO_TEST_NGINX){
    const edge='http://127.0.0.1:8019'
    const edgePage=await visitor.goto(`${edge}/@bio-creator`);expect(edgePage?.status()).toBe(200);await expect(visitor.getByRole('heading',{name:'ফাহিম Creator'})).toBeVisible();await expect(visitor.locator('.bio-avatar')).toHaveJSProperty('naturalWidth',88)
    const edgeAction=await visitor.locator('.bio-link').first().getAttribute('href');expect((await request.get(edge+edgeAction,{maxRedirects:0})).status()).toBe(302)
    expect((await request.get(edge+'/login')).status()).toBe(200);expect((await request.get(edge+'/dashboard/bio')).headers()['x-robots-tag']).toContain('noindex')
    const plain=await request.post('http://127.0.0.1:8017/api/v1/links',{data:{destination_url:'https://example.com/edge',custom_alias:'EdgeCase'}});expect(plain.status()).toBe(201)
    const upper=await request.get(edge+'/EdgeCase?from=edge',{maxRedirects:0});expect(upper.status()).toBe(302);expect(upper.headers().location).toBe('https://example.com/edge?from=edge');expect((await request.get(edge+'/edgecase',{maxRedirects:0})).status()).toBe(404)
    console.log('BIO_NGINX_ROUTES','SSR, avatar, outbound precedence, login, dashboard noindex, case-sensitive aliases, query preservation passed')
    await visitor.goto('/@bio-creator')
  }
  const html=await (await request.get('/@bio-creator')).text();expect(html).toContain('ফাহিম Creator');expect(html).toContain('Link 1');expect(html).toContain('og:image')
  const image=await request.get('/@bio-creator/og.png');expect(image.status()).toBe(200);expect(image.headers()['content-type']).toContain('image/png');writeFileSync('test-results/bio-og.png',await image.body())
  const perfContext=await browser.newContext({viewport:{width:390,height:844}})
  const perfPage=await perfContext.newPage()
  await perfPage.addInitScript(()=>{(window as any).__bioPerf={lcp:0,cls:0};new PerformanceObserver(list=>{for(const e of list.getEntries())(window as any).__bioPerf.lcp=e.startTime}).observe({type:'largest-contentful-paint',buffered:true});new PerformanceObserver(list=>{for(const e of list.getEntries() as any)if(!e.hadRecentInput)(window as any).__bioPerf.cls+=e.value}).observe({type:'layout-shift',buffered:true})})
  const cdp=await perfContext.newCDPSession(perfPage)
  await cdp.send('Network.enable');await cdp.send('Network.emulateNetworkConditions',{offline:false,latency:150,downloadThroughput:200000,uploadThroughput:93750});await cdp.send('Emulation.setCPUThrottlingRate',{rate:4})
  await perfPage.goto('/@bio-creator',{waitUntil:'networkidle'});await perfPage.waitForTimeout(1500)
  const performance=await perfPage.evaluate(()=>(window as any).__bioPerf)
  await test.info().attach('mobile-performance',{body:JSON.stringify({conditions:'390x844, 150ms RTT, 1.6Mbps down, 750Kbps up, 4x CPU slowdown, cold browser context',...performance}),contentType:'application/json'})
  console.log('BIO_MOBILE_PERFORMANCE',JSON.stringify(performance));await perfContext.close()
  const actions=await visitor.locator('.bio-link').evaluateAll(els=>els.map(el=>(el as HTMLAnchorElement).getAttribute('href')!))
  // Follow both real redirect hops without leaving the local environment for an external site.
  for(let i=0;i<3;i++){const handoff=await context.request.get(actions[i]!,{maxRedirects:0});expect(handoff.status()).toBe(302);const redirect=await context.request.get(handoff.headers().location!,{maxRedirects:0});expect(redirect.status()).toBe(302);expect(redirect.headers().location).toBe(`https://example.com/bio-${i+1}?source=bio`)}
  php(['artisan','queue:work','database','--queue=analytics,default','--stop-when-empty','--tries=1'])
  await page.goto('/dashboard/bio-insights');await expect(page.getByText('No activity yet.',{exact:false})).toHaveCount(0);await expect(page.getByText('Link 1',{exact:true})).toBeVisible()
  await page.goto('/dashboard/bio');await page.getByTestId('bio-name').fill('Updated name');await page.getByRole('button',{name:'Save draft',exact:true}).click();await visitor.reload();await expect(visitor.getByRole('heading',{name:'ফাহিম Creator'})).toBeVisible();await page.getByRole('button',{name:'Update published page'}).click();await visitor.reload();await expect(visitor.getByRole('heading',{name:'Updated name'})).toBeVisible()
  // Responsive editor/public checks and measured public LCP/CLS are captured below.
  const sizes=[360,390,768,1024,1440]
  const metrics=[]
  for(const width of sizes){await visitor.setViewportSize({width,height:900});await visitor.reload();await expect.poll(()=>visitor.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBe(true);await visitor.screenshot({path:`test-results/bio-public-${width}.png`,fullPage:true});await page.setViewportSize({width,height:900});await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBe(true);if(width<1024){await page.getByRole('button',{name:'Preview',exact:true}).click();await expect(page.locator('.bio-preview')).toBeVisible();await page.getByRole('button',{name:'Edit',exact:true}).click()}await page.screenshot({path:`test-results/bio-editor-${width}.png`,fullPage:true});metrics.push({width,overflow:false})}
  await visitor.getByRole('button',{name:'Report page',exact:true}).click();await visitor.getByRole('button',{name:'Send report'}).click();await expect(visitor.getByRole('status').filter({hasText:'Report received'})).toBeVisible()
  const cookie=await page.context().cookies();const ownerToken=cookie.find(c=>c.name==='url_shortener_auth_token')!.value
  const ownerHeaders={Authorization:`Bearer ${decodeURIComponent(ownerToken)}`}
  const staff=php(['tests/bio-e2e-helper.php','staff']),staffHeaders={Authorization:`Bearer ${staff}`}
  const pages=await (await request.get('http://127.0.0.1:8017/api/v1/admin/bio-pages',{headers:staffHeaders})).json();expect(pages.data.data[0].username).toBe('bio-creator')
  const staffContext=await browser.newContext()
  await staffContext.addCookies([{name:'url_shortener_auth_token',value:encodeURIComponent(staff),url:'http://127.0.0.1:3017'}])
  const staffPage=await staffContext.newPage();await staffPage.goto('/admin/moderation')
  await expect(staffPage.getByText('@bio-creator',{exact:true}).first()).toBeVisible()
  await staffPage.getByRole('button',{name:'Inspect / history',exact:true}).first().click();await expect(staffPage.getByRole('dialog')).toBeVisible()
  await staffPage.getByLabel('Reason for suspension').fill('Local browser test');await staffPage.getByRole('button',{name:'Suspend page',exact:true}).click();await expect(staffPage.getByRole('dialog')).toHaveCount(0)
  expect((await request.get('/@bio-creator')).status()).toBe(410)
  expect((await request.get(`http://127.0.0.1:8017${actions[0]}`)).status()).toBe(410)
  await staffPage.getByRole('button',{name:'Inspect / history',exact:true}).first().click();await expect(staffPage.getByText('bio.suspend',{exact:true})).toBeVisible()
  await staffPage.getByLabel('Reason for restoration').fill('Reviewed in test');await staffPage.getByRole('button',{name:'Restore page',exact:true}).click();await expect(staffPage.getByRole('dialog')).toHaveCount(0);await staffContext.close()
  await page.setViewportSize({width:1440,height:900});await page.reload();await page.getByRole('button',{name:'Update published page'}).click()
  page.once('dialog',d=>d.accept());await page.getByRole('button',{name:'Unpublish',exact:true}).click();await expect(page.getByText('Page unpublished.',{exact:true})).toBeVisible();expect((await request.get('/@bio-creator')).status()).toBe(404)
  const link=await (await request.post('http://127.0.0.1:8017/api/v1/links',{headers:ownerHeaders,data:{destination_url:'https://example.com/short',custom_alias:'BioRegression'}})).json();expect(link.data.short_code).toBe('BioRegression')
  const ordinary=await request.get('/BioRegression?campaign=check',{maxRedirects:0});expect(ordinary.status()).toBe(302);const resolved=await request.get(ordinary.headers().location!,{maxRedirects:0});expect(resolved.headers().location).toBe('https://example.com/short?campaign=check')
  expect(errors).toEqual([])
  await test.info().attach('responsive-results',{body:JSON.stringify(metrics),contentType:'application/json'})
  await context.close()
})


test('simultaneous case-insensitive username claims across independent API processes',async({request})=>{
  const suffix=Date.now(),tokens:string[]=[]
  for(let i=0;i<2;i++){
    const email=`race-${suffix}-${i}@example.test`
    const response=await request.post('http://127.0.0.1:8017/api/v1/auth/register',{data:{name:'Race tester',email,password:'RacePassword!2026',password_confirmation:'RacePassword!2026'}})
    expect(response.status()).toBe(201);tokens.push((await response.json()).data.token)
    const verification=php(['tests/bio-e2e-helper.php','verify',email]);expect((await request.get(verification,{maxRedirects:0})).status()).toBe(302)
  }
  const results=await Promise.all([8017,8018].map((port,i)=>request.post(`http://127.0.0.1:${port}/api/v1/bio-page`,{headers:{Authorization:`Bearer ${tokens[i]}`,Accept:'application/json'},data:{username:i===0?'RaceUser':'RACEUSER'}})))
  expect(results.map(r=>r.status()).sort()).toEqual([201,409])
})
