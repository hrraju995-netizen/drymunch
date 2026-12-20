"use client";

import React from "react";
import Link from "next/link";
import { useSiteConfig } from "@/context/SiteConfigContext";

const CartOrderSummary = ({
  subtotal = 0,
  discountAmount = 0,
  voucherCode = "",
  vatPercent = 0,
  taxAmount = 0,
  dhakaFee = 80,
  outsideFee = 120,
}) => {
  const { config } = useSiteConfig();
  const cartCfg = config?.pages?.cart || {};
  const isOtpEnabled =
    config?.sms?.otp_enabled !== false ||
    Boolean(config?.sms?.whatsapp_enabled);
  const netSubtotal = Math.max(0, subtotal - discountAmount);
  const estimatedTotal = netSubtotal + Number(taxAmount || 0);

  return (
    <div className="space-y-3.5 sm:space-y-4 font-jakarta lg:sticky lg:top-36">
      {/* Main Order Summary Card */}
      <div className="bg-white rounded-2xl sm:rounded-[20px] border border-[#ECE8DF] p-4 sm:p-6 shadow-2xs space-y-3.5 sm:space-y-4">
        <div className="flex items-center justify-between gap-2 pb-2.5 sm:pb-3 border-b border-[#F2EFE7]">
          <h2 className="font-playfair text-lg sm:text-[20px] font-bold text-[#122911]">
            <span className="lg:hidden">{cartCfg.summary_title || "Harvest Bill Breakdown"}</span>
            <span className="hidden lg:inline">{cartCfg.summary_title || "Order Summary"}</span>
          </h2>
          <span className="lg:hidden text-[9px] font-bold uppercase tracking-[0.08em] text-[#7A7E78]">
            DIRECT PRICING
          </span>
          <span className="hidden lg:inline text-[#5C635A] text-sm">🛒</span>
        </div>

        <div className="space-y-2.5 text-[11px] sm:text-xs">
          <div className="flex items-center justify-between gap-2 text-[#5C635A]">
            <span>{cartCfg.subtotal_label || "Harvest Subtotal"}</span>
            <span className="font-bold text-[#122911]">
              ৳{subtotal.toLocaleString()}
            </span>
          </div>

          {discountAmount > 0 && (
            <div className="flex items-center justify-between gap-2 text-[#2E7D32]">
              <span>Voucher ({voucherCode})</span>
              <span className="font-bold">
                −৳{discountAmount.toLocaleString()}
              </span>
            </div>
          )}

          <div className="flex items-center justify-between gap-2 text-[#5C635A]">
            <span className="inline-flex items-center gap-1.5 min-w-0">
              <span className="text-[#8B5E2B] shrink-0">🍃</span>
              <span className="truncate">{cartCfg.air_seal_label || "Vacuum Nitrogen Air-Seal"}</span>
            </span>
            <span className="px-2 py-0.5 rounded bg-[#EEF5EE] text-[#1D4722] text-[8.5px] sm:text-[9px] font-bold uppercase shrink-0">
              <span className="lg:hidden">{cartCfg.air_seal_badge || "COMPLIMENTARY / FREE"}</span>
              <span className="hidden lg:inline">{cartCfg.air_seal_badge || "COMPLIMENTARY"}</span>
            </span>
          </div>

          <div className="flex items-center justify-between gap-2 text-[#5C635A]">
            <span className="inline-flex items-center gap-1.5 min-w-0">
              <span className="shrink-0">🚚</span>
              <span className="truncate">
                <span className="lg:hidden">
                  {cartCfg.delivery_label || "Estimated Delivery"} Dhaka (৳{dhakaFee}) / Nationwide (৳{outsideFee})
                </span>
                <span className="hidden lg:inline">{cartCfg.delivery_label || "Estimated Delivery"}</span>
              </span>
            </span>
            <span className="px-2 py-0.5 rounded-md bg-[#FDF1DC] lg:bg-[#F5F3EE] text-[#8B5E2B] lg:text-[#5C635A] text-[9.5px] sm:text-[10px] font-semibold shrink-0">
              {cartCfg.delivery_calc_badge || "Calculated at Checkout"}
            </span>
          </div>

          <div className="flex items-center justify-between gap-2 text-[#5C635A]">
            <span className="truncate">
              Estimated Local VAT ({vatPercent > 0 ? `${vatPercent}%` : "0% Organic Agri"})
            </span>
            <span className="font-bold text-[#122911] shrink-0">
              ৳{Number(taxAmount || 0).toLocaleString()}
            </span>
          </div>
        </div>

        <div className="pt-3 border-t border-[#EFECE6] rounded-xl bg-[#FAF8F3] lg:bg-transparent p-3 lg:p-0">
          <div className="flex items-baseline justify-between gap-2">
            <div>
              <p className="text-[10px] lg:font-playfair lg:text-[18px] font-bold uppercase lg:normal-case tracking-[0.06em] lg:tracking-normal text-[#122911]">
                {cartCfg.estimated_total_label || "Estimated Total"}
              </p>
              <p className="text-[9px] lg:text-[9.5px] text-[#2E7D32] lg:text-[#7A7E78]">
                <span className="lg:hidden">Includes eco packaging</span>
                <span className="hidden lg:inline">
                  {cartCfg.estimated_total_note || "Taxes included • Shipping added next step"}
                </span>
              </p>
            </div>

            <div className="text-right">
              <p className="text-lg sm:text-[22px] font-extrabold text-[#122911] leading-none">
                ৳{estimatedTotal.toLocaleString()}
              </p>
              <p className="text-[8.5px] sm:text-[9px] font-bold text-[#7A7E78] mt-1">
                BDT
              </p>
            </div>
          </div>
        </div>

        {/* Desktop Proceed to Checkout CTA */}
        <Link
          href="/checkout"
          className="hidden lg:inline-flex w-full h-11 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-[13px] font-bold items-center justify-center gap-2 transition-colors shadow-xs"
        >
          <span>{cartCfg.checkout_cta_label || "Proceed to Checkout"}</span>
          <span>→</span>
        </Link>

        <div className="hidden lg:block text-center space-y-0.5 text-[9.5px] text-[#7A7E78]">
          <p>
            🚚 Dhaka (৳{dhakaFee}) &amp; Nationwide (৳{outsideFee}) courier options selected at
            checkout
          </p>
          {isOtpEnabled && (
            <p>{cartCfg.otp_note || "Instant OTP confirmation • No mandatory registration"}</p>
          )}
        </div>
      </div>

      {/* Desktop Security & Payment Badges Box */}
      <div className="hidden lg:flex bg-white rounded-2xl border border-[#ECE8DF] px-4 py-3 items-center justify-between gap-2 shadow-2xs">
        <span className="text-[10px] font-medium text-[#5C635A]">
          {cartCfg.ssl_badge_text || "🔒 256-Bit SSL Encrypted"}
        </span>
        <div className="flex items-center gap-1.5 text-[9px] font-bold">
          <span className="px-2 py-0.5 rounded bg-[#FCE7F3] text-[#DB2777]">
            bKash
          </span>
          <span className="px-2 py-0.5 rounded bg-[#FFEDD5] text-[#EA580C]">
            Nagad
          </span>
          <span className="px-2 py-0.5 rounded bg-[#E0F2FE] text-[#0369A1]">
            Card
          </span>
          <span className="px-2 py-0.5 rounded bg-[#F3F2EE] text-[#122911]">
            COD
          </span>
        </div>
      </div>
    </div>
  );
};

export default CartOrderSummary;
