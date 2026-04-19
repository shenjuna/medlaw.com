import fs from 'node:fs/promises';
import path from 'node:path';
import { chromium, devices } from 'playwright';

const baseUrl = process.env.BASE_URL || 'http://localhost:8098';
const outputDir = path.resolve(process.cwd(), 'artifacts/screenshots');

const desktopPages = [
  { route: '/', file: 'ui-revamp-home-desktop.png', fullPage: false },
  { route: '/', file: 'ui-revamp-home-full.png', fullPage: true },
  { route: '/topic/', file: 'ui-revamp-topic-archive-desktop.png', fullPage: false },
  { route: '/product/', file: 'ui-revamp-product-archive-desktop.png', fullPage: false },
  { route: '/topic/glp-1-topic/', file: 'ui-revamp-topic-single-desktop.png', fullPage: false },
  { route: '/case-review/', file: 'ui-revamp-case-review-desktop.png', fullPage: false },
];

const mobilePages = [
  { route: '/', file: 'ui-revamp-home-mobile.png', fullPage: false },
];

async function ensureHttpOk(page, url) {
  const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
  if (!response || !response.ok()) {
    const status = response ? response.status() : 'NO_RESPONSE';
    throw new Error(`Capture failed: ${url} returned status ${status}`);
  }
}

async function captureShots(context, pages) {
  const page = await context.newPage();

  for (const shot of pages) {
    const url = new URL(shot.route, baseUrl).toString();
    await ensureHttpOk(page, url);
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(550);
    const target = path.join(outputDir, shot.file);
    await page.screenshot({ path: target, fullPage: shot.fullPage });
    console.log(`Saved: ${target}`);
  }

  await page.close();
}

async function main() {
  await fs.mkdir(outputDir, { recursive: true });

  const browser = await chromium.launch({ headless: true });

  try {
    const desktopContext = await browser.newContext({
      viewport: { width: 1664, height: 980 },
    });
    await captureShots(desktopContext, desktopPages);
    await desktopContext.close();

    const mobileContext = await browser.newContext({
      ...devices['iPhone 13'],
    });
    await captureShots(mobileContext, mobilePages);
    await mobileContext.close();
  } finally {
    await browser.close();
  }
}

main().catch((error) => {
  console.error(error instanceof Error ? error.message : error);
  process.exit(1);
});
