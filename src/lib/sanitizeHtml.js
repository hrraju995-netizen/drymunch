const STRIP_WITH_CONTENT_RE =
  /<\s*(script|style|iframe|object|embed|svg|form|input|textarea|select|button|meta|link|base)\b[^>]*>[\s\S]*?<\s*\/\s*\1\s*>|<\s*(script|style|iframe|object|embed|svg|form|input|textarea|select|button|meta|link|base)\b[^>]*\/?>/gi;

const EVENT_ATTR_RE = /\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi;
const STYLE_ATTR_RE = /\s+style\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi;
const DANGEROUS_URL_ATTR_RE =
  /\s+(href|src)\s*=\s*(?:"\s*(?:javascript:|data:|vbscript:|\/\/)[^"]*"|'\s*(?:javascript:|data:|vbscript:|\/\/)[^']*'|[^\s>]*(?:javascript:|data:|vbscript:)[^\s>]*)/gi;

export function sanitizeHtml(html) {
  if (!html || typeof html !== "string") return "";

  return html
    .replace(/<!--[\s\S]*?-->/g, "")
    .replace(STRIP_WITH_CONTENT_RE, "")
    .replace(EVENT_ATTR_RE, "")
    .replace(STYLE_ATTR_RE, "")
    .replace(DANGEROUS_URL_ATTR_RE, "");
}

export function sanitizeHref(href, fallback = "/") {
  const val = String(href || "").trim();
  if (!val || val.startsWith("//")) return fallback;
  if (val.startsWith("/") || val.startsWith("#")) return val;
  const normalized = val.replace(/[\x00-\x20\x7F]+/g, "").toLowerCase();
  if (
    normalized.startsWith("https://") ||
    normalized.startsWith("http://") ||
    normalized.startsWith("mailto:") ||
    normalized.startsWith("tel:")
  ) {
    return val;
  }
  return fallback;
}
