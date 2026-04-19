import fs from "node:fs";
import path from "node:path";
import { execSync } from "node:child_process";

const BASE_URL = process.env.BASE_URL || "http://localhost:8098";
const AWS_PROFILE = process.env.AWS_PROFILE || "person";
const AWS_REGION = process.env.AWS_REGION || "us-west-1";
const AWS_BUCKET = process.env.AWS_BUCKET || "medlaw.com";

const startedAt = new Date();
const ts = startedAt.toISOString().replace(/[:.]/g, "-");
const reportDir = path.join(process.cwd(), "reports", "security", ts);
fs.mkdirSync(reportDir, { recursive: true });

const checks = [];
function add(name, pass, details = "") {
  checks.push({ name, pass, details });
}

async function fetchJson(url, options = {}, attempts = 3) {
  let lastErr;
  for (let i = 0; i < attempts; i += 1) {
    try {
      const res = await fetch(url, options);
      const text = await res.text();
      let json = null;
      try {
        json = JSON.parse(text);
      } catch {}
      return { res, text, json };
    } catch (err) {
      lastErr = err;
      await new Promise((resolve) => setTimeout(resolve, 500));
    }
  }
  throw lastErr;
}

async function main() {
  try {
    const adminResp = await fetchJson(`${BASE_URL}/wp-json/medlaw/v1/admin/case-reviews/00000000-0000-0000-0000-000000000000`);
    add("Admin endpoint is protected", [401, 403].includes(adminResp.res.status), `status=${adminResp.res.status}`);
  } catch (err) {
    add("Admin endpoint is protected", false, String(err));
  }

  let submissionId = "";
  try {
    const body = {
      product_slug: "depo-provera",
      injury_slug: "meningioma",
      diagnosis_summary: "security audit diagnosis",
      timeline: "security audit timeline",
      name: "Security Audit",
      email: `security-${Date.now()}@example.com`,
      consent: true
    };
    const created = await fetchJson(`${BASE_URL}/wp-json/medlaw/v1/case-reviews`, {
      method: "POST",
      headers: { "Content-Type": "application/json", "Accept": "application/json" },
      body: JSON.stringify(body)
    });
    submissionId = created.json?.submission_id || "";
    add("Case review submission accepted", created.res.status === 201 && /^[0-9a-f-]{36}$/i.test(submissionId), `status=${created.res.status}, id=${submissionId || "n/a"}`);
  } catch (err) {
    add("Case review submission accepted", false, String(err));
  }

  try {
    const encryptedPayload = execSync(
      `docker compose -f docker-compose.dev.yml run --rm wpcli eval 'global $wpdb; $t=$wpdb->prefix."medlaw_case_reviews"; $r=$wpdb->get_row("SELECT encrypted_payload FROM {$t} ORDER BY id DESC LIMIT 1", ARRAY_A); echo $r["encrypted_payload"] ?? "";' --allow-root`,
      { stdio: ["ignore", "pipe", "pipe"] }
    ).toString("utf8");
    const hasCipherStructure = encryptedPayload.includes('"n"') && encryptedPayload.includes('"c"');
    const leaksEmail = /@example\.com/.test(encryptedPayload);
    add("Encrypted payload stored in DB", hasCipherStructure && !leaksEmail, `cipherStructure=${hasCipherStructure}, leaksEmail=${leaksEmail}`);
  } catch (err) {
    add("Encrypted payload stored in DB", false, String(err));
  }

  try {
    const cap = execSync(
      `docker compose -f docker-compose.dev.yml run --rm wpcli eval '$r=get_role("administrator"); echo $r && $r->has_cap("review_case_submissions") ? "yes" : "no";' --allow-root`,
      { stdio: ["ignore", "pipe", "pipe"] }
    ).toString("utf8").trim();
    add("Administrator has review capability", cap === "yes", `cap=${cap}`);
  } catch (err) {
    add("Administrator has review capability", false, String(err));
  }

  try {
    const token = await fetchJson(`${BASE_URL}/wp-json/medlaw/v1/case-reviews/${submissionId}/attachments`, { method: "POST" });
    const uploadToken = token.json?.upload_token;
    if (!uploadToken) {
      add("Attachment token issued", false, `status=${token.res.status}`);
    } else {
      const tmp = path.join(process.cwd(), ".tmp-security-file.txt");
      fs.writeFileSync(tmp, "security attachment", "utf8");
      const form = new FormData();
      form.append("upload_token", uploadToken);
      form.append("file", new Blob([fs.readFileSync(tmp)]), "security.txt");
      const up = await fetchJson(`${BASE_URL}/wp-json/medlaw/v1/case-reviews/${submissionId}/attachments`, { method: "POST", body: form });
      fs.unlinkSync(tmp);
      const ok = up.res.status === 201 && up.json?.attachment?.storage === "s3";
      add("Attachment upload to S3 succeeds", ok, `status=${up.res.status}, storage=${up.json?.attachment?.storage || "n/a"}`);
    }
  } catch (err) {
    add("Attachment upload to S3 succeeds", false, String(err));
  }

  try {
    const presign = await fetchJson(`${BASE_URL}/wp-json/medlaw/v1/case-reviews/${submissionId}/attachments`, {
      method: "POST",
      headers: { "Content-Type": "application/json", "Accept": "application/json" },
      body: JSON.stringify({
        transport: "direct",
        file_name: "security-direct.txt",
        content_type: "text/plain"
      })
    });
    const uploadUrl = presign.json?.upload_url;
    const objectKey = presign.json?.object_key;
    const ticketOk = presign.res.status === 201 && presign.json?.transport === "direct" && !!uploadUrl && !!objectKey;
    add("Direct presigned upload ticket issued", ticketOk, `status=${presign.res.status}, objectKey=${objectKey || "n/a"}`);

    if (ticketOk) {
      const putRes = await fetch(uploadUrl, {
        method: "PUT",
        headers: { "Content-Type": "text/plain" },
        body: `direct-security-${Date.now()}`
      });
      add("Direct presigned PUT succeeds", putRes.status >= 200 && putRes.status < 300, `status=${putRes.status}`);
    }
  } catch (err) {
    add("Direct presigned upload ticket issued", false, String(err));
  }

  try {
    const s3Cfg = JSON.parse(execSync(`aws s3api get-public-access-block --profile ${AWS_PROFILE} --bucket ${AWS_BUCKET}`).toString("utf8"));
    const p = s3Cfg.PublicAccessBlockConfiguration;
    add(
      "S3 public access block enabled",
      p.BlockPublicAcls && p.IgnorePublicAcls && p.BlockPublicPolicy && p.RestrictPublicBuckets,
      JSON.stringify(p)
    );
  } catch (err) {
    add("S3 public access block enabled", false, String(err));
  }

  try {
    const list = JSON.parse(
      execSync(`aws s3api list-objects-v2 --profile ${AWS_PROFILE} --region ${AWS_REGION} --bucket ${AWS_BUCKET} --prefix case-reviews/ --max-items 1`).toString("utf8")
    );
    const key = list?.Contents?.[0]?.Key;
    if (!key) {
      add("S3 object encryption in effect", false, "No object found under prefix");
    } else {
      const head = JSON.parse(
        execSync(`aws s3api head-object --profile ${AWS_PROFILE} --region ${AWS_REGION} --bucket ${AWS_BUCKET} --key '${key}'`).toString("utf8")
      );
      add("S3 object encryption in effect", head.ServerSideEncryption === "AES256", `key=${key}, sse=${head.ServerSideEncryption || "n/a"}`);
    }
  } catch (err) {
    add("S3 object encryption in effect", false, String(err));
  }

  try {
    const noindex = await fetchJson(`${BASE_URL}/case-review/?medlaw_review_submitted=1`);
    add("Noindex applied on review confirmation context", /noindex/i.test(noindex.text), `status=${noindex.res.status}`);
  } catch (err) {
    add("Noindex applied on review confirmation context", false, String(err));
  }

  try {
    const cmd = execSync("docker compose -f docker-compose.dev.yml run --rm wpcli help medlaw case-review rotate-key --allow-root", {
      stdio: ["ignore", "pipe", "pipe"]
    }).toString("utf8");
    add("Key rotation command available", cmd.includes("rotate-key"), "wpcli help check");
  } catch (err) {
    add("Key rotation command available", false, String(err));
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

  const jsonPath = path.join(reportDir, "security-report.json");
  fs.writeFileSync(jsonPath, JSON.stringify(payload, null, 2), "utf8");

  const md = [];
  md.push("# MedLaw Security Audit");
  md.push("");
  md.push(`- Base URL: \`${BASE_URL}\``);
  md.push(`- Passed: **${summary.passed}/${summary.total}**`);
  md.push("");
  for (const c of checks) md.push(`- [${c.pass ? "x" : " "}] ${c.name} (${c.details})`);

  const mdPath = path.join(reportDir, "security-report.md");
  fs.writeFileSync(mdPath, md.join("\n"), "utf8");

  console.log(`Security JSON report: ${jsonPath}`);
  console.log(`Security Markdown report: ${mdPath}`);
  if (summary.failed > 0) process.exitCode = 1;
}

await main();
