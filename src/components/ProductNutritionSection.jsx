
"use client";

import React, { useEffect, useRef, useState } from "react";

const defaultRetentionBars = [
  {
    label: "Dry Munch Vacuum Microwave Drying (38°C)",
    percent: 98,
    valueText: "98% Retention",
    color: "#0E3414",
    highlighted: true,
  },
  {
    label: "Traditional Freeze Drying (-40°C Lyophilization)",
    percent: 92,
    valueText: "92% Retention",
    color: "#6E736C",
    highlighted: false,
  },
  {
    label: "Standard Commercial Hot-Air Tunnel (70°C+)",
    percent: 42,
    valueText: "42% Retention (Enzymes Destroyed)",
    color: "#D97A7A",
    highlighted: false,
  },
];

const defaultNutritionRows = [
  { label: "Energy / Calories", value: "320 kcal", highlight: "green" },
  { label: "Dietary Fiber (Supports Digestion)", value: "9.4 g (34% Daily Value)" },
  { label: "Natural Vitamin A (as Beta-Carotene)", value: "780 mcg RAE (87% DV)" },
  { label: "Natural Vitamin C (Bioactive Ascorbic Acid)", value: "48 mg (53% DV)" },
  { label: "Potassium (Electrolyte Balance)", value: "450 mg (10% DV)" },
  { label: "Natural Fruit Fructose & Glucose", value: "58 g" },
  {
    label: "Added Refined Sugar / Syrups",
    value: "0.00 g (Strictly Zero)",
    highlight: "amber",
  },
  {
    label: "Artificial Sulfites & Colorants",
    value: "0.00 mg (None)",
    highlight: "amber",
  },
];

const RetentionAnimatedBar = ({ bar, animate, duration = 1100 }) => {
  const targetPercent = Math.min(
    Math.max(Number(bar?.percent) || 0, 0),
    100
  );

  const [currentPercent, setCurrentPercent] = useState(0);

  useEffect(() => {
    if (!animate) return;

    const prefersReduced =
      typeof window !== "undefined" &&
      window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;

    let frameId;
    const startTime = performance.now();

    const step = (now) => {
      if (prefersReduced) {
        setCurrentPercent(targetPercent);
        return;
      }
      const elapsed = now - startTime;
      const progress = Math.min(elapsed / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);

      setCurrentPercent(Math.round(eased * targetPercent));

      if (progress < 1) {
        frameId = requestAnimationFrame(step);
      } else {
        setCurrentPercent(targetPercent);
      }
    };

    frameId = requestAnimationFrame(step);

    return () => {
      if (frameId) cancelAnimationFrame(frameId);
    };
  }, [animate, targetPercent, duration]);

  const displayedPercent = animate ? currentPercent : 0;

  const formatAnimatedValue = () => {
    const rawText = bar?.valueText || `${targetPercent}%`;

    if (/\d+%/.test(rawText)) {
      return rawText.replace(/\d+%/, `${displayedPercent}%`);
    }

    return `${displayedPercent}%`;
  };

  return (
    <div>
      <div className="flex items-start sm:items-center justify-between gap-3 text-[10.5px] sm:text-xs mb-2">
        <span
          className={`leading-relaxed ${
            bar?.highlighted
              ? "font-bold text-[#122911]"
              : "font-medium text-[#4E544C]"
          }`}
        >
          {bar?.highlighted ? `✓ ${bar.label}` : bar?.label}
        </span>

        <span
          className={`font-bold shrink-0 tabular-nums ${
            bar?.highlighted
              ? "text-[#122911]"
              : targetPercent < 50
              ? "text-[#C55A5A]"
              : "text-[#6A6F68]"
          }`}
        >
          {formatAnimatedValue()}
        </span>
      </div>

      <div
        className="w-full h-2.5 rounded-full bg-[#F1EFE9] overflow-hidden"
        role="progressbar"
        aria-valuenow={displayedPercent}
        aria-valuemin={0}
        aria-valuemax={100}
        aria-label={bar?.label}
      >
        <div
          className="h-full rounded-full"
          style={{
            width: `${displayedPercent}%`,
            backgroundColor: bar?.color || "#0E3414",
          }}
        />
      </div>
    </div>
  );
};

