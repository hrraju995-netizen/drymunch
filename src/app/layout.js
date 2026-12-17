import {
  Geist,
  Geist_Mono,
  Playfair_Display,
  Plus_Jakarta_Sans,
} from "next/font/google";

import { ToastContainer } from "react-toastify";
import "react-toastify/dist/ReactToastify.css";
import "./globals.css";

import Topbar from "@/components/Topbar";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import BottomNav from "@/components/BottomNav";
import TrackingPixels from "@/components/TrackingPixels";
import { AuthProvider } from "@/context/AuthContext";
import { CartProvider } from "@/context/CartContext";
import { SiteConfigProvider } from "@/context/SiteConfigContext";

const API_BASE = (process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api/v1").replace(/\/+$/, "");
const DEFAULT_SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL || "https://drymunch.com").replace(/\/+$/, "");

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
});

const playfairDisplay = Playfair_Display({
  variable: "--font-playfair",
  subsets: ["latin"],
  weight: ["600", "700", "800"],
});

const plusJakartaSans = Plus_Jakarta_Sans({
  variable: "--font-jakarta",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700", "800"],
});

async function fetchSiteConfigSafe() {
  try {
    const res = await fetch(`${API_BASE}/site-config`, { next: { revalidate: 60 } });
    if (!res.ok) return null;
    const json = await res.json();
    return json?.data || null;
  } catch {
    return null;
  }
}

function safeMetadataBase(rawUrl) {
  try {
    return new URL(rawUrl || DEFAULT_SITE_URL);
  } catch {
    return new URL(DEFAULT_SITE_URL);
  }
}

export async function generateMetadata() {
  const cfg = await fetchSiteConfigSafe();
  const seo = cfg?.seo || {};
  const pixels = cfg?.pixels || {};
  const faviconUrl = cfg?.header?.navbar?.favicon_url || seo.favicon_url || "";
  const baseUrl = seo.canonical_base_url || DEFAULT_SITE_URL;

  const otherMeta = {};
  if (pixels.meta_domain_verification) {
    otherMeta["facebook-domain-verification"] = pixels.meta_domain_verification;
  }
  if (seo.bing_site_verification) {
    otherMeta["msvalidate.01"] = seo.bing_site_verification;
  }

  return {
    metadataBase: safeMetadataBase(baseUrl),
    title: {
      default: seo.site_title || "Dry Munch | Pure Freeze-Dried Fruits",
      template: seo.title_template || "%s | Dry Munch Bangladesh",
    },
    description:
      seo.meta_description ||
      "Sub-zero freeze-dried and vacuum-microwave processed single-origin fruits in Bangladesh.",
    keywords: seo.meta_keywords || undefined,
    verification: seo.google_site_verification
      ? { google: seo.google_site_verification }
      : undefined,
    icons: faviconUrl
      ? { icon: faviconUrl, shortcut: faviconUrl, apple: faviconUrl }
      : undefined,
    other: Object.keys(otherMeta).length > 0 ? otherMeta : undefined,
    openGraph: {
      title: seo.site_title || "Dry Munch | Pure Freeze-Dried Fruits",
      description:
        seo.meta_description ||
        "Sub-zero freeze-dried and vacuum-microwave processed single-origin fruits in Bangladesh.",
      images: seo.og_image_url && seo.og_image_url !== "/images/hero-banner.png" ? [seo.og_image_url] : undefined,
    },
  };
}

export default async function RootLayout({ children }) {
  const cfg = await fetchSiteConfigSafe();
  const seo = cfg?.seo || {};
  const orgSchema = {
    "@context": "https://schema.org",
    "@type": "Organization",
    name: seo.organization_name || "Dry Munch Ltd.",
    url: seo.canonical_base_url || DEFAULT_SITE_URL,
    email: seo.organization_email || "concierge@drymunch.com",
    telephone: seo.organization_phone || "+880 1711-234567",
  };

  return (
    <html
      lang="en"
      suppressHydrationWarning
      className={`${geistSans.variable} ${geistMono.variable} ${playfairDisplay.variable} ${plusJakartaSans.variable} h-full antialiased`}
    >
      <body
        suppressHydrationWarning
        className="min-h-full flex flex-col bg-[#FAF9F5] text-[#1A1D19] overflow-x-clip pb-16 md:pb-0"
      >
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: JSON.stringify(orgSchema).replace(/</g, "\\u003c") }}
        />
        <SiteConfigProvider initialConfig={cfg}>
          <AuthProvider>
            <CartProvider>
              <TrackingPixels />

              {/* Topbar - Scrolls Normally */}
              <Topbar />

              {/* Navbar - Sticky on All Devices */}
              <div className="sticky top-0 z-[60] w-full">
                <Navbar />
              </div>

              {/* Main Content */}
              <main className="flex-1 w-full">{children}</main>

              {/* Footer */}
              <Footer />

              {/* Mobile Bottom Navigation (< md) */}
              <BottomNav />

              {/* Toast Notifications */}
              <ToastContainer
                position="top-center"
                autoClose={2000}
                hideProgressBar={false}
                newestOnTop
                closeOnClick
                pauseOnHover
                theme="light"
              />
            </CartProvider>
          </AuthProvider>
        </SiteConfigProvider>
      </body>
    </html>
  );
}
