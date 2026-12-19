"use client";

import React from "react";
import { useSiteConfig } from "@/context/SiteConfigContext";

const CartHeaderBanner = ({ totalCount = 0 }) => {
  const { config } = useSiteConfig();
  const cartCfg = config?.pages?.cart || {};
  const title = cartCfg.title || "Your Healthy Harvest Cart";
  const topBadge = cartCfg.top_badge_text || "Vacuum Microwave Preserved • 98% Bioactive Vitamins";
  return (
    <div className="mb-4 sm:mb-6 font-jakarta">
      {/* Mobile Top Progress Bar (< sm) */}
      <div className="block sm:hidden mb-3">
        <div className="flex items-center justify-between text-[9px] font-bold uppercase tracking-[0.12em] text-[#5C635A] mb-1.5">
          <span>ORDER PROGRESS</span>
          <span>STEP 1 OF 3</span>
        </div>
        <div className="w-full h-1 rounded-full bg-[#E5E1D7] overflow-hidden">
          <div className="w-1/3 h-full rounded-full bg-[#122911]" />
        </div>
      </div>

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4">
        <div className="flex items-center justify-between sm:justify-start flex-wrap gap-2 sm:gap-3">
          <h1 className="font-playfair text-2xl sm:text-[34px] font-bold text-[#122911] leading-tight">
            {title}
          </h1>
          <span className="px-2.5 sm:px-3 py-1 rounded-full bg-[#FDF1DC] sm:bg-[#F3EFE6] border border-[#F3DFB8] sm:border-[#E6E0D3] text-[#8B5E2B] sm:text-[#5C635A] text-[10px] sm:text-[11px] font-semibold shrink-0">
            {totalCount} {totalCount === 1 ? "item" : "items"}
          </span>
        </div>

        <div className="hidden sm:inline-flex self-start sm:self-auto items-center gap-2 px-3.5 py-2 rounded-full bg-white border border-[#ECE8DF] text-[10.5px] font-medium text-[#5C635A] shadow-2xs">
          <span className="text-[#2E7D32] font-bold">✓</span>
          <span>{topBadge}</span>
        </div>
      </div>
    </div>
  );
};

export default CartHeaderBanner;