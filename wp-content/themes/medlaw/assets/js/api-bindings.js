(function () {
  "use strict";

  const API_BASE = `${window.location.origin}/wp-json/medlaw/v1`;
  const lang = document.documentElement.lang.toLowerCase().startsWith("zh") ? "zh" : "en";

  async function fetchJson(url, attempts = 3) {
    let lastErr;
    for (let i = 0; i < attempts; i += 1) {
      try {
        const res = await fetch(url, {
          headers: { Accept: "application/json" }
        });
        if (!res.ok) {
          throw new Error(`HTTP ${res.status}`);
        }
        return await res.json();
      } catch (err) {
        lastErr = err;
        await new Promise((resolve) => setTimeout(resolve, 400));
      }
    }
    throw lastErr;
  }

  function escapeHtml(value) {
    return String(value || "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#39;");
  }

  function stripTags(value) {
    return String(value || "").replace(/<[^>]*>/g, "").trim();
  }

  function formatDate(value) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return "-";
    return date.toISOString().slice(0, 10);
  }

  function renderCards(items) {
    return `<div class="medlaw-api-grid">${items
      .map((item) => {
        const title = escapeHtml(item.title || "Untitled");
        const link = escapeHtml(item.link || "#");
        const excerpt = escapeHtml(stripTags(item.excerpt || ""));
        const date = escapeHtml(formatDate(item.date || ""));
        return `
          <article class="medlaw-api-card medlaw-surface">
            <h3><a href="${link}">${title}</a></h3>
            <p>${excerpt || "No summary available."}</p>
            <p class="medlaw-api-card-meta">${date}</p>
          </article>
        `;
      })
      .join("")}</div>`;
  }

  async function hydrateList(container) {
    const endpoint = container.getAttribute("data-endpoint");
    if (!endpoint) return;

    const limit = Math.max(1, Number(container.getAttribute("data-limit")) || 3);
    const url = `${API_BASE}/${encodeURIComponent(endpoint)}?per_page=${limit}&lang=${lang}`;

    try {
      const data = await fetchJson(url);
      const items = Array.isArray(data.items) ? data.items : [];
      if (items.length === 0) {
        container.innerHTML = `<p class="medlaw-api-empty">No content available.</p>`;
        return;
      }
      container.innerHTML = renderCards(items);
    } catch (err) {
      const message = err instanceof Error ? err.message : "Failed to load content.";
      container.innerHTML = `<p class="medlaw-api-error">${escapeHtml(message)}</p>`;
    }
  }

  function detectSingleEndpoint() {
    const body = document.body;
    if (!body) return null;

    if (body.classList.contains("single-med_topic")) return "topics";
    if (body.classList.contains("single-med_product")) return "products";
    if (body.classList.contains("single-med_injury")) return "injuries";
    if (body.classList.contains("single-med_litigation")) return "litigations";
    return null;
  }

  function detectSingleSlug() {
    const parts = window.location.pathname.split("/").filter(Boolean);
    if (parts.length === 0) return "";
    if (parts[0] === "zh" || parts[0] === "en") parts.shift();
    return parts.length >= 2 ? parts[1] : "";
  }

  function hydrateKeyFacts(target, item) {
    if (!target || !item) return;
    const facts = [
      ["Type", item.type || "-"],
      ["Slug", item.slug || "-"],
      ["Updated", formatDate(item.date || "")],
      ["Locale", lang.toUpperCase()]
    ];
    target.innerHTML = facts
      .map(([label, value]) => `<li><strong>${escapeHtml(label)}:</strong> ${escapeHtml(value)}</li>`)
      .join("");
  }

  function hydrateRelated(target, related) {
    if (!target) return;
    if (!Array.isArray(related) || related.length === 0) {
      target.innerHTML = `<p class="medlaw-api-empty">No related content available.</p>`;
      return;
    }

    target.innerHTML = `<ul class="medlaw-api-related-list">${related
      .slice(0, 6)
      .map((item) => {
        const title = escapeHtml(item.title || "Untitled");
        const link = escapeHtml(item.link || "#");
        return `<li><a href="${link}">${title}</a></li>`;
      })
      .join("")}</ul>`;
  }

  async function hydrateSingle() {
    const endpoint = detectSingleEndpoint();
    if (!endpoint) return;

    const slug = detectSingleSlug();
    if (!slug) return;

    const keyFacts = document.querySelector("[data-medlaw-api-keyfacts='1']");
    const related = document.querySelector("[data-medlaw-api-related='1']");
    if (!keyFacts && !related) return;

    try {
      const data = await fetchJson(`${API_BASE}/${endpoint}/${encodeURIComponent(slug)}?lang=${lang}`);
      hydrateKeyFacts(keyFacts, data.item || null);
      hydrateRelated(related, data.related || []);
    } catch (err) {
      const message = err instanceof Error ? err.message : "Failed to load detail data.";
      if (keyFacts) {
        keyFacts.innerHTML = `<li>${escapeHtml(message)}</li>`;
      }
      if (related) {
        related.innerHTML = `<p class="medlaw-api-error">${escapeHtml(message)}</p>`;
      }
    }
  }

  function init() {
    document.querySelectorAll("[data-medlaw-api-list='1']").forEach((el) => {
      hydrateList(el);
    });
    hydrateSingle();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
