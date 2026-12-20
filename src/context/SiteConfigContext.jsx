"use client";

import React, { createContext, useCallback, useContext, useEffect, useState } from "react";
import { apiFetch } from "../lib/api";

const ALLOWED_FONTS = new Set([
  "Playfair Display",
  "Plus Jakarta Sans",
  "Lora",
  "Merriweather",
  "Inter",
  "DM Sans",
  "Poppins",
]);

export const DEFAULT_SITE_CONFIG = {
  theme: {
    colors: {
      page_bg: "#FAF9F5",
      primary_dark: "#122911",
      primary_green: "#1E3F20",
      accent_amber: "#8B5E2B",
      accent_gold: "#E5A93D",
      surface_cream: "#F1E8D7",
      surface_white: "#FFFFFF",
      text_body: "#435343",
      text_muted: "#6E7A6E",
      border_subtle: "#E6E2D8",
    },
    typography: {
      heading_font: "Playfair Display",
      body_font: "Plus Jakarta Sans",
      font_scale: 1.0,
    },
    section_colors: {
      topbar_bg: "#1E3F20",
      topbar_text: "#FFFFFF",
      navbar_bg: "#FAF9F5",
      navbar_text: "#122911",
      banner_bg: "#FAF9F5",
      banner_text: "#122911",
      freeze_bg: "#FFFFFF",
      freeze_text: "#122911",
      signature_bg: "#FAF9F5",
      signature_text: "#122911",
      micronutrient_bg: "#FAF9F5",
      micronutrient_text: "#122911",
      reviews_bg: "#FAF9F5",
      reviews_text: "#122911",
      cod_bg: "#09260D",
      cod_text: "#FFFFFF",
      footer_bg: "#FAF9F5",
      footer_text: "#4E544C",
    },
  },
  header: {
    topbar: {
      enabled: true,
      promo_text: "100% Sub-Zero Freeze-Dried • 98%+ Nutrition • Dhaka ৳80 & BD ৳120",
      hotline_label: "Order Hotline:",
      hotline_phone: "+880 1711-234567",
    },
    navbar: {
      brand_name: "Dry Munch",
      brand_subtitle: "PURE BENGAL HARVEST",
      logo_url: "",
      favicon_url: "",
      guarantee_badge: "100% Preservative Free Guarantee",
      search_placeholder: "Search freeze-dried mango, guava, banana, superfoods...",
      help_orders_label: "Help & Orders",
      help_orders_hours: "9 AM - 10 PM",
      cart_label: "Cart",
      nav_items: [
        { label: "Home", href: "/" },
        { label: "Shop Superfoods", href: "/category" },
        { label: "Nutrition Science", href: "/nutrition-science" },
        { label: "Freeze-Dry Tech", href: "/freeze-dry-tech" },
        { label: "Our Story", href: "/our-story" },
        { label: "Contact Us", href: "/contact" },
      ],
      bottom_nav: [
        { id: "home", label: "Home", href: "/" },
        { id: "products", label: "Products", href: "/category" },
        { id: "nutrition", label: "Nutrition", href: "/nutrition-science" },
        { id: "cart", label: "Cart", href: "/cart" },
        { id: "orders", label: "Orders", href: "/help-orders" },
      ],
    },
  },
  footer: {
    brand_description:
      "Bangladesh's premier single-origin sub-zero freeze-dried superfood brand. Retaining 98%+ vitamins and authentic Bengal flavor without preservatives.",
    badges: ["BSTI Certified", "100% Halal Verified"],
    col2_heading: "8 Signature Fruits",
    quick_links: [],
    dispatch_heading: "Dispatch & Delivery",
    dispatch_note: "",
    office_heading: "Corporate Office",
    payment_heading: "Accepted Payment Methods in Bangladesh:",
    office_name: "Dry Munch Ltd.",
    address_line_1: "House 42, Road 11, Gulshan-2",
    address_line_2: "Dhaka-1212, Bangladesh",
    email: "concierge@drymunch.com",
    phone: "+880 1711-234567",
    dispatch_dhaka_title: "Dhaka Metro Courier (৳80)",
    dispatch_dhaka_text: "Express dispatch within 24 hours across Dhaka North & South.",
    dispatch_outside_title: "Nationwide 64 Districts (৳120)",
    dispatch_outside_text: "Insured air-tight courier via Pathao, Steadfast, and RedX (2–3 days).",
    payment_methods: ["Cash on Delivery", "bKash", "Nagad", "SSLCommerz"],
    copyright: "© 2026 Dry Munch Bangladesh. All rights reserved.",
    legal_links: [
      { label: "Privacy Policy", href: "/privacy-policy" },
      { label: "Terms & Conditions", href: "/terms" },
      { label: "Harvest Standards", href: "/harvest-standards" },
    ],
  },
  sections: {
    home: {
      banner: {
        enabled: true,
        badge: "Revolutionizing Healthy Snacking in Bangladesh",
        heading: "Nature’s Purest Crunch, Freeze-Dried to Perfection.",
        description:
          "100% pure Rajshahi mangoes, Bogura berries, and Barishal guavas sub-zero vacuum dehydrated at -40°C to preserve 98% of fresh vitamins, natural enzymes, and vibrant authentic aroma. Zero sugar added, zero oil, zero preservatives.",
        primary_cta_label: "Shop Superfoods",
        primary_cta_href: "/category",
        secondary_cta_label: "How It Works",
        secondary_cta_href: "/freeze-dry-tech",
        batch_badge: "Heritage Batch #084",
        batch_title: "Sun-Kissed Bengal Superfoods",
      },
      freeze_drying: {
        enabled: true,
        eyebrow: "STATE-OF-THE-ART FOOD ENGINEERING",
        heading: "Why Advanced Freeze Drying Beats Conventional Hot-Air & Sun Drying",
        description:
          "Hot dehydration shrivels cells, oxidizes sensitive polyphenols, and destroys heat-labile Vitamin C. Sub-zero sublimation preserves cellular honeycombs so every slice delivers an airy, melt-in-the-mouth crunch.",
        validation_pill: "Validated by BCSIR & SGS Accredited Nutritional Testing",
      },
      signature_fruits: {
        enabled: true,
        eyebrow: "SINGLE-ORIGIN BANGLADESHI HARVESTS",
        heading: "The 8 Signature Dried Fruits",
        subtitle:
          "Pure 250g & 500g resealable packs harvested from iconic regions across Bangladesh. Zero added sugar, zero oil, zero artificial colors.",
      },
      micronutrient: {
        enabled: true,
        eyebrow: "LABORATORY VERIFIED BIO-AVAILABILITY",
        heading: "98%+ Micro-Nutrient Density vs. Fresh",
        description:
          "Unlike sun-dried or fried fruit chips, sub-zero freeze-drying bypasses liquid thermal stress, locking natural electrolytes, antioxidants, and live phyto-nutrients inside.",
        callout:
          "Less than 2% residual moisture prevents microbial spoilage naturally without chemical preservatives.",
      },
      reviews: {
        enabled: true,
        eyebrow: "LOVED ACROSS BANGLADESH",
        heading: "Trusted by Parents, Doctors & Athletes",
        subtitle:
          "Verified reviews from real families enjoying clean, preservative-free Bangladeshi superfoods every day.",
      },
      cod: {
        enabled: true,
        pill: "FAST RELIABLE LOGISTICS",
        heading: "Cash on Delivery Across All 64 Districts",
        description:
          "Order with complete peace of mind. Inspect our tamper-sealed nitrogen-flushed foil packaging right at your doorstep before paying.",
        cta_label: "Start Healthy Snacking Now",
        cta_href: "/category",
      },
    },
  },
  seo: {
    site_title: "Dry Munch | 100% Pure Sub-Zero Freeze-Dried Fruits in Bangladesh",
    organization_name: "Dry Munch Ltd.",
  },
  pixels: {
    enabled: true,
    meta_pixel_id: "",
    gtm_id: "",
    ga4_id: "",
    tiktok_pixel_id: "",
    clarity_id: "",
  },
  shipping: {
    dhaka_fee: 80,
    outside_fee: 120,
    free_delivery_threshold: 1500,
    vat_percent: 0,
    vat_label: "VAT",
    estimated_dhaka_days: "1–2 business days",
    estimated_outside_days: "2–4 business days",
    allow_cod_outside_dhaka: true,
  },
  payments: {
    cod_enabled: true,
    bkash_enabled: true,
    nagad_enabled: true,
    sslcommerz_enabled: true,
  },
  sms: {
    otp_enabled: true,
    whatsapp_enabled: true,
  },
  pages: {
    shop: {
      desktop_columns: 3,
      mobile_columns: 2,
      products_per_page: 6,
      pagination_mode: "load_more",
      default_in_stock_only: false,
      default_no_sugar_only: false,
      default_weight: "250g",
      quick_pills_enabled: true,
      sidebar: { enabled: true },
      mid_banner: { enabled: true, after_rows: 1 },
      pledge: { enabled: true },
      faq: { enabled: true },
    },
    product_detail: {
      nutrition_enabled: true,
      related_enabled: true,
      reviews_enabled: true,
    },
    cart: {
      booster_enabled: true,
      journey_enabled: true,
      why_enabled: true,
    },
    checkout: {
      vacuum_box_enabled: true,
      help_box_enabled: true,
    },
    other: {
      cms_show_bottom_ctas: true,
    },
  },
};

