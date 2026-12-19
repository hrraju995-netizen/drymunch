"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { apiFetch } from "../lib/api";
import { sanitizeHtml } from "../lib/sanitizeHtml";
import { useSiteConfig } from "../context/SiteConfigContext";

export default function CmsPageView({
  slug,
  initialPage = null,
  fallbackTitle,
  fallbackEyebrow,
  fallbackSubtitle,
  fallbackHtml,
}) {
  const { config } = useSiteConfig();
  const otherCfg = config?.pages?.other || {};
  const [page, setPage] = useState(() => ({
    title: initialPage?.title || fallbackTitle,
    eyebrow: initialPage?.eyebrow || fallbackEyebrow,
    hero_subtitle: initialPage?.hero_subtitle || fallbackSubtitle,
    content_html: initialPage?.content_html || fallbackHtml,
  }));

  useEffect(() => {
    if (initialPage) return;
    let active = true;
    apiFetch(`/pages/${encodeURIComponent(slug)}`)
      .then((res) => {
        if (active && res?.data) {
          setPage({
            title: res.data.title || fallbackTitle,
            eyebrow: res.data.eyebrow || fallbackEyebrow,
            hero_subtitle: res.data.hero_subtitle || fallbackSubtitle,
            content_html: res.data.content_html || fallbackHtml,
          });
        }
      })
      .catch(() => {});

    return () => {
      active = false;
    };
  }, [slug, initialPage, fallbackTitle, fallbackEyebrow, fallbackSubtitle, fallbackHtml]);

  const safeHtml = sanitizeHtml(page.content_html || "");

  return (
    <article className="min-h-[65vh] bg-[#FAF9F5] py-14 px-4 sm:px-6 font-jakarta">
      <div className="max-w-4xl mx-auto">
        {page.eyebrow ? (
          <span className="inline-block rounded-full bg-[#EFE7D8] border border-[#E2D6C1] px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-4">
            {page.eyebrow}
          </span>
        ) : null}

        <h1 className="font-playfair text-3xl sm:text-5xl font-bold text-[#122911] leading-tight">
          {page.title}
        </h1>

        {page.hero_subtitle ? (
          <p className="mt-4 text-base sm:text-lg text-[#4E5A4E] leading-relaxed">
            {page.hero_subtitle}
          </p>
        ) : null}

        <div
          className="mt-8 bg-white rounded-2xl border border-[#E6E2D8] p-6 sm:p-10 shadow-sm space-y-4 text-[#344234] leading-relaxed [&_h3]:font-playfair [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-[#122911] [&_h3]:pt-3 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:my-1"
          dangerouslySetInnerHTML={{ __html: safeHtml }}
        />

        {otherCfg.cms_show_bottom_ctas !== false && (
          <div className="mt-8 flex flex-wrap items-center justify-between gap-3">
            <Link
              href={otherCfg.cms_primary_cta_href || "/category"}
              className="inline-flex items-center rounded-full bg-[#1E3F20] hover:bg-[#152D17] text-white px-6 py-3 text-sm font-bold transition-colors"
            >
              {otherCfg.cms_primary_cta_label || "Explore Pure Superfoods →"}
            </Link>
            <Link
              href={otherCfg.cms_secondary_cta_href || "/help-orders"}
              className="inline-flex items-center rounded-full border border-[#DCD7CC] bg-white hover:bg-[#F5F2EA] text-[#122911] px-5 py-2.5 text-sm font-semibold"
            >
              {otherCfg.cms_secondary_cta_label || "Track an Existing Order"}
            </Link>
          </div>
        )}
      </div>
    </article>
  );
}