const ProductNutritionSection = ({ product = {} }) => {
  const sectionRef = useRef(null);
  const [hasEnteredView, setHasEnteredView] = useState(false);

  useEffect(() => {
    const element = sectionRef.current;

    if (!element) return;

    if (typeof IntersectionObserver === "undefined") {
      Promise.resolve().then(() => setHasEnteredView(true));
      return;
    }

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setHasEnteredView(true);
          observer.disconnect();
        }
      },
      { threshold: 0.15 }
    );

    observer.observe(element);

    return () => observer.disconnect();
  }, []);

  const retentionBars =
    Array.isArray(product?.retentionBars) &&
    product.retentionBars.length > 0
      ? product.retentionBars
      : defaultRetentionBars;

  const nutritionRows =
    Array.isArray(product?.nutritionRows) &&
    product.nutritionRows.length > 0
      ? product.nutritionRows
      : defaultNutritionRows;

  return (
    <section
      ref={sectionRef}
      className="mb-14 sm:mb-16 font-jakarta"
      aria-labelledby="product-nutrition-heading"
    >
      <div className="max-w-[680px] mb-7">
        <p className="text-[9.5px] font-bold uppercase tracking-[0.13em] text-[#8B5E2B] mb-2">
          {product?.nutritionEyebrow ||
            "LABORATORY NUTRITIONAL PROFILE"}
        </p>

        <h2
          id="product-nutrition-heading"
          className="font-playfair text-3xl sm:text-4xl font-bold text-[#122911] leading-tight mb-2.5"
        >
          {product?.nutritionHeading ||
            "Pure Orchard Bioactive Retention"}
        </h2>

        <p className="text-xs sm:text-[12.5px] text-[#5C635A] leading-[1.7]">
          {product?.nutritionLead ||
            "Unlike industrial sun drying which oxidizes nutrients or commercial heat dehydrators that scorch enzymes, Vacuum Microwave Drying (VMD) boils water out at human body temperatures inside a negative atmosphere chamber."}
        </p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
        {/* Retention Card */}
        <div className="lg:col-span-6 bg-white rounded-[20px] border border-[#ECE8DF] p-5 sm:p-6 shadow-sm">
          <div className="flex items-start justify-between gap-2 mb-1.5">
            <h3 className="font-playfair text-lg sm:text-xl font-bold text-[#122911]">
              {product?.retentionTitle ||
                "Bioactive Vitamin & Enzyme Retention"}
            </h3>

            <span className="text-[#8B5E2B] text-lg shrink-0" aria-hidden="true">
              📈
            </span>
          </div>

          <p className="text-[11px] text-[#6A6F68] leading-[1.65] mb-6">
            {product?.retentionSub ||
              "Independent laboratory chromatography test measuring preservation of heat-sensitive bio-nutrients after drying."}
          </p>

          <div className="space-y-5 mb-6">
            {retentionBars.map((bar, idx) => (
              <RetentionAnimatedBar
                key={`${bar.label || "bar"}-${idx}`}
                bar={bar}
                animate={hasEnteredView}
                duration={1100 + idx * 150}
              />
            ))}
          </div>

          <div className="rounded-xl bg-[#FAF9F5] border border-[#ECE8DF] px-3.5 py-3 flex items-start gap-2 text-[10px] sm:text-[10.5px] font-medium text-[#5C635A] leading-relaxed">
            <span className="text-[#8B5E2B] shrink-0" aria-hidden="true">
              🔬
            </span>

            <span>
              {product?.retentionLabNote ||
                "Tested in compliance with BSTI ISO-17025 Certified Agricultural Bio-assay, Dhaka."}
            </span>
          </div>
        </div>

        {/* Nutrition Facts Card */}
        <div className="lg:col-span-6 bg-white rounded-[20px] border border-[#ECE8DF] p-5 sm:p-6 shadow-sm">
          <div className="flex flex-wrap items-center justify-between gap-2 mb-1">
            <h3 className="font-playfair text-lg sm:text-xl font-bold text-[#122911]">
              {product?.nutritionTitle || "Nutrition Facts"}
            </h3>

            <span className="px-2.5 py-1 rounded-md bg-[#FDF2D6] text-[#8A5A14] text-[9.5px] font-bold">
              {product?.nutritionBadge || "100% Pure Fruit"}
            </span>
          </div>

          <p className="text-[10.5px] text-[#7A7E78] mb-4">
            {product?.nutritionMeta ||
              "Serving Size: 100g Pure Dried Fruit"}
          </p>

          <div className="divide-y divide-[#F2EFE7]">
            {nutritionRows.map((row, idx) => (
              <div
                key={`${row.label || "nutrition"}-${idx}`}
                className={`py-3 px-2.5 flex items-start sm:items-center justify-between gap-3 text-[10.5px] sm:text-[11px] rounded-lg ${
                  row.highlight === "green"
                    ? "bg-[#F4F9F4] font-bold text-[#122911]"
                    : row.highlight === "amber"
                    ? "bg-[#FFFDF7] font-bold"
                    : "text-[#4E544C]"
                }`}
              >
                <span className="leading-relaxed">
                  {row.label}
                </span>

                <span
                  className={`text-right shrink-0 max-w-[48%] leading-relaxed ${
                    row.highlight === "green"
                      ? "text-[#1E6B2B] font-extrabold"
                      : row.highlight === "amber"
                      ? "text-[#B57518] font-extrabold"
                      : "font-bold text-[#1A1D19]"
                  }`}
                >
                  {row.value}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </section>
  );
};

export default ProductNutritionSection;