function isPlainObject(val) {
  return Boolean(val) && typeof val === "object" && !Array.isArray(val);
}

function deepMergeConfig(base, incoming) {
  if (!isPlainObject(base)) return incoming === undefined ? base : incoming;
  if (!isPlainObject(incoming)) return base;
  const out = { ...base };
  Object.keys(incoming).forEach((key) => {
    const incVal = incoming[key];
    const baseVal = base[key];
    if (incVal === undefined) return;
    if (isPlainObject(baseVal) && isPlainObject(incVal)) {
      out[key] = deepMergeConfig(baseVal, incVal);
    } else {
      out[key] = incVal;
    }
  });
  return out;
}

function mergeSiteConfig(prev, incoming) {
  if (!incoming) return prev;
  return {
    ...prev,
    theme: deepMergeConfig(prev.theme, incoming.theme),
    header: deepMergeConfig(prev.header, incoming.header),
    footer: deepMergeConfig(prev.footer, incoming.footer),
    sections: deepMergeConfig(prev.sections, incoming.sections),
    pages: deepMergeConfig(prev.pages || {}, incoming.pages || {}),
    seo: deepMergeConfig(prev.seo, incoming.seo),
    pixels: deepMergeConfig(prev.pixels, incoming.pixels),
    shipping: deepMergeConfig(prev.shipping, incoming.shipping),
    payments: deepMergeConfig(prev.payments, incoming.payments),
    sms: deepMergeConfig(prev.sms, incoming.sms),
  };
}

