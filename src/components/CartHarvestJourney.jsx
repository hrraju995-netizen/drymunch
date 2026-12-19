"use client";

import React from "react";
import { useSiteConfig } from "@/context/SiteConfigContext";

const desktopCards = [
  {
    id: "origin",
    icon: "🚚",
    title: "Chapai & Rajshahi",
    description:
      "Hand-plucked Fazli & Amrapali mangoes from certified non-toxic orchards along the Padma basin.",
  },
  {
    id: "process",
    icon: "🌿",
    title: "Vacuum Microwave Dry",
    description:
      "Processed at 38°C under deep negative pressure. Retains crunchy fiber, aroma, and essential natural color.",
  },
  {
    id: "packaging",
    icon: "↺",
    title: "Triple Foil Nitrogen Flush",
    description:
      "Packaged in medical-grade barrier pouches with resealable Japanese zippers for zero moisture intrusion.",
  },
];

const mobileCards = [
  {
    id: "origin",
    icon: "📍",
    title: "Pure Origin",
    subtitle: "Rajshahi & North Bengal",
  },
  {
    id: "process",
    icon: "🌡",
    title: "Vacuum Dry",
    subtitle: "40°C Low Thermal Lock",
  },
  {
    id: "packaging",
    icon: "🛡",
    title: "Airtight Seal",
    subtitle: "Triple Foil & Nitrogen Flush",
  },
];

const CartHarvestJourney = () => {
  const { config } = useSiteConfig();
  const cartCfg = config?.pages?.cart || {};

  if (cartCfg.journey_enabled === false) return null;

  const journeyTitle = cartCfg.journey_title || "Traceable Harvest Journey";
  const journeyBadge = cartCfg.journey_badge || "100% Direct From Growers";
  const resolvedDesktopCards =
    Array.isArray(cartCfg.journey_cards) && cartCfg.journey_cards.length > 0
      ? cartCfg.journey_cards.map((card, idx) => ({
          id: card.id || `journey-${idx}`,
          icon: card.icon || desktopCards[idx]?.icon || "🌿",
          title: card.title || desktopCards[idx]?.title || "",
          description: card.description || desktopCards[idx]?.description || "",
          mobileSubtitle: card.mobileSubtitle || mobileCards[idx]?.subtitle || card.description || "",
        }))
      : desktopCards;
  const resolvedMobileCards =
    Array.isArray(cartCfg.journey_cards) && cartCfg.journey_cards.length > 0
      ? cartCfg.journey_cards.map((card, idx) => ({
          id: card.id || `journey-m-${idx}`,
          icon: card.icon || mobileCards[idx]?.icon || "🌿",
          title: card.title || mobileCards[idx]?.title || "",
          subtitle: card.mobileSubtitle || mobileCards[idx]?.subtitle || "",
        }))
      : mobileCards;

  return (
    <div className="bg-[#122911] lg:bg-white rounded-2xl lg:rounded-[20px] border border-[#122911] lg:border-[#ECE8DF] p-4 sm:p-6 shadow-2xs font-jakarta text-white lg:text-[#122911]">
      <div className="flex items-center justify-between gap-2 mb-3.5 sm:mb-4">
        <h2 className="font-playfair text-base sm:text-[19px] font-bold text-white lg:text-[#122911]">
          <span className="lg:hidden">🌿 {journeyTitle}</span>
          <span className="hidden lg:inline">{journeyTitle}</span>
        </h2>
        <span className="hidden lg:inline text-[10px] font-semibold text-[#8B5E2B]">
          {journeyBadge}
        </span>
      </div>

      {/* Desktop 3-Card Grid (1st image) */}
      <div className="hidden lg:grid grid-cols-3 gap-3.5">
        {resolvedDesktopCards.map((card) => (
          <div
            key={card.id}
            className="rounded-2xl bg-[#FAF9F5] border border-[#ECE8DF] p-4"
          >
            <div className="w-7 h-7 rounded-lg bg-[#FDF3E3] text-[#8B5E2B] flex items-center justify-center text-xs mb-2.5">
              {card.icon}
            </div>
            <h3 className="text-xs font-bold text-[#122911] leading-snug">
              {card.title}
            </h3>
            <p className="text-[10px] text-[#6A6F68] leading-[1.55] mt-1">
              {card.description}
            </p>
          </div>
        ))}
      </div>

      {/* Mobile Dark Green 3-Card Grid (2nd image) */}
      <div className="grid lg:hidden grid-cols-3 gap-2">
        {resolvedMobileCards.map((card) => (
          <div
            key={card.id}
            className="rounded-xl bg-[#1D3B1D] border border-white/10 p-2.5 text-center"
          >
            <div className="w-6 h-6 mx-auto rounded-md bg-white/10 text-[#A3E6A8] flex items-center justify-center text-xs mb-1.5">
              {card.icon}
            </div>
            <h3 className="text-[10.5px] font-bold text-white leading-tight">
              {card.title}
            </h3>
            <p className="text-[8.5px] text-[#C2D6C3] leading-[1.4] mt-0.5">
              {card.subtitle}
            </p>
          </div>
        ))}
      </div>
    </div>
  );
};

export default CartHarvestJourney;