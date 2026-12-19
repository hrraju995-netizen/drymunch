"use client";

import React, { useState } from "react";
import Image from "next/image";
import { toast } from "react-toastify";
import pineappleImg from "../asset/image/product-2.png";
import { useSiteConfig } from "@/context/SiteConfigContext";

const CartBoosterAndVoucher = ({
  onAddBooster,
  voucherCode,
  netSubtotal = 0,
  freeDeliveryThreshold = 1500,
  onApplyVoucher,
  onRemoveVoucher,
}) => {
  const { config } = useSiteConfig();
  const cartCfg = config?.pages?.cart || {};
  const boosterEnabled = cartCfg.booster_enabled !== false;
  const boosterSlug = cartCfg.booster_product_slug || "srimangal-pineapple";
  const boosterTitle = cartCfg.booster_product_title || "Srimangal Honey Queen Dried Pineapple";
  const boosterWeight = cartCfg.booster_product_weight || "250g";
  const boosterPrice = Number(cartCfg.booster_product_price ?? 450);
  const boosterPill = cartCfg.booster_pill || "FREE DELIVERY BOOSTER";
  const boosterUnlockedPill = cartCfg.booster_unlocked_pill || "FREE DELIVERY UNLOCKED ✓";
  const voucherTitle = cartCfg.voucher_title || "Artisanal Privilege Voucher";
  const voucherSubtitle = cartCfg.voucher_subtitle || "Apply welcome discount or partner code";
  const voucherPlaceholder = cartCfg.voucher_placeholder || "E.G. DRYMUNCH10";
  const voucherApplyLabel = cartCfg.voucher_apply_label || "Apply";
  const voucherHelperNote = cartCfg.voucher_helper_note || "Eligible for automatic festive harvest perks upon checkout";

  const [prevVoucher, setPrevVoucher] = useState(voucherCode || "");
  const [inputCode, setInputCode] = useState(voucherCode || "");

  if (prevVoucher !== (voucherCode || "")) {
    setPrevVoucher(voucherCode || "");
    setInputCode(voucherCode || "");
  }

  const remainingForFree = Math.max(0, freeDeliveryThreshold - netSubtotal);
  const freeUnlocked = remainingForFree === 0;

  const handleBoosterClick = async () => {
    const res = await onAddBooster?.({
      id: boosterSlug,
      slug: boosterSlug,
      title: boosterTitle,
      weight: boosterWeight,
      sizeLabel: `${boosterWeight} Pouch`,
      quantity: 1,
      unitPrice: boosterPrice,
      perGramText: `৳${(boosterPrice / Math.max(1, parseFloat(boosterWeight) || 250)).toFixed(2)}/g`,
      image: pineappleImg,
      highlightPill: "TROPICAL ENZYME CRISP",
    });
    if (res?.ok !== false) {
      toast.success(`${boosterTitle} (${boosterWeight}) added!`);
    }
  };

  const handleApply = (e) => {
    e.preventDefault();
    const trimmed = inputCode.trim().toUpperCase();
    if (!trimmed) {
      toast.error("Please enter a voucher code.");
      return;
    }
    onApplyVoucher?.(trimmed);
  };

  return (
    <div className="flex flex-col gap-3.5 sm:gap-4 font-jakarta">
      {/* Free Delivery Booster Card: Mobile first, Desktop second */}
      {boosterEnabled && (
        <div className="order-1 lg:order-2 bg-white rounded-2xl sm:rounded-[20px] border border-[#ECE8DF] p-3.5 sm:p-4 shadow-2xs">
          {/* Mobile Layout */}
          <div className="flex flex-col gap-2.5 lg:hidden">
            <div className="flex items-start justify-between gap-2">
              <div className="flex items-start gap-2.5 min-w-0">
                <div className="w-9 h-9 rounded-full bg-[#FDF1DC] border border-[#F3DFB8] flex items-center justify-center text-sm shrink-0">
                  🚚
                </div>
                <div className="min-w-0">
                  <h3 className="text-xs font-bold text-[#122911] leading-snug">
                    {freeUnlocked
                      ? "Free Delivery Unlocked!"
                      : "Almost Unlocked: Free Delivery!"}
                  </h3>
                  <p className="text-[10px] text-[#6A6F68] leading-snug mt-0.5">
                    {freeUnlocked
                      ? `Your order qualifies for free delivery (orders ≥ ৳${freeDeliveryThreshold.toLocaleString()}).`
                      : `Orders ≥ ৳${freeDeliveryThreshold.toLocaleString()} qualify for free courier delivery.`}
                  </p>
                </div>
              </div>
              <span className="text-[10px] font-bold text-[#8B5E2B] shrink-0">
                {freeUnlocked ? "✓ Free" : `৳${remainingForFree.toLocaleString()} to go`}
              </span>
            </div>

            <div className="rounded-xl bg-[#FAF8F3] border border-[#EFECE4] p-2.5 flex items-center justify-between gap-2">
              <div className="flex items-center gap-2.5 min-w-0">
                <div className="w-10 h-10 rounded-lg bg-[#FDF5E2] border border-[#F2E3BE] overflow-hidden shrink-0">
                  <Image
                    src={pineappleImg}
                    alt={boosterTitle}
                    width={40}
                    height={40}
                    className="w-full h-full object-cover"
                  />
                </div>
                <div className="min-w-0">
                  <p className="text-[8.5px] font-bold uppercase tracking-[0.1em] text-[#8B5E2B] truncate">
                    SEASONAL HARVEST
                  </p>
                  <p className="text-xs font-bold text-[#122911] truncate">
                    {boosterTitle}
                  </p>
                  <p className="text-[10px] text-[#6A6F68]">
                    {boosterWeight} Pouch •{" "}
                    <strong className="text-[#122911]">৳{boosterPrice}</strong>
                  </p>
                </div>
              </div>

              <button
                type="button"
                onClick={handleBoosterClick}
                className="h-8 px-3 rounded-lg bg-[#0D3314] hover:bg-[#14471D] text-white text-[10.5px] font-bold inline-flex items-center gap-1 shrink-0 transition-colors cursor-pointer"
              >
                <span>+</span>
                <span>Add</span>
              </button>
            </div>
          </div>

          {/* Desktop Layout */}
          <div className="hidden lg:flex items-center justify-between gap-4">
            <div className="flex items-center gap-3 min-w-0">
              <div className="w-12 h-11 rounded-xl bg-[#FAF8F3] border border-[#ECE8DF] overflow-hidden shrink-0">
                <Image
                  src={pineappleImg}
                  alt={boosterTitle}
                  width={48}
                  height={44}
                  className="w-full h-full object-cover"
                />
              </div>
              <div className="min-w-0">
                <p className="text-[9px] font-bold uppercase tracking-[0.1em] text-[#8B5E2B]">
                  {freeUnlocked ? boosterUnlockedPill : boosterPill}
                </p>
                <p className="text-[13.5px] font-bold text-[#122911] truncate">
                  {boosterTitle} ({boosterWeight})
                </p>
                <p className="text-[11px] text-[#6A6F68]">
                  {freeUnlocked ? (
                    <>Add an extra pouch for <strong className="font-bold text-[#2E7D32]">৳{boosterPrice}</strong> — delivery is already free!</>
                  ) : (
                    <>Only <strong className="font-bold text-[#2E7D32]">৳{remainingForFree.toLocaleString()}</strong> away from free delivery (orders ≥ ৳{freeDeliveryThreshold.toLocaleString()}).</>
                  )}
                </p>
              </div>
            </div>

            <button
              type="button"
              onClick={handleBoosterClick}
              className="h-9 px-4 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-[11px] font-bold inline-flex items-center gap-1.5 shrink-0 transition-colors cursor-pointer"
            >
              <span>+</span>
              <span>Add (+৳{boosterPrice})</span>
            </button>
          </div>
        </div>
      )}

      {/* Artisanal Privilege Voucher Card: Mobile second, Desktop first */}
      <form
        onSubmit={handleApply}
        className="order-2 lg:order-1 bg-white rounded-2xl sm:rounded-[20px] border border-[#ECE8DF] p-3.5 sm:p-4 shadow-2xs"
      >
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="flex items-center gap-2.5 min-w-0">
            <div className="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] flex items-center justify-center text-[#8B5E2B] text-xs sm:text-sm shrink-0">
              🏷
            </div>
            <div className="min-w-0">
              <h3 className="text-xs font-bold text-[#122911] truncate">
                {voucherTitle}
              </h3>
              <p className="text-[10px] text-[#6A6F68] truncate">
                {voucherCode
                  ? `Active code: ${voucherCode}`
                  : voucherSubtitle}
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2 w-full sm:w-auto">
            <input
              type="text"
              aria-label="Voucher code"
              value={inputCode}
              onChange={(e) => setInputCode(e.target.value)}
              placeholder={voucherPlaceholder}
              className="flex-1 sm:w-44 h-9 px-3 rounded-xl bg-[#FAF9F5] border border-[#E2DDD2] focus:border-[#122911] focus:bg-white text-[11px] font-semibold uppercase text-[#122911] placeholder-[#9BA098] focus:outline-none min-w-0"
            />
            <button
              type="submit"
              className="h-9 px-3.5 sm:px-4 rounded-xl bg-[#8B5E2B] lg:bg-[#F3F2EE] hover:bg-[#122911] text-white lg:text-[#5C635A] hover:text-white border border-transparent lg:border-[#E2DDD2] text-[11px] font-bold shrink-0 transition-colors cursor-pointer"
            >
              {voucherApplyLabel}
            </button>
            {voucherCode && (
              <button
                type="button"
                onClick={onRemoveVoucher}
                className="h-9 px-3 rounded-xl border border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C] text-[11px] font-bold shrink-0 hover:bg-[#FEE2E2] transition-colors cursor-pointer"
              >
                Remove
              </button>
            )}
          </div>
        </div>

        {/* Mobile helper note below input */}
        <p className="lg:hidden text-[9.5px] text-[#6A6F68] mt-2 flex items-center gap-1.5">
          <span className="text-[#2E7D32]">✓</span>
          <span>{voucherHelperNote}</span>
        </p>
      </form>
    </div>
  );
};

export default CartBoosterAndVoucher;
