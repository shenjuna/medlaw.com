import fs from "node:fs";
import path from "node:path";
import os from "node:os";
import { execSync } from "node:child_process";
import { chromium } from "playwright";

const BASE_URL = process.env.BASE_URL || "http://localhost:8098";
const AWS_PROFILE = process.env.AWS_PROFILE || "person";
const AWS_REGION = process.env.AWS_REGION || "us-west-1";
const AWS_BUCKET = process.env.AWS_BUCKET || "medlaw.com";

const startedAt = new Date();
const ts = startedAt.toISOString().replace(/[:.]/g, "-");
const reportDir = path.join(process.cwd(), "reports", "qa", ts);
fs.mkdirSync(reportDir, { recursive: true });

const report = {
  startedAt: startedAt.toISOString(),
  baseUrl: BASE_URL,
  sections: {
    functional: [],
    security: [],
    seo: [],
    a11y: []
  }
};

function addResult(section, name, pass, details = "") {
  report.sections[section].push({
    name,
    pass,
    details
  });
}

function sectionPassed(name) {
  return report.sections[name].every((item) => item.pass);
}

function inspectHeadMeta(html) {
  const linkTags = [...html.matchAll(/<link\b[^>]*>/gi)].map((match) => match[0]);
  const canonicals = [];
  const hreflangs = {};

  for (const tag of linkTags) {
    const rel = tag.match(/\brel=["']([^"']+)["']/i)?.[1] || "";
    const href = tag.match(/\bhref=["']([^"']+)["']/i)?.[1] || "";
    const lang = tag.match(/\bhreflang=["']([^"']+)["']/i)?.[1] || "";

    if (rel.toLowerCase() === "canonical" && href) {
      canonicals.push(href);
    }

    if (rel.toLowerCase() !== "alternate" || !lang || !href) {
      continue;
    }

    hreflangs[lang] = hreflangs[lang] || [];
    hreflangs[lang].push(href);
  }

  return { canonicals, hreflangs };
}

function resetRateLimitTransients() {
  try {
    execSync("docker compose -f docker-compose.dev.yml run --rm wpcli transient delete --all --allow-root", {
      stdio: ["ignore", "pipe", "pipe"]
    });
  } catch {
    // non-blocking in case wpcli transient command has no matching rows
  }
}

async function fetchText(url, options = {}, attempts = 3) {
  let lastErr;
  for (let i = 0; i < attempts; i += 1) {
    try {
      const res = await fetch(url, options);
      const text = await res.text();
      return { res, text };
    } catch (err) {
      lastErr = err;
      await new Promise((resolve) => setTimeout(resolve, 500));
    }
  }
  throw lastErr;
}

