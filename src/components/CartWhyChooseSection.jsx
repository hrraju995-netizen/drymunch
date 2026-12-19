"use client";

import React from "react";
import Link from "next/link";
import { useSiteConfig } from "@/context/SiteConfigContext";

const desktopCards = [
  {
    id: "sugar",
    icon: "🚫",
    iconBg: "bg-[#EEF5EE] text-[#1D4722]",
    title: "0% Added Sugar & Zero Sulfites",
    description:
      "Unlike conventional candied dried fruits, our harvest contains 0% white sugar, artificial syrups, sulfur dioxide, or synthetic preservatives. Every bite is 100% pure fruit.",
    cta: "Clean Nutrition Label →",
  },
  {
    id: "vitamin",
    icon: "⚗️",
    iconBg: "bg-[#FDF3E3] text-[#8B5E2B]",
    title: "98% Vitamin Retention",
    description:
      "Traditional sun or heat dehydrators destroy sensitive Vitamin C and enzymes. Our low-temp Vacuum Microwave Dryer removes water molecules in seconds while preserving heat-sensitive micronutrients.",
  },
  {
    id: "fairtrade",
    icon: "🤝",
    iconBg: "bg-[#EEF5EE] text-[#1D4722]",
    title: "Fair Trade Bangladeshi Harvest",
    description:
      "Direct orchard procurement provides our partner farming cooperatives in Rajshahi, Panchagarh, and Srimangal with guaranteed fair market prices, eliminating extortionate intermediary cartels.",
  },
];

const mobileCards = [
  {
    id: "chemicals",
    icon: "🚫",
    bg: "bg-[#EEF5EE] text-[#1D4722]",
    title: "Zero Chemicals",
    description: "No preservatives, sulfur, or added cane sugar.",
  },
  {
    id: "potency",
    icon: "🏅",
    bg: "bg-[#FDF1DC] text-[#8B5E2B]",
    title: "Bioactive Potency",
    description: "Preserves over 98% natural vitamins and fiber.",
  },
  {
    id: "transit",
    icon: "🚚",
    bg: "bg-[#EEF5EE] text-[#1D4722]",
    title: "Gentle Transit",
    description: "Airtight food-grade cartons delivered direct.",
  },
  {
    id: "support",
    icon: "🎧",
    bg: "bg-[#FDF1DC] text-[#8B5E2B]",
    title: "Direct Support",
    description: "Bangla & English instant phone resolution.",
  },
];

const CartWhyChooseSection = () => {
  const { config } = useSiteConfig();
  const cartCfg = config?.pages?.cart || {};

  if (cartCfg.why_enabled === false) return null;

  const whyEyebrow = cartCfg.why_eyebrow || "PURITY BEYOND STANDARDS";
  const whyHeading = cartCfg.why_heading || "Why Discerning Families Choose Dry Munch";
  const whySubtitle = cartCfg.why_subtitle || "We bridge direct harvest orchards with groundbreaking sub-ambient dehydration science, delivering real superfoods without chemical compromises.";
  const whyMobileHeading = cartCfg.why_mobile_heading || "Why Families Trust Dry Munch";
  const resolvedDesktopCards =
    Array.isArray(cartCfg.why_cards) && cartCfg.why_cards.length > 0
      ? cartCfg.why_cards.map((card, idx) => ({
          id: card.id || `why-${idx}`,
          icon: card.icon || desktopCards[idx]?.icon || "🌿",
          iconBg: desktopCards[idx]?.iconBg || (idx % 2 === 1 ? "bg-[#FDF3E3] text-[#8B5E2B]" : "bg-[#EEF5EE] text-[#1D4722]"),
          title: card.title || desktopCards[idx]?.title || "",
          description: card.description || desktopCards[idx]?.description || "",
          cta: card.ctaLabel !== undefined ? card.ctaLabel : (desktopCards[idx]?.cta || ""),
          ctaHref: card.ctaHref || "/nutrition-science",
        }))
      : desktopCards.map((c) => ({ ...c, ctaHref: "/nutrition-science" }));

  return (
    <div className="font-jakarta">
      {/* DESKTOP VIEW (matches 1st image) */}
      <div className="hidden lg:block mt-14 pt-12 border-t border-[#EFECE6]">
        <div className="text-center max-w-2xl mx-auto mb-9">
          <p className="text-[10px] font-bold uppercase tracking-[0.16em] text-[#8B5E2B] mb-2">
            {whyEyebrow}
          </p>
          <h2 className="font-playfair text-[32px] font-bold text-[#122911] leading-tight">
            {whyHeading}
          </h2>
          <p className="text-xs text-[#6A6F68] leading-relaxed mt-3">
            {whySubtitle}
          </p>
        </div>

        <div className="grid grid-cols-3 gap-5">
          {resolvedDesktopCards.map((card) => (
            <div
              key={card.id}
              className="bg-white rounded-[20px] border border-[#ECE8DF] p-6 shadow-2xs flex flex-col justify-between"
            >
              <div>
                <div
                  className={`w-10 h-10 rounded-xl flex items-center justify-center text-base mb-4 ${card.iconBg}`}
                >
                  {card.icon}
                </div>
                <h3 className="font-playfair text-[17px] font-bold text-[#122911] leading-snug mb-2">
                  {card.title}
                </h3>
                <p className="text-[11.5px] text-[#6A6F68] leading-[1.65]">
                  {card.description}
                </p>
              </div>

              {card.cta && (
                <Link
                  href={card.ctaHref}
                  className="inline-block text-[11px] font-bold text-[#8B5E2B] hover:text-[#122911] mt-4 transition-colors"
                >
                  {card.cta}
                </Link>
              )}
            </div>
          ))}
        </div>
      </div>

      {/* MOBILE VIEW (matches 3rd image) */}
      <div className="lg:hidden space-y-3.5">
        <h2 className="font-playfair text-lg font-bold text-[#122911] pt-1">
          {whyMobileHeading}
        </h2>

        <div className="grid grid-cols-2 gap-2.5">
          {mobileCards.map((card) => (
            <div
              key={card.id}
              className="bg-white rounded-2xl border border-[#ECE8DF] p-3 shadow-2xs"
            >
              <div
                className={`w-7 h-7 rounded-lg flex items-center justify-center text-xs mb-2 ${card.bg}`}
              >
                {card.icon}
              </div>
              <h3 className="text-xs font-bold text-[#122911] leading-snug">
                {card.title}
              </h3>
              <p className="text-[9.5px] text-[#6A6F68] leading-[1.45] mt-0.5">
                {card.description}
              </p>
            </div>
          ))}
        </div>

        {/* Mobile SSL + Payment Badges */}
        <div className="bg-white rounded-2xl border border-[#ECE8DF] p-3 space-y-2 shadow-2xs">
          <p className="text-[9.5px] font-semibold text-[#5C635A] text-center">
            🔒 256-Bit SSL Encrypted &amp; Trusted Farmers Alliance
          </p>
          <div className="grid grid-cols-4 gap-1.5 text-[9px] font-bold text-center">
            <span className="px-2 py-1 rounded bg-[#FCE7F3] text-[#DB2777]">
              bKash
            </span>
            <span className="px-2 py-1 rounded bg-[#FFEDD5] text-[#EA580C]">
              Nagad
            </span>
            <span className="px-2 py-1 rounded bg-[#E0F2FE] text-[#0369A1]">
              Card
            </span>
            <span className="px-2 py-1 rounded bg-[#F3F2EE] text-[#122911]">
              COD
            </span>
          </div>
        </div>
      </div>
    </div>
  );
};

export default CartWhyChooseSection;