const SiteConfigContext = createContext({
  config: DEFAULT_SITE_CONFIG,
  loaded: false,
  refreshConfig: async () => {},
});

export function SiteConfigProvider({ children, initialConfig = null }) {
  const [config, setConfig] = useState(() =>
    mergeSiteConfig(DEFAULT_SITE_CONFIG, initialConfig)
  );
  const [loaded, setLoaded] = useState(Boolean(initialConfig));

  const refreshConfig = useCallback(async () => {
    try {
      const res = await apiFetch("/site-config", { cache: "no-store" });
      if (!res?.data) return;
      setConfig((prev) => mergeSiteConfig(prev, res.data));
    } catch {
      // keep existing config on transient network errors
    } finally {
      setLoaded(true);
    }
  }, []);

  useEffect(() => {
    let active = true;
    apiFetch("/site-config", { cache: "no-store" })
      .then((res) => {
        if (!active || !res?.data) return;
        setConfig((prev) => mergeSiteConfig(prev, res.data));
        setLoaded(true);
      })
      .catch(() => {
        if (active) setLoaded(true);
      });

    return () => {
      active = false;
    };
  }, []);

  // Apply custom CSS tokens & typography ONLY when modified from defaults
  useEffect(() => {
    if (!loaded || typeof document === "undefined") return;
    const root = document.documentElement;
    const colors = config.theme?.colors || {};
    const typo = config.theme?.typography || {};

    if (colors.page_bg && colors.page_bg.toUpperCase() !== "#FAF9F5") {
      document.body.style.backgroundColor = colors.page_bg;
    } else {
      document.body.style.backgroundColor = "";
    }

    if (colors.primary_dark && colors.primary_dark.toUpperCase() !== "#122911") {
      document.body.style.color = colors.primary_dark;
    } else {
      document.body.style.color = "";
    }

    Object.entries(colors).forEach(([k, v]) => {
      if (typeof v === "string" && /^#[0-9A-Fa-f]{6}$/.test(v)) {
        root.style.setProperty(`--dm-${k.replaceAll("_", "-")}`, v);
      }
    });

    const scale = Number(typo.font_scale || 1.0);
    if (scale !== 1.0 && scale >= 0.85 && scale <= 1.25) {
      root.style.fontSize = `${Math.round(scale * 16)}px`;
    } else {
      root.style.fontSize = "";
    }

    const customFonts = [];
    const headingFont = ALLOWED_FONTS.has(typo.heading_font) ? typo.heading_font : "Playfair Display";
    const bodyFont = ALLOWED_FONTS.has(typo.body_font) ? typo.body_font : "Plus Jakarta Sans";

    if (headingFont !== "Playfair Display") {
      customFonts.push(headingFont);
      root.style.setProperty("--font-playfair", `"${headingFont}", Georgia, serif`);
    } else {
      root.style.removeProperty("--font-playfair");
    }

    if (bodyFont !== "Plus Jakarta Sans") {
      customFonts.push(bodyFont);
      root.style.setProperty("--font-jakarta", `"${bodyFont}", system-ui, sans-serif`);
    } else {
      root.style.removeProperty("--font-jakarta");
    }

    if (customFonts.length > 0) {
      const linkId = "dm-custom-google-fonts";
      let link = document.getElementById(linkId);
      const families = customFonts
        .map((f) => `family=${encodeURIComponent(f)}:wght@400;600;700;800`)
        .join("&");
      const href = `https://fonts.googleapis.com/css2?${families}&display=swap`;
      if (!link) {
        link = document.createElement("link");
        link.id = linkId;
        link.rel = "stylesheet";
        document.head.appendChild(link);
      }
      if (link.href !== href) link.href = href;
    }
  }, [loaded, config.theme]);

  useEffect(() => {
    if (!loaded || typeof document === "undefined") return;
    const faviconUrl = config?.header?.navbar?.favicon_url;
    if (!faviconUrl) return;
    let iconLink = document.querySelector("link[rel='icon'][data-dm-dynamic]");
    if (!iconLink) {
      iconLink = document.createElement("link");
      iconLink.rel = "icon";
      iconLink.setAttribute("data-dm-dynamic", "1");
      document.head.appendChild(iconLink);
    }
    iconLink.href = faviconUrl;
  }, [loaded, config?.header?.navbar?.favicon_url]);

  return (
    <SiteConfigContext.Provider value={{ config, loaded, refreshConfig }}>
      {children}
    </SiteConfigContext.Provider>
  );
}

export function useSiteConfig() {
  return useContext(SiteConfigContext);
}
