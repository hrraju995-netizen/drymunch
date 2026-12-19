"use client";

import React, { useEffect, useMemo, useRef, useState } from "react";
import AdvancedFreezeCrad from "./AdvancedFreezeCrad";
import { useSiteConfig } from "../context/SiteConfigContext";

const comparisonCards = [
  {
    id: "sun-hot-air",
    tag: "CONVENTIONAL",
    topIcon: "cross-circle",
    title: "Sun & Hot-Air Drying",
    subtitle:
      "Fruit exposed to 75°C heat for 24–48 hours outdoors or in blast kilns.",
    points: [
      {
        icon: "cross",
        text: "Browned caramel color due to sugar oxidation",
      },
      {
        icon: "cross",
        text: "Dense, leathery, and sticky texture stuck in teeth",
      },
      {
        icon: "cross",
        text: "Up to 75% loss of natural Vitamin C and flavonoids",
      },
      {
        icon: "cross",
        text: "Often requires sulfur dioxide preservatives",
      },
    ],
    integrityPercent: 25,
    integrityLabel: "Only ~25% Preserved",
  },
  {
    id: "oven-dehydrating",
    tag: "THERMAL DEHYDRATION",
    topIcon: "minus-circle",
    title: "Standard Oven Dehydrating",
    subtitle:
      "Warm air circulation dehydrating at 55°C–65°C over prolonged cycles.",
    points: [
      {
        icon: "check",
        text: "Moderate preservation of bulk fiber (~65%)",
      },
      {
        icon: "cross",
        text: "Chewy, rubbery bite lacking airy crunch",
      },
      {
        icon: "cross",
        text: "Heat denatures active live digestive enzymes",
      },
      {
        icon: "dash",
        text: "Residual moisture often leads to rapid spoilage",
      },
    ],
    integrityPercent: 65,
    integrityLabel: "~65% Preserved (Tough Chew)",
  },
  {
    id: "freeze-drying",
    tag: "THE DRY MUNCH STANDARD",
    badge: "Gold Standard",
    title: "Sub-Zero Freeze Drying",
    subtitle:
      "Deep cryogenic freezing at -40°C followed by sub-atmospheric ice sublimation.",
    points: [
      {
        icon: "star",
        boldPrefix: "Intact Cellular Structure:",
        text: "Zero shrinkage creates an ultra-crispy, melt-in-mouth airy crunch",
      },
      {
        icon: "star",
        boldPrefix: "98%+ Bioactive Nutrition:",
        text: "Retains fragile vitamin C, live enzymes, and potent flavonoids",
      },
      {
        icon: "star",
        boldPrefix: "100% Vivid Natural Color:",
        text: "Retains authentic garden-fresh pigments without caramelization",
      },
      {
        icon: "star",
        boldPrefix: "Aroma Lock Technology:",
        text: "Preserves fresh orchard scent, natural fruit sugars, and terpenes",
      },
    ],
    integrityPercent: 98,
    integrityLabel: "98%+ Clinically Intact",
  },
];

