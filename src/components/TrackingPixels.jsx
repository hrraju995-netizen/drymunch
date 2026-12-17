"use client";

import Script from "next/script";
import { useSiteConfig } from "../context/SiteConfigContext";

const PIXEL_PATTERNS = {
  meta: /^\d{5,25}$/,
  gtm: /^GTM-[A-Z0-9]{4,20}$/i,
  ga4: /^G-[A-Z0-9]{4,20}$/i,
  tiktok: /^[A-Za-z0-9_-]{4,40}$/,
  clarity: /^[A-Za-z0-9_-]{4,40}$/,
};

function safePixelId(val, pattern) {
  const trimmed = String(val || "").trim();
  return pattern.test(trimmed) ? trimmed : "";
}

export function trackEcommerceEvent(eventName, payload = {}) {
  if (typeof window === "undefined") return;

  try {
    if (window.fbq) {
      const fbMap = {
        view_item: "ViewContent",
        add_to_cart: "AddToCart",
        begin_checkout: "InitiateCheckout",
        purchase: "Purchase",
      };
      window.fbq("track", fbMap[eventName] || eventName, payload);
    }

    if (window.gtag) {
      window.gtag("event", eventName, payload);
    }

    if (Array.isArray(window.dataLayer)) {
      window.dataLayer.push({ event: eventName, ...payload });
    }

    if (window.ttq) {
      window.ttq.track(eventName, payload);
    }
  } catch {
    // Non-blocking analytics
  }
}

export default function TrackingPixels() {
  const { config } = useSiteConfig();
  const pixels = config?.pixels;

  if (!pixels?.enabled) return null;

  const metaId = safePixelId(pixels.meta_pixel_id, PIXEL_PATTERNS.meta);
  const gtmId = safePixelId(pixels.gtm_id, PIXEL_PATTERNS.gtm);
  const ga4Id = safePixelId(pixels.ga4_id, PIXEL_PATTERNS.ga4);
  const tiktokId = safePixelId(pixels.tiktok_pixel_id, PIXEL_PATTERNS.tiktok);
  const clarityId = safePixelId(pixels.clarity_id, PIXEL_PATTERNS.clarity);

  return (
    <>
      {metaId ? (
        <Script id="dm-meta-pixel" strategy="afterInteractive">
          {`!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',${JSON.stringify(metaId)});fbq('track','PageView');`}
        </Script>
      ) : null}

      {gtmId ? (
        <Script id="dm-gtm" strategy="afterInteractive">
          {`(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',${JSON.stringify(gtmId)});`}
        </Script>
      ) : null}

      {ga4Id ? (
        <>
          <Script
            src={`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4Id)}`}
            strategy="afterInteractive"
          />
          <Script id="dm-ga4" strategy="afterInteractive">
            {`window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',${JSON.stringify(ga4Id)});`}
          </Script>
        </>
      ) : null}

      {tiktokId ? (
        <Script id="dm-tiktok" strategy="afterInteractive">
          {`!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=i;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript";o.async=!0;o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load(${JSON.stringify(tiktokId)});ttq.page();}(window,document,'ttq');`}
        </Script>
      ) : null}

      {clarityId ? (
        <Script id="dm-clarity" strategy="afterInteractive">
          {`(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script",${JSON.stringify(clarityId)});`}
        </Script>
      ) : null}
    </>
  );
}
