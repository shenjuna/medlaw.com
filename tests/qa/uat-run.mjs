import fs from "node:fs";
import path from "node:path";
import { execSync } from "node:child_process";
import { chromium } from "playwright";

const BASE_URL = process.env.BASE_URL || "http://localhost:8098";
const ADMIN_USER = process.env.ADMIN_USER || "admin";
const ADMIN_PASS = process.env.ADMIN_PASS || "admin123456";

const startedAt = new Date();
const ts = startedAt.toISOString().replace(/[:.]/g, "-");
const reportDir = path.join(process.cwd(), "reports", "uat", ts);
fs.mkdirSync(reportDir, { recursive: true });

const checks = [];
function add(name, pass, details = "") {
  checks.push({ name, pass, details });
}

function resetRateLimitTransients() {
  try {
    execSync("docker compose -f docker-compose.dev.yml run --rm wpcli transient delete --all --allow-root", {
      stdio: ["ignore", "pipe", "pipe"]
    });
  } catch {
    // non-blocking
  }
}

async function submitCaseReviewWizard(page, suffix) {
  await page.goto(`${BASE_URL}/case-review/`, { waitUntil: "domcontentloaded" });

  await page.fill('input[name="product_slug"]', "depo-provera");
  await page.fill('input[name="exposure_start"]', "2024-02-01");
  await page.click('[data-step-next="1"]');

  await page.fill('textarea[name="diagnosis_summary"]', "UAT diagnosis summary");
  await page.fill('input[name="injury_slug"]', "meningioma");
  await page.click('[data-step-next="1"]');

  await page.fill('textarea[name="timeline"]', "UAT timeline for case review testing.");
  await page.click('[data-step-next="1"]');

  await page.fill('input[name="name"]', "UAT User");
  await page.fill('input[name="email"]', `uat-${suffix}@example.com`);
  await page.fill('input[name="phone"]', "555-0100");
  await page.fill('input[name="state"]', "CA");
  await page.check('input[name="consent"]');
  await page.click('[data-step-next="1"]');

  await page.click('[data-step-submit="1"]');
  const outcome = await Promise.race([
    page.waitForSelector('[data-success-panel="1"]:not([hidden])', { timeout: 30000 }).then(() => "success"),
    page
      .waitForFunction(() => {
        const el = document.querySelector("[data-form-feedback='1']");
        return !!el && el.classList.contains("is-error");
      }, { timeout: 30000 })
      .then(() => "error")
  ]);
  if (outcome !== "success") {
    const feedback = (await page.textContent("[data-form-feedback='1']")) || "unknown submission error";
    throw new Error(`Wizard did not reach success panel: ${feedback}`);
  }

  const submissionId = (await page.textContent('[data-submission-id="1"]'))?.trim() || "";
  return submissionId;
}

async function loginAdmin(page) {
  await page.goto(`${BASE_URL}/wp-login.php`, { waitUntil: "domcontentloaded" });
  await page.fill("#user_login", ADMIN_USER);
  await page.fill("#user_pass", ADMIN_PASS);
  await page.click("#wp-submit");
  await page.waitForURL(/\/wp-admin\/?/i, { timeout: 30000 });
}

async function main() {
  resetRateLimitTransients();
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  const suffix = Date.now();
  let submissionId = "";

  try {
    const homeResp = await page.goto(`${BASE_URL}/`, { waitUntil: "domcontentloaded" });
    add("Public home accessible", !!homeResp && homeResp.status() === 200, `status=${homeResp?.status()}`);

    const hasLanguageSwitcher = await page.locator(".medlaw-lang-switcher .medlaw-lang-link").count();
    add("Language switcher visible on home", hasLanguageSwitcher >= 2, `links=${hasLanguageSwitcher}`);

    submissionId = await submitCaseReviewWizard(page, suffix);
    add("Public case review wizard submission", /^[0-9a-f-]{36}$/i.test(submissionId), `submission_id=${submissionId || "n/a"}`);

    await loginAdmin(page);
    add("Admin login successful", true, `user=${ADMIN_USER}`);

    await page.goto(`${BASE_URL}/wp-admin/admin.php?page=medlaw-case-reviews`, { waitUntil: "domcontentloaded" });
    const hasCaseReviewTable = await page.locator("table.widefat").count();
    add("Case review admin screen loads", hasCaseReviewTable > 0, `tables=${hasCaseReviewTable}`);

    await page.goto(`${BASE_URL}/wp-admin/admin.php?page=medlaw-case-reviews&submission_id=${encodeURIComponent(submissionId)}`, {
      waitUntil: "domcontentloaded"
    });
    const hasDetail = await page.locator("h2").first().textContent();
    add("Case review detail page opens", !!hasDetail && hasDetail.includes(submissionId), `heading=${hasDetail || "n/a"}`);

    await page.selectOption("#medlaw_status", "under-review");
    await page.click('input[name="medlaw_submit_status"]');
    await page.waitForTimeout(600);
    const currentStatus = await page.locator("#medlaw_status").inputValue();
    add("Admin status update works", currentStatus === "under-review", `status=${currentStatus}`);

    await page.goto(`${BASE_URL}/zh/`, { waitUntil: "domcontentloaded" });
    const zhLinks = await page.locator('.medlaw-lang-switcher .medlaw-lang-link[href*="/zh/"]').count();
    add("Chinese route and switch link valid", zhLinks >= 1, `zhLinks=${zhLinks}`);
  } catch (err) {
    add("UAT execution error", false, String(err));
  } finally {
    await browser.close();
  }

  const summary = {
    total: checks.length,
    passed: checks.filter((c) => c.pass).length,
    failed: checks.filter((c) => !c.pass).length
  };

  const payload = {
    startedAt: startedAt.toISOString(),
    completedAt: new Date().toISOString(),
    baseUrl: BASE_URL,
    summary,
    checks
  };

  const jsonPath = path.join(reportDir, "uat-report.json");
  fs.writeFileSync(jsonPath, JSON.stringify(payload, null, 2), "utf8");

  const md = [];
  md.push("# MedLaw UAT Report");
  md.push("");
  md.push(`- Base URL: \`${BASE_URL}\``);
  md.push(`- Passed: **${summary.passed}/${summary.total}**`);
  md.push("");
  for (const c of checks) {
    md.push(`- [${c.pass ? "x" : " "}] ${c.name} (${c.details})`);
  }
  const mdPath = path.join(reportDir, "uat-report.md");
  fs.writeFileSync(mdPath, md.join("\n"), "utf8");

  console.log(`UAT JSON report: ${jsonPath}`);
  console.log(`UAT Markdown report: ${mdPath}`);
  if (summary.failed > 0) process.exitCode = 1;
}

await main();
