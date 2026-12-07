// ΑΡΙΑΔΝΗ's browser tests against a running copy (APP_URL, default http://localhost:8088) reading an archive with
// at least one year. EVIDENCE=<task> saves screenshots to docs/reports/img/<task>/, MANUAL=1 to docs/manual/img/.
const { defineConfig } = require('@playwright/test');
module.exports = defineConfig({
  testDir: './tests',
  timeout: 60000,
  use: { baseURL: process.env.APP_URL || 'http://localhost:8088', viewport: { width: 1440, height: 900 }, locale: 'el-GR' },
  reporter: [['list']],
});
