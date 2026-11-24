import { defineConfig } from '@playwright/test'
export default defineConfig({
  testDir:'./e2e',fullyParallel:false,workers:1,timeout:90000,
  use:{baseURL:'http://127.0.0.1:3017',headless:true,trace:'retain-on-failure',screenshot:'only-on-failure'},
  webServer:{command:'node scripts/bio-e2e-server.mjs',url:'http://127.0.0.1:3017',timeout:90000,reuseExistingServer:false},
  reporter:[['list'],['json',{outputFile:'test-results/bio-report.json'}]],
})
