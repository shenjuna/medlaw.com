import fs from "node:fs";
import path from "node:path";
import { chromium } from "playwright";

const BASE_URL = process.env.BASE_URL || "http://localhost:8098";
const startedAt = new Date();
const ts = startedAt.toISOString().replace(/[:.]/g, "-");
const reportDir = path.join(process.cwd(), "reports", "perf", ts);
fs.mkdirSync(reportDir, { recursive: true });

const budgets = {
  ttfbMs: 800,
  lcpMs: 2500,
  cls: 0.1,
  transferBytes: 2_000_000
};

const targets = [
  { name: "home", url: `${BASE_URL}/` },
  { name: "case-review", url: `${BASE_URL}/case-review/` },
  { name: "zh-home", url: `${BASE_URL}/zh/` }
];

function installVitalsObserver(page) {
  return page.addInitScript(() => {
    window.__medlawVitals = { lcp: 0, cls: 0 };

    try {
      new PerformanceObserver((list) => {
        const entries = list.getEntries();
        const latest = entries[entries.length - 1];
        if (latest) window.__medlawVitals.lcp = latest.startTime;
      }).observe({ type: "largest-contentful-paint", buffered: true });
    } catch {}

    try {
      new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
          if (!entry.hadRecentInput) {
            window.__medlawVitals.cls += entry.value;
          }
        }
      }).observe({ type: "layout-shift", buffered: true });
    } catch {}
  });
}

async function measureTarget(browser, target) {
  const page = await browser.newPage();
  await installVitalsObserver(page);
  await page.goto(target.url, { waitUntil: "load", timeout: 60000 });
  await page.waitForTimeout(1200);

  const result = await page.evaluate(() => {
    const nav = performance.getEntriesByType("navigation")[0];
    const resources = performance.getEntriesByType("resource");
    const transferBytes = resources.reduce((sum, item) => sum + (item.transferSize || 0), 0);
    return {
      ttfbMs: nav ? nav.responseStart : 0,
      domContentLoadedMs: nav ? nav.domContentLoadedEventEnd : 0,
      loadEventMs: nav ? nav.loadEventEnd : 0,
      transferBytes,
      lcpMs: window.__medlawVitals?.lcp || 0,
      cls: window.__medlawVitals?.cls || 0
    };
  });

  await page.close();
  return { ...target, ...result };
}

function evaluatePass(m) {
  const checks = {
    ttfb: m.ttfbMs <= budgets.ttfbMs,
    lcp: m.lcpMs <= budgets.lcpMs,
    cls: m.cls <= budgets.cls,
    transfer: m.transferBytes <= budgets.transferBytes
  };
  return {
    checks,
    passed: Object.values(checks).every(Boolean)
  };
}

async function main() {
  const browser = await chromium.launch({ headless: true });
  const measurements = [];
  try {
    for (const target of targets) {
      measurements.push(await measureTarget(browser, target));
    }
  } finally {
    await browser.close();
  }

  const evaluated = measurements.map((m) => ({ ...m, ...evaluatePass(m) }));
  const summary = {
    total: evaluated.length,
    passed: evaluated.filter((x) => x.passed).length,
    failed: evaluated.filter((x) => !x.passed).length
  };

  const json = {
    startedAt: startedAt.toISOString(),
    completedAt: new Date().toISOString(),
    baseUrl: BASE_URL,
    budgets,
    summary,
    pages: evaluated
  };

  const jsonPath = path.join(reportDir, "perf-report.json");
  fs.writeFileSync(jsonPath, JSON.stringify(json, null, 2), "utf8");

  const md = [];
  md.push("# MedLaw Performance Baseline");
  md.push("");
  md.push(`- Base URL: \`${BASE_URL}\``);
  md.push(`- Budgets: TTFB<=${budgets.ttfbMs}ms, LCP<=${budgets.lcpMs}ms, CLS<=${budgets.cls}, Transfer<=${budgets.transferBytes} bytes`);
  md.push(`- Passed: **${summary.passed}/${summary.total}**`);
  md.push("");
  md.push("| Page | TTFB (ms) | LCP (ms) | CLS | Transfer (bytes) | Pass |");
  md.push("|---|---:|---:|---:|---:|---|");
  for (const page of evaluated) {
    md.push(
      `| ${page.name} | ${page.ttfbMs.toFixed(1)} | ${page.lcpMs.toFixed(1)} | ${page.cls.toFixed(4)} | ${page.transferBytes} | ${page.passed ? "Yes" : "No"} |`
    );
  }
  md.push("");
  md.push("## Check Details");
  md.push("");
  for (const page of evaluated) {
    md.push(`- ${page.name}: ttfb=${page.checks.ttfb}, lcp=${page.checks.lcp}, cls=${page.checks.cls}, transfer=${page.checks.transfer}`);
  }

  const mdPath = path.join(reportDir, "perf-report.md");
  fs.writeFileSync(mdPath, md.join("\n"), "utf8");

  console.log(`Perf JSON report: ${jsonPath}`);
  console.log(`Perf Markdown report: ${mdPath}`);

  if (summary.failed > 0) process.exitCode = 1;
}

await main();