async function runFunctional() {
  resetRateLimitTransients();
  let topicSlugForDetail = "glp-1-topic";

  try {
    const { res } = await fetchText(BASE_URL);
    addResult("functional", "Home page returns 200", res.status === 200, `status=${res.status}`);
  } catch (err) {
    addResult("functional", "Home page returns 200", false, String(err));
  }

  try {
    const { res, text } = await fetchText(`${BASE_URL}/wp-json/medlaw/v1/topics`);
    const json = JSON.parse(text);
    if (Array.isArray(json.items) && json.items[0] && typeof json.items[0].slug === "string" && json.items[0].slug) {
      topicSlugForDetail = json.items[0].slug;
    }
    addResult(
      "functional",
      "Topics API available",
      res.status === 200 && typeof json.total === "number",
      `status=${res.status}, total=${json.total}`
    );
  } catch (err) {
    addResult("functional", "Topics API available", false, String(err));
  }

  let browser;
  let submissionIdFromWizard = "";
  let uploadedCountFromWizard = 0;
  try {
    browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();

    await page.goto(`${BASE_URL}/`, { waitUntil: "domcontentloaded" });
    await page.waitForTimeout(1200);
    const homeApiCards = await page.locator(".medlaw-api-card").count();
    addResult("functional", "Home API-driven cards render", homeApiCards >= 1, `cards=${homeApiCards}`);

    await page.goto(`${BASE_URL}/topic/${encodeURIComponent(topicSlugForDetail)}/`, { waitUntil: "domcontentloaded" });
    await page.waitForTimeout(1200);
    const keyFacts = await page.locator("[data-medlaw-api-keyfacts='1'] li").allTextContents();
    const keyFactsReady = keyFacts.some((item) => item.includes("Type:")) && keyFacts.some((item) => item.includes("Slug:"));
    addResult("functional", "Single page key facts hydrate from API", keyFactsReady, `items=${keyFacts.join(" | ") || "n/a"}`);

    await page.goto(`${BASE_URL}/case-review/`, { waitUntil: "domcontentloaded" });

    await page.fill('input[name="product_slug"]', "depo-provera");
    await page.fill('input[name="exposure_start"]', "2024-01-01");
    await page.click('[data-step-next="1"]');

    await page.fill('textarea[name="diagnosis_summary"]', "Diagnosed with meningioma after extended exposure.");
    await page.fill('input[name="injury_slug"]', "meningioma");
    await page.click('[data-step-next="1"]');

    await page.fill('textarea[name="timeline"]', "Treatment started in early 2024 and continued through specialist follow-up.");
    await page.check('input[name="has_medical_records"]');
    await page.click('[data-step-next="1"]');

    const now = Date.now();
    await page.fill('input[name="name"]', "Wizard QA");
    await page.fill('input[name="email"]', `wizard+${now}@example.com`);
    await page.fill('input[name="phone"]', "1234567890");
    await page.fill('input[name="state"]', "CA");
    await page.check('input[name="consent"]');
    await page.click('[data-step-next="1"]');

    await page.click('[data-step-submit="1"]');
    const outcome = await Promise.race([
      page
        .waitForSelector('[data-success-panel="1"]:not([hidden])', { timeout: 30000 })
        .then(() => "success"),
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

    submissionIdFromWizard = (await page.textContent('[data-submission-id="1"]'))?.trim() || "";
    const uploadText = (await page.textContent('[data-upload-result="1"]')) || "";
    uploadedCountFromWizard = /(\d+)\s+attachment/.test(uploadText)
      ? Number(uploadText.match(/(\d+)\s+attachment/)?.[1] || "0")
      : 0;

    const isUuid = /^[0-9a-f-]{36}$/i.test(submissionIdFromWizard);
    addResult(
      "functional",
      "Case review wizard submits successfully",
      isUuid,
      `submission_id=${submissionIdFromWizard || "n/a"}, uploaded=${uploadedCountFromWizard}`
    );
  } catch (err) {
    addResult("functional", "Case review wizard submits successfully", false, String(err));
  } finally {
    if (browser) await browser.close();
  }

  return { submissionIdFromWizard, uploadedCountFromWizard };
}

async function runSecurity(functionalContext) {
  resetRateLimitTransients();

  try {
    const { res } = await fetchText(`${BASE_URL}/wp-json/medlaw/v1/admin/case-reviews/00000000-0000-0000-0000-000000000000`);
    const pass = res.status === 401 || res.status === 403;
    addResult("security", "Admin case review endpoint protected", pass, `status=${res.status}`);
  } catch (err) {
    addResult("security", "Admin case review endpoint protected", false, String(err));
  }

  try {
    const body = {
      website: "bot-field",
      product_slug: "depo-provera",
      diagnosis_summary: "bot",
      timeline: "bot",
      name: "Bot",
      email: "bot@example.com",
      consent: true
    };
    const { res, text } = await fetchText(`${BASE_URL}/wp-json/medlaw/v1/case-reviews`, {
      method: "POST",
      headers: { "Content-Type": "application/json", "Accept": "application/json" },
      body: JSON.stringify(body)
    });
    const json = JSON.parse(text);
    addResult("security", "Honeypot blocks spam submission", res.status === 400 && json.code === "medlaw_spam_detected", `status=${res.status}, code=${json.code}`);
  } catch (err) {
    addResult("security", "Honeypot blocks spam submission", false, String(err));
  }

  try {
    const statuses = [];
    for (let i = 0; i < 12; i += 1) {
      const body = {
        product_slug: "depo-provera",
        diagnosis_summary: "rate limit test",
        timeline: `timeline ${i}`,
        name: "RateLimit",
        email: `rate-${Date.now()}-${i}@example.com`,
        consent: true
      };
      const { res } = await fetchText(`${BASE_URL}/wp-json/medlaw/v1/case-reviews`, {
        method: "POST",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
        body: JSON.stringify(body)
      });
      statuses.push(res.status);
    }
    const pass = statuses.includes(429);
    addResult("security", "Rate limiting triggers on burst submissions", pass, `statuses=${statuses.join(",")}`);
  } catch (err) {
    addResult("security", "Rate limiting triggers on burst submissions", false, String(err));
  }

  try {
    const output = execSync(
      `aws s3api list-objects-v2 --profile ${AWS_PROFILE} --region ${AWS_REGION} --bucket ${AWS_BUCKET} --prefix case-reviews/ --max-items 1`,
      { stdio: ["ignore", "pipe", "pipe"] }
    ).toString("utf8");
    const list = JSON.parse(output);
    const firstKey = list?.Contents?.[0]?.Key;
    if (!firstKey) {
      addResult("security", "S3 object encryption enforced", false, "No object found under case-reviews/");
    } else {
      const headRaw = execSync(
        `aws s3api head-object --profile ${AWS_PROFILE} --region ${AWS_REGION} --bucket ${AWS_BUCKET} --key '${firstKey}'`,
        { stdio: ["ignore", "pipe", "pipe"] }
      ).toString("utf8");
      const head = JSON.parse(headRaw);
      addResult(
        "security",
        "S3 object encryption enforced",
        head.ServerSideEncryption === "AES256",
        `key=${firstKey}, sse=${head.ServerSideEncryption || "n/a"}`
      );
    }
  } catch (err) {
    addResult("security", "S3 object encryption enforced", false, String(err));
  }

  if (functionalContext.submissionIdFromWizard) {
    addResult(
      "security",
      "Wizard submission ID generated",
      true,
      `submission_id=${functionalContext.submissionIdFromWizard}`
    );
  }
}

async function runSeo() {
  try {
    const { res, text } = await fetchText(BASE_URL);
    const meta = inspectHeadMeta(text);
    const pass =
      res.status === 200 &&
      meta.canonicals.length <= 1 &&
      Array.isArray(meta.hreflangs.en) &&
      meta.hreflangs.en.length === 1 &&
      Array.isArray(meta.hreflangs.zh) &&
      meta.hreflangs.zh.length === 1;
    addResult("seo", "Canonical and hreflang tags on home", pass, `status=${res.status}, meta=${JSON.stringify(meta)}`);
  } catch (err) {
    addResult("seo", "Canonical and hreflang tags on home", false, String(err));
  }

  try {
    const { res, text } = await fetchText(`${BASE_URL}/zh/`);
    const meta = inspectHeadMeta(text);
    const pass =
      res.status === 200 &&
      meta.canonicals.length <= 1 &&
      Array.isArray(meta.hreflangs.en) &&
      meta.hreflangs.en.length === 1 &&
      Array.isArray(meta.hreflangs.zh) &&
      meta.hreflangs.zh.length === 1;
    addResult("seo", "Chinese route renders with hreflang", pass, `status=${res.status}, meta=${JSON.stringify(meta)}`);
  } catch (err) {
    addResult("seo", "Chinese route renders with hreflang", false, String(err));
  }

  try {
    const { res } = await fetchText(`${BASE_URL}/wp-json/medlaw/v1/topics`);
    const contentType = res.headers.get("content-type") || "";
    addResult("seo", "REST route returns JSON content-type", /application\/json/i.test(contentType), contentType);
  } catch (err) {
    addResult("seo", "REST route returns JSON content-type", false, String(err));
  }

  try {
    const { res, text } = await fetchText(`${BASE_URL}/case-review/?medlaw_review_submitted=1`);
    const pass = res.status === 200 && /noindex/i.test(text);
    addResult("seo", "Noindex rule active on review confirmation context", pass, `status=${res.status}`);
  } catch (err) {
    addResult("seo", "Noindex rule active on review confirmation context", false, String(err));
  }
}

async function runA11y() {
  let browser;
  try {
    browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();
    await page.goto(`${BASE_URL}/case-review/`, { waitUntil: "domcontentloaded" });

    const labelAudit = await page.evaluate(() => {
      const controls = Array.from(document.querySelectorAll("input,textarea,select")).filter((el) => {
        const input = el;
        if (input.type === "hidden") return false;
        if (input.classList.contains("medlaw-honeypot")) return false;
        return true;
      });

      const missing = [];
      for (const control of controls) {
        const id = control.getAttribute("id");
        const hasLabelFor = id ? !!document.querySelector(`label[for="${id}"]`) : false;
        const wrappedByLabel = !!control.closest("label");
        const ariaLabel = control.getAttribute("aria-label");
        if (!hasLabelFor && !wrappedByLabel && !ariaLabel) {
          missing.push(control.getAttribute("name") || control.tagName);
        }
      }

      return {
        count: controls.length,
        missing
      };
    });

    addResult(
      "a11y",
      "Form controls have accessible labels",
      labelAudit.missing.length === 0,
      `controls=${labelAudit.count}, missing=${labelAudit.missing.join(",") || "none"}`
    );

    const stepperOk = await page.$eval(".medlaw-case-review-stepper", (el) => {
      const role = el.getAttribute("aria-label");
      return !!role && el.querySelectorAll("li").length === 5;
    });
    addResult("a11y", "Stepper has semantic structure", !!stepperOk, "expected 5 step items with aria label");

    await page.keyboard.press("Tab");
    const activeTag = await page.evaluate(() => document.activeElement?.tagName || "");
    addResult("a11y", "Keyboard focus enters interactive element", ["A", "BUTTON", "INPUT", "TEXTAREA", "SELECT"].includes(activeTag), `active=${activeTag}`);

    const landmarkAudit = await page.evaluate(() => {
      const hasHeader = !!document.querySelector("header");
      const hasFooter = !!document.querySelector("footer");
      const hasMainOrForm = !!document.querySelector("main, .medlaw-case-review-form");
      const legends = document.querySelectorAll(".medlaw-case-review-form fieldset legend").length;
      return { hasHeader, hasFooter, hasMainOrForm, legends };
    });
    addResult(
      "a11y",
      "Landmark and fieldset structure present",
      landmarkAudit.hasHeader && landmarkAudit.hasFooter && landmarkAudit.hasMainOrForm && landmarkAudit.legends >= 5,
      `header=${landmarkAudit.hasHeader}, footer=${landmarkAudit.hasFooter}, legends=${landmarkAudit.legends}`
    );
  } catch (err) {
    addResult("a11y", "A11y audit execution", false, String(err));
  } finally {
    if (browser) await browser.close();
  }
}

function writeReports() {
  const allChecks = Object.values(report.sections).flat();
  const passCount = allChecks.filter((c) => c.pass).length;
  const failCount = allChecks.length - passCount;

  report.completedAt = new Date().toISOString();
  report.summary = {
    total: allChecks.length,
    passed: passCount,
    failed: failCount,
    sectionPass: {
      functional: sectionPassed("functional"),
      security: sectionPassed("security"),
      seo: sectionPassed("seo"),
      a11y: sectionPassed("a11y")
    }
  };

  const jsonPath = path.join(reportDir, "qa-report.json");
  fs.writeFileSync(jsonPath, JSON.stringify(report, null, 2), "utf8");

  const lines = [];
  lines.push("# MedLaw QA Report");
  lines.push("");
  lines.push(`- Base URL: \`${BASE_URL}\``);
  lines.push(`- Started: \`${report.startedAt}\``);
  lines.push(`- Completed: \`${report.completedAt}\``);
  lines.push(`- Total checks: **${report.summary.total}**`);
  lines.push(`- Passed: **${report.summary.passed}**`);
  lines.push(`- Failed: **${report.summary.failed}**`);
  lines.push("");

  for (const section of ["functional", "security", "seo", "a11y"]) {
    lines.push(`## ${section.toUpperCase()}`);
    lines.push("");
    for (const item of report.sections[section]) {
      lines.push(`- [${item.pass ? "x" : " "}] ${item.name} (${item.details})`);
    }
    lines.push("");
  }

  const mdPath = path.join(reportDir, "qa-report.md");
  fs.writeFileSync(mdPath, lines.join("\n"), "utf8");

  return { jsonPath, mdPath, failCount };
}

async function main() {
  const functionalContext = await runFunctional();
  await runSecurity(functionalContext);
  await runSeo();
  await runA11y();

  const { jsonPath, mdPath, failCount } = writeReports();
  console.log(`QA JSON report: ${jsonPath}`);
  console.log(`QA Markdown report: ${mdPath}`);

  if (failCount > 0) {
    process.exitCode = 1;
  }
}

await main();
