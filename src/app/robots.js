const API_BASE = (process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api/v1").replace(/\/+$/, "");

export const revalidate = 60;

export default async function robots() {
  let siteUrl = (process.env.NEXT_PUBLIC_SITE_URL || "https://drymunch.com").replace(/\/+$/, "");
  let allowIndex = true;

  try {
    const res = await fetch(`${API_BASE}/site-config`, { next: { revalidate: 60 } });
    if (res.ok) {
      const json = await res.json();
      const seo = json?.data?.seo;
      if (seo?.canonical_base_url) siteUrl = seo.canonical_base_url.replace(/\/+$/, "");
      if (typeof seo?.robots_index === "boolean") allowIndex = seo.robots_index;
    }
  } catch {
    // Fallback
  }

  return {
    rules: allowIndex
      ? { userAgent: "*", allow: "/", disallow: ["/admin", "/checkout", "/cart", "/login", "/signup"] }
      : { userAgent: "*", disallow: "/" },
    sitemap: `${siteUrl}/sitemap.xml`,
  };
}
