import { notFound } from "next/navigation";
import CmsPageView from "../../components/CmsPageView";

const API_BASE = (process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api/v1").replace(/\/+$/, "");

async function fetchCmsPage(slug) {
  if (!slug || slug.includes(".")) return null;
  try {
    const res = await fetch(`${API_BASE}/pages/${encodeURIComponent(slug)}`, {
      cache: "no-store",
    });
    if (!res.ok) return null;
    const json = await res.json();
    return json?.data || null;
  } catch {
    return null;
  }
}

export async function generateMetadata({ params }) {
  const { slug } = await params;
  const page = await fetchCmsPage(slug);
  if (!page) {
    return { title: "Page Not Found" };
  }
  return {
    title: page.meta_title || page.title,
    description: page.meta_description || page.hero_subtitle || undefined,
  };
}

export default async function DynamicCmsPage({ params }) {
  const { slug } = await params;
  const page = await fetchCmsPage(slug);

  if (!page) {
    notFound();
  }

  return (
    <CmsPageView
      slug={slug}
      initialPage={page}
      fallbackTitle={page.title}
      fallbackEyebrow={page.eyebrow}
      fallbackSubtitle={page.hero_subtitle}
      fallbackHtml={page.content_html}
    />
  );
}
