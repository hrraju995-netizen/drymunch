"use client";

import React, { useEffect, useState } from "react";
import ProductCard from "./ProductCard";
import { signatureProducts } from "./../data/signatureFruitsData";
import { apiFetch } from "@/lib/api";
import { DEFAULT_SITE_CONFIG, useSiteConfig } from "../context/SiteConfigContext";

const SignatureDriedFruits = () => {
  const [products, setProducts] = useState(signatureProducts);
  const { config, loaded } = useSiteConfig();
  const sec = config?.sections?.home?.signature_fruits || {};
  const defSec = DEFAULT_SITE_CONFIG.sections.home.signature_fruits;
  const sc = config?.theme?.section_colors || {};
  const desktopCols = [2, 3, 4].includes(Number(sec.desktop_columns))
    ? Number(sec.desktop_columns)
    : 4;
  const mobileCols = Number(sec.mobile_columns) === 1 ? 1 : 2;
  const maxItems = Math.max(1, Number(sec.max_items) || 8);
  const quickAddLabel = sec.quick_add_label || "Quick Add";
  const displayedProducts = products.slice(0, maxItems);
  const mobileGridCls = mobileCols === 1 ? "grid-cols-1" : "grid-cols-2";
  const desktopGridCls =
    desktopCols === 4
      ? "sm:grid-cols-2 lg:grid-cols-4"
      : desktopCols === 3
      ? "sm:grid-cols-2 lg:grid-cols-3"
      : "sm:grid-cols-2 lg:grid-cols-2";

  useEffect(() => {
    let active = true;
    apiFetch("/products?featured=1")
      .then((data) => {
        if (active && Array.isArray(data?.products) && data.products.length > 0) {
          setProducts(data.products);
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, []);

  if (loaded && sec.enabled === false) return null;

  const bgOverride = sc.signature_bg && sc.signature_bg.toUpperCase() !== "#FAF9F5" ? sc.signature_bg : undefined;
  const textOverride = sc.signature_text && sc.signature_text.toUpperCase() !== "#122911" ? sc.signature_text : undefined;

  return (
    <section
      id="products"
      className="w-full bg-[#FAF9F5] font-jakarta py-11 sm:py-16 lg:py-20 border-b border-[#EFECE6]"
      style={{ backgroundColor: bgOverride, color: textOverride }}
    >
      <div className="container px-3.5 sm:px-6 lg:px-8">
        {/* Centered Section Header */}
        <div className="text-center max-w-[700px] mx-auto mb-8 sm:mb-12">
          <p className="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-2 sm:mb-2.5">
            {sec.eyebrow || "SINGLE-ORIGIN BANGLADESHI HARVESTS"}
          </p>

          <h2 className="font-playfair text-[26px] sm:text-4xl lg:text-[44px] font-bold text-[#122911] leading-tight tracking-tight mb-2.5 sm:mb-3">
            {sec.heading || "The 8 Signature Dried Fruits"}
          </h2>

          <p className="text-xs sm:text-[14px] text-[#5C635A] leading-[1.6] sm:leading-[1.65]">
            {sec.subtitle || defSec.subtitle}
          </p>
        </div>

        {/* Dynamic Product Grid */}
        <div className={`grid ${mobileGridCls} ${desktopGridCls} gap-3 sm:gap-5 items-stretch`}>
          {displayedProducts.map((product) => (
            <ProductCard
              key={product.id}
              product={product}
              quickAddLabel={quickAddLabel}
            />
          ))}
        </div>
      </div>
    </section>
  );
};

export default SignatureDriedFruits;