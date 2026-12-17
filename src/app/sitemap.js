const API_BASE = (process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api/v1").replace(/\/+$/, "");

export const revalidate = 60;

export default async function sitemap() {
  let siteUrl = (process.env.NEXT_PUBLIC_SITE_URL || "https://drymunch.com").replace(/\/+$/, "");
  let products = [];
  let pages = [];
  let categories = [];

  try {
    const [cfgRes, mapRes] = await Promise.all([
      fetch(`${API_BASE}/site-config`, { next: { revalidate: 60 } }),
      fetch(`${API_BASE}/seo/sitemap-data`, { next: { revalidate: 60 } }),
    ]);

    if (cfgRes.ok) {
      const cfgJson = await cfgRes.json();
      const base = cfgJson?.data?.seo?.canonical_base_url;
      if (base) siteUrl = base.replace(/\/+$/, "");
    }

    if (mapRes.ok) {
      const mapJson = await mapRes.json();
      products = Array.isArray(mapJson?.products) ? mapJson.products : [];
      pages = Array.isArray(mapJson?.pages) ? mapJson.pages : [];
      categories = Array.isArray(mapJson?.categories) ? mapJson.categories : [];
    }
  } catch {
    // Fallback static routes when API is unreachable at build time
  }

  const staticPaths = [
    "/",
    "/category",
    "/help-orders",
    "/our-story",
    "/freeze-dry-tech",
    "/nutrition-science",
    "/harvest-standards",
    "/contact",
    "/privacy-policy",
    "/terms",
  ];

  const staticRoutes = staticPaths.map((route) => ({
    url: `${siteUrl}${route}`,
    lastModified: new Date(),
    changeFrequency: route === "/" || route === "/category" ? "daily" : "monthly",
    priority: route === "/" ? 1.0 : route === "/category" ? 0.9 : 0.6,
  }));

  const categoryRoutes = categories.map((c) => ({
    url: `${siteUrl}/category?cat=${encodeURIComponent(c.slug)}`,
    lastModified: c.updated_at ? new Date(c.updated_at) : new Date(),
    changeFrequency: "weekly",
    priority: 0.75,
  }));

  const seenStatic = new Set(staticPaths);
  const cmsRoutes = pages
    .filter((p) => !seenStatic.has(`/${p.slug}`))
    .map((p) => ({
      url: `${siteUrl}/${p.slug}`,
      lastModified: p.updated_at ? new Date(p.updated_at) : new Date(),
      changeFrequency: "weekly",
      priority: 0.7,
    }));

  const productRoutes = products.map((p) => ({
    url: `${siteUrl}/category/product/${p.slug}`,
    lastModified: p.updated_at ? new Date(p.updated_at) : new Date(),
    changeFrequency: "daily",
    priority: 0.9,
  }));

  return [...staticRoutes, ...categoryRoutes, ...cmsRoutes, ...productRoutes];
}