const AdvancedFreeze = () => {
  const [activeSlide, setActiveSlide] = useState(0);
  const [isPaused, setIsPaused] = useState(false);
  const touchStartXRef = useRef(null);

  const { config, loaded } = useSiteConfig();
  const sec = config?.sections?.home?.freeze_drying || {};
  const sc = config?.theme?.section_colors || {};

  const resolvedCards = useMemo(() => {
    if (!loaded || !Array.isArray(sec.cards) || sec.cards.length === 0) {
      return comparisonCards;
    }
    return sec.cards.map((card, idx) => {
      const fallback = comparisonCards[idx] || comparisonCards[comparisonCards.length - 1];
      const isHighlight = Boolean(card.badge) || card.id === "freeze-drying" || idx === sec.cards.length - 1;
      const lines = typeof card.points_text === "string"
        ? card.points_text.split(/\r?\n/).map((l) => l.trim()).filter(Boolean)
        : [];
      const points = lines.length > 0
        ? lines.map((line, pIdx) => {
            if (isHighlight) {
              const colonIdx = line.indexOf(":");
              if (colonIdx > 0) {
                return {
                  icon: "star",
                  boldPrefix: line.slice(0, colonIdx + 1),
                  text: line.slice(colonIdx + 1).trim(),
                };
              }
              return { icon: "star", text: line };
            }
            const iconFallback = fallback?.points?.[pIdx]?.icon || (idx === 1 ? (pIdx === 0 ? "check" : pIdx === lines.length - 1 ? "dash" : "cross") : "cross");
            return { icon: iconFallback, text: line };
          })
        : fallback.points;

      return {
        id: card.id || fallback.id || `card-${idx}`,
        tag: card.tag || fallback.tag,
        badge: card.badge !== undefined ? card.badge : fallback.badge,
        topIcon: card.topIcon || fallback.topIcon,
        title: card.title || fallback.title,
        subtitle: card.subtitle || fallback.subtitle,
        points,
        integrityPercent: Number(card.integrityPercent ?? fallback.integrityPercent ?? 0),
        integrityLabel: card.integrityLabel || fallback.integrityLabel,
      };
    });
  }, [loaded, sec.cards]);

  const totalSlides = resolvedCards.length;

  useEffect(() => {
    if (isPaused || typeof window === "undefined") return;
    const mq = window.matchMedia("(max-width: 639px)");
    if (!mq.matches) return;
    const timer = setInterval(() => {
      setActiveSlide((prev) => (prev + 1) % totalSlides);
    }, 3600);
    return () => clearInterval(timer);
  }, [isPaused, totalSlides]);

  const handleTouchStart = (e) => {
    setIsPaused(true);
    touchStartXRef.current = e.touches[0].clientX;
  };

  const handleTouchEnd = (e) => {
    if (touchStartXRef.current === null) {
      setIsPaused(false);
      return;
    }
    const deltaX = e.changedTouches[0].clientX - touchStartXRef.current;
    touchStartXRef.current = null;

    if (Math.abs(deltaX) > 40) {
      if (deltaX < 0) {
        setActiveSlide((prev) => (prev + 1) % totalSlides);
      } else {
        setActiveSlide((prev) => (prev - 1 + totalSlides) % totalSlides);
      }
    }
    setIsPaused(false);
  };

  if (loaded && sec.enabled === false) return null;

  const isCustomHeading = loaded && Boolean(sec.heading);
  const isCustomDesc = loaded && Boolean(sec.description);
  const isCustomPill = loaded && Boolean(sec.validation_pill);
  const freezeBg = sc.freeze_bg && sc.freeze_bg.toUpperCase() !== "#FFFFFF" && sc.freeze_bg.toUpperCase() !== "#FAF9F5" ? sc.freeze_bg : undefined;

  return (
    <section
      className="w-full bg-[#FAF9F5] font-jakarta py-12 sm:py-16 lg:py-20 border-b border-[#EFECE6]"
      style={{ backgroundColor: freezeBg }}
    >
      <div className="container px-3.5 sm:px-6 lg:px-8">
        {/* Top Eyebrow */}
        <p className="text-[10.5px] sm:text-xs font-bold uppercase tracking-[0.12em] text-[#8B5E2B] mb-2.5 sm:mb-3">
          {loaded && sec.eyebrow ? sec.eyebrow : "STATE-OF-THE-ART FOOD ENGINEERING"}
        </p>

        {/* Section Heading (Playfair Display) */}
        <h2 className="font-playfair text-[28px] sm:text-4xl lg:text-5xl xl:text-[52px] font-bold text-[#122911] leading-[1.15] tracking-tight max-w-[920px] mb-4 sm:mb-5">
          {isCustomHeading ? (
            sec.heading
          ) : (
            <>
              Why Advanced Freeze Drying Beats
              <br />
              Conventional Hot-Air &amp; Sun Drying
            </>
          )}
        </h2>

        {/* Description + Right Validation Pill */}
        <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-6 mb-8 sm:mb-12">
          <p className="text-[#4E544C] text-xs sm:text-base lg:text-[16.5px] leading-[1.68] max-w-[880px] font-normal">
            {isCustomDesc
              ? sec.description
              : "Conventional drying relies on intense thermal heat that oxidizes fruit sugars, browns pigments, and leaches up to 80% of delicate vitamins. Dry Munch utilizes sub-zero deep freezing down to -40°C followed by high-vacuum sublimation—vaporizing ice directly into vapor without liquid melting to preserve cellular integrity, natural color, and crispness."}
          </p>

          <div className="inline-flex items-center gap-2.5 bg-white border border-[#E5E2D9] rounded-2xl sm:rounded-full px-3.5 sm:px-4 py-2.5 shadow-2xs shrink-0 self-start lg:self-auto">
            <span
              className="inline-flex items-end gap-0.5 h-3.5 shrink-0"
              aria-hidden="true"
            >
              <span className="w-1 h-1.5 bg-[#122911] rounded-xs" />
              <span className="w-1 h-2.5 bg-[#122911] rounded-xs" />
              <span className="w-1 h-3.5 bg-[#122911] rounded-xs" />
            </span>
            <span className="text-[11px] sm:text-xs font-semibold text-[#1A1D19] leading-snug">
              {isCustomPill ? sec.validation_pill : "Validated by Institute of Food Science & Tech, Dhaka"}
            </span>
          </div>
        </div>

        {/* Mobile Auto-Slider (< sm) */}
        <div
          className="block sm:hidden"
          onMouseEnter={() => setIsPaused(true)}
          onMouseLeave={() => setIsPaused(false)}
          onTouchStart={handleTouchStart}
          onTouchEnd={handleTouchEnd}
        >
          <div className="overflow-hidden rounded-2xl">
            <div
              className="flex transition-transform duration-500 ease-out"
              style={{ transform: `translateX(-${activeSlide * 100}%)` }}
            >
              {resolvedCards.map((item) => (
                <div key={item.id} className="w-full shrink-0 flex">
                  <AdvancedFreezeCrad item={item} />
                </div>
              ))}
            </div>
          </div>

          {/* Slider Dots */}
          <div className="flex items-center justify-center gap-2 mt-4">
            {resolvedCards.map((card, idx) => {
              const isCurrent = activeSlide === idx;
              return (
                <button
                  key={card.id}
                  type="button"
                  onClick={() => setActiveSlide(idx)}
                  aria-label={`Show ${card.title}`}
                  className={`h-2 rounded-full transition-all duration-300 cursor-pointer ${
                    isCurrent
                      ? "w-6 bg-[#122911]"
                      : "w-2 bg-[#D6D1C6] hover:bg-[#B8B2A6]"
                  }`}
                />
              );
            })}
          </div>
        </div>

        {/* Tablet 2-Column & Desktop 3-Column Grid (sm+) */}
        <div className="hidden sm:grid sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7 items-stretch">
          {resolvedCards.map((item) => (
            <AdvancedFreezeCrad key={item.id} item={item} />
          ))}
        </div>
      </div>
    </section>
  );
};

export default AdvancedFreeze;