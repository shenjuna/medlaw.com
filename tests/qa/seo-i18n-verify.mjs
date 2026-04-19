import fs from "node:fs";
import path from "node:path";
import { execSync } from "node:child_process";
import { chromium } from "playwright";

const BASE_URL = process.env.BASE_URL || "http://localhost:8098";
const startedAt = new Date();
const ts = startedAt.toISOString().replace(/[:.]/g, "-");
const reportDir = path.join(process.cwd(), "reports", "seo-i18n", ts);
fs.mkdirSync(reportDir, { recursive: true });

const checks = [];
function add(name, pass, details = "") {
  checks.push({ name, pass, details });
}

function summarizeHeadLinks(url, canonicalHref, hreflangs) {
  return `url=${url} canonical=${canonicalHref || "n/a"} hreflangs=${JSON.stringify(hreflangs)}`;
}

function seedTranslations() {
  const cmd = `docker compose -f docker-compose.dev.yml run --rm wpcli eval '
if(!function_exists("pll_set_post_language") || !function_exists("pll_save_post_translations")) { echo "missing_polylang"; return; }
$en = get_page_by_path("glp-1-topic", OBJECT, "med_topic");
if(!$en) {
  $en_id = wp_insert_post(array(
    "post_type"=>"med_topic",
    "post_title"=>"GLP-1 Topic EN",
    "post_name"=>"glp-1-topic",
    "post_status"=>"publish",
    "post_content"=>"English source topic content."
  ));
  $en = get_post($en_id);
}
$zh = get_page_by_path("glp-1-topic-zh", OBJECT, "med_topic");
if(!$zh) {
  $zh_id = wp_insert_post(array(
    "post_type"=>"med_topic",
    "post_title"=>"GLP-1 主题 ZH",
    "post_name"=>"glp-1-topic-zh",
    "post_status"=>"publish",
    "post_content"=>"中文翻译主题内容。"
  ));
  $zh = get_post($zh_id);
}
pll_set_post_language($en->ID, "en");
pll_set_post_language($zh->ID, "zh");
pll_save_post_translations(array("en"=>$en->ID, "zh"=>$zh->ID));
echo get_permalink($en->ID) . "\\n" . get_permalink($zh->ID);
' --allow-root`;
  const out = execSync(cmd, { stdio: ["ignore", "pipe", "pipe"] }).toString("utf8").trim();
  const lines = out.split("\n").filter(Boolean);
  const englishUrl = lines.find((line) => line.startsWith("http")) || `${BASE_URL}/topic/glp-1-topic/`;
  const chineseUrl = lines.reverse().find((line) => line.startsWith("http")) || `${BASE_URL}/zh/topic/glp-1-topic-zh/`;
  return { englishUrl, chineseUrl };
}

async function verifyPage(page, url, langSlug) {
  const resp = await page.goto(url, { waitUntil: "domcontentloaded", timeout: 60000 });
  const pageMeta = await page.evaluate(() => ({
    lang: document.documentElement.getAttribute("lang") || "",
    canonicalHrefs: Array.from(document.querySelectorAll('link[rel="canonical"]')).map((el) => el.getAttribute("href") || ""),
    hreflangs: Array.from(document.querySelectorAll('link[rel="alternate"][hreflang]')).map((el) => ({
      lang: el.getAttribute("hreflang") || "",
      href: el.getAttribute("href") || ""
    }))
  }));

  const lang = pageMeta.lang;
  const langOk = langSlug === "zh" ? /^zh\b/i.test(lang) : /^en\b/i.test(lang);
  const canonicalCount = pageMeta.canonicalHrefs.filter(Boolean).length;
  const canonicalHref = pageMeta.canonicalHrefs.find(Boolean) || "";
  const hreflangs = pageMeta.hreflangs.reduce((acc, item) => {
    if (!item.lang || !item.href) {
      return acc;
    }
    acc[item.lang] = acc[item.lang] || [];
    acc[item.lang].push(item.href);
    return acc;
  }, {});
  const hasExpectedAlternates =
    Array.isArray(hreflangs.en) &&
    hreflangs.en.length === 1 &&
    Array.isArray(hreflangs.zh) &&
    hreflangs.zh.length === 1;
  const uniqueAlternateTargets = Object.values(hreflangs).every((hrefs) => new Set(hrefs).size === hrefs.length);

  add(`${langSlug.toUpperCase()} page reachable`, !!resp && resp.status() === 200, `status=${resp?.status() || "n/a"} url=${url}`);
  add(
    `${langSlug.toUpperCase()} page has one canonical`,
    canonicalCount === 1,
    summarizeHeadLinks(url, canonicalHref, hreflangs)
  );
  add(
    `${langSlug.toUpperCase()} page has one EN/ZH hreflang each`,
    hasExpectedAlternates,
    summarizeHeadLinks(url, canonicalHref, hreflangs)
  );
  add(
    `${langSlug.toUpperCase()} page has no conflicting hreflang targets`,
    uniqueAlternateTargets,
    summarizeHeadLinks(url, canonicalHref, hreflangs)
  );
  add(`${langSlug.toUpperCase()} html lang attribute is correct`, langOk, `lang=${lang}`);

  const switchLinks = await page.locator(".medlaw-lang-switcher .medlaw-lang-link").allTextContents();
  add(`${langSlug.toUpperCase()} page language switcher visible`, switchLinks.length >= 2, `links=${switchLinks.join(",")}`);

  const currentCount = await page.locator(".medlaw-lang-switcher .medlaw-lang-link.is-current").count();
  add(`${langSlug.toUpperCase()} page marks current language`, currentCount === 1, `currentCount=${currentCount}`);
}

async function main() {
  const { englishUrl, chineseUrl } = seedTranslations();
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();

  try {
    await verifyPage(page, englishUrl, "en");
    await verifyPage(page, chineseUrl, "zh");

    await page.goto(englishUrl, { waitUntil: "domcontentloaded" });
    const zhHref = await page.locator('.medlaw-lang-switcher .medlaw-lang-link[href*="/zh/"]').first().getAttribute("href");
    add("EN page switcher points to ZH route", !!zhHref && zhHref.includes("/zh/"), `href=${zhHref || "n/a"}`);
  } catch (err) {
    add("SEO i18n verification execution", false, String(err));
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
    englishUrl,
    chineseUrl,
    summary,
    checks
  };

  const jsonPath = path.join(reportDir, "seo-i18n-report.json");
  fs.writeFileSync(jsonPath, JSON.stringify(payload, null, 2), "utf8");

  const md = [];
  md.push("# MedLaw SEO + I18n Verification");
  md.push("");
  md.push(`- English URL: \`${englishUrl}\``);
  md.push(`- Chinese URL: \`${chineseUrl}\``);
  md.push(`- Passed: **${summary.passed}/${summary.total}**`);
  md.push("");
  for (const c of checks) md.push(`- [${c.pass ? "x" : " "}] ${c.name} (${c.details})`);

  const mdPath = path.join(reportDir, "seo-i18n-report.md");
  fs.writeFileSync(mdPath, md.join("\n"), "utf8");

  console.log(`SEO-I18N JSON report: ${jsonPath}`);
  console.log(`SEO-I18N Markdown report: ${mdPath}`);
  if (summary.failed > 0) process.exitCode = 1;
}

await main();
