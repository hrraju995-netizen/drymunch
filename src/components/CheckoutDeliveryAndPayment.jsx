"use client";

import React from "react";
import { useSiteConfig } from "../context/SiteConfigContext";

const CheckoutDeliveryAndPayment = ({
  deliveryZone,
  onChangeZone,
  paymentMethod,
  onChangePayment,
  riderNote,
  onChangeRiderNote,
  totalPayable,
}) => {
  const { config } = useSiteConfig();
  const checkoutCfg = config?.pages?.checkout || {};
  const shippingCfg = config?.shipping || {};
  const paymentsCfg = config?.payments || {};
  const dhakaFee = Number(shippingCfg.dhaka_fee ?? 80);
  const outsideFee = Number(shippingCfg.outside_fee ?? 120);
  const dhakaDays = shippingCfg.estimated_dhaka_days || "24–48 Hours";
  const outsideDays = shippingCfg.estimated_outside_days || "2–4 Business Days";

  const allowCodOutside = shippingCfg.allow_cod_outside_dhaka !== false;
  const codAllowedForZone =
    paymentsCfg.cod_enabled !== false &&
    !(deliveryZone === "outside" && !allowCodOutside);

  const paymentOptions = [
    {
      id: "cod",
      enabled: codAllowedForZone,
      title: checkoutCfg.cod_title || "Cash On Delivery (COD)",
      badge: checkoutCfg.cod_badge !== undefined ? checkoutCfg.cod_badge : "Most Popular",
      badgeStyle: "bg-[#EEF5EE] text-[#1D4722]",
      desc: checkoutCfg.cod_desc || "Pay in cash or show QR code when you inspect the vacuum-sealed parcel at your door.",
      rightTag: "💵",
      infoBox: `${checkoutCfg.cod_desc || "Pay in cash or MFS QR code when you inspect the vacuum-sealed parcel at your door."} Keep exact change ready: ৳${totalPayable.toLocaleString()} BDT.`,
    },
    {
      id: "bkash",
      enabled: paymentsCfg.bkash_enabled !== false,
      title: checkoutCfg.bkash_title || "bKash Instant Checkout",
      badge: checkoutCfg.bkash_badge !== undefined ? checkoutCfg.bkash_badge : "0% MFS Charge",
      badgeStyle: "bg-[#FDF2D6] text-[#8A5A14]",
      desc: checkoutCfg.bkash_desc || "Automated bKash Merchant Gateway. Direct OTP & PIN confirmation on official popup.",
      rightTag: "bKash",
      rightTagStyle: "bg-[#FCE7F3] text-[#DB2777] font-extrabold",
    },
    {
      id: "nagad",
      enabled: paymentsCfg.nagad_enabled !== false,
      title: checkoutCfg.nagad_title || "Nagad Direct Payment",
      badge: checkoutCfg.nagad_badge !== undefined ? checkoutCfg.nagad_badge : "Fast Track",
      badgeStyle: "bg-[#FDF2D6] text-[#8A5A14]",
      desc: checkoutCfg.nagad_desc || "Direct Postal Department Digital Financial Service gateway with 0% extra surcharge.",
      rightTag: "Nagad",
      rightTagStyle: "bg-[#FFEDD5] text-[#EA580C] font-extrabold",
    },
    {
      id: "card",
      enabled: paymentsCfg.sslcommerz_enabled !== false,
      title: checkoutCfg.card_title || "Online Banking / Cards (SSLCommerz)",
      badge: checkoutCfg.card_badge || "",
      badgeStyle: "bg-[#E0F2FE] text-[#0369A1]",
      desc: checkoutCfg.card_desc || "Visa, Mastercard, American Express, Citytouch, DBBL Nexus, Islami Bank iBanking.",
      rightTag: "💳",
    },
  ].filter((opt) => opt.enabled);

  return (
    <div className="space-y-4 sm:space-y-6 font-jakarta">
      {/* 3. Delivery Zone & Logistics */}
      <div className="bg-white rounded-[20px] border border-[#ECE8DF] p-4 sm:p-6 shadow-2xs">
        <div className="flex flex-wrap items-start justify-between gap-3 mb-4 sm:mb-5">
          <div className="flex items-center lg:items-start gap-2.5 sm:gap-3">
            <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#0D3314] lg:bg-[#EEF5EE] text-white lg:text-[#1D4722] flex items-center justify-center text-xs font-extrabold shrink-0 lg:mt-0.5">
              <span className="lg:hidden">3</span>
              <span className="hidden lg:inline">🚚</span>
            </div>
            <div>
              <h2 className="font-playfair text-lg sm:text-xl font-bold text-[#122911] leading-snug">
                <span className="hidden lg:inline">3. </span>{checkoutCfg.delivery_title || "Delivery Zone & Logistics"}
              </h2>
              <p className="hidden lg:block text-[11px] text-[#6A6F68]">
                {checkoutCfg.delivery_subtitle || "Guaranteed climate-controlled transport in insulated metallic foil packs."}
              </p>
            </div>
          </div>

          <span className="hidden lg:inline-block px-2.5 py-0.5 rounded-md bg-[#FDF2D6] text-[#8A5A14] text-[9.5px] font-bold shrink-0">
            {checkoutCfg.delivery_badge || "✦ Vacuum Sealed Transit"}
          </span>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5">
          {/* Inside Dhaka */}
          <button
            type="button"
            onClick={() => onChangeZone("dhaka")}
            className={`p-3.5 sm:p-4 rounded-2xl border text-left transition-all cursor-pointer flex flex-col justify-between ${
              deliveryZone === "dhaka"
                ? "bg-[#F6FAF6] border-[#122911] ring-1 ring-[#122911]"
                : "bg-[#FAF9F5] border-[#E8E4DA] hover:border-[#CFC9BC]"
            }`}
          >
            <div>
              <div className="flex items-center justify-between gap-2 mb-1.5">
                <span className="text-xs font-bold text-[#122911] inline-flex items-center gap-1.5">
                  <span
                    className={`w-3.5 h-3.5 rounded-full inline-flex items-center justify-center text-[8px] ${
                      deliveryZone === "dhaka"
                        ? "bg-[#122911] text-white"
                        : "border border-[#9BA098]"
                    }`}
                  >
                    {deliveryZone === "dhaka" ? "✓" : ""}
                  </span>
                  {checkoutCfg.dhaka_title || "Inside Dhaka City"}
                </span>
                <span className="text-sm font-extrabold text-[#122911]">৳{dhakaFee}</span>
              </div>

              <p className="text-[10px] text-[#5C635A] leading-[1.5] mb-3">
                {checkoutCfg.dhaka_desc || `Express ${dhakaDays} Delivery via Dry Munch EcoFleet direct to your door.`}
              </p>
            </div>

            <div className="flex items-center gap-2 text-[9.5px]">
              <span className="px-2 py-0.5 rounded-md bg-[#EEF5EE] text-[#1D4722] font-bold">
                ⚡ Priority Slot
              </span>
              <span className="hidden sm:inline text-[#7A7E78]">
                Free return if sealed
              </span>
            </div>
          </button>

          {/* Outside Dhaka */}
          <button
            type="button"
            onClick={() => onChangeZone("outside")}
            className={`p-3.5 sm:p-4 rounded-2xl border text-left transition-all cursor-pointer flex flex-col justify-between ${
              deliveryZone === "outside"
                ? "bg-[#F6FAF6] border-[#122911] ring-1 ring-[#122911]"
                : "bg-[#FAF9F5] border-[#E8E4DA] hover:border-[#CFC9BC]"
            }`}
          >
            <div>
              <div className="flex items-center justify-between gap-2 mb-1.5">
                <span className="text-xs font-bold text-[#122911] inline-flex items-center gap-1.5">
                  <span
                    className={`w-3.5 h-3.5 rounded-full inline-flex items-center justify-center text-[8px] ${
                      deliveryZone === "outside"
                        ? "bg-[#122911] text-white"
                        : "border border-[#9BA098]"
                    }`}
                  >
                    {deliveryZone === "outside" ? "✓" : ""}
                  </span>
                  {checkoutCfg.outside_title || "Outside Dhaka"}
                </span>
                <span className="text-sm font-extrabold text-[#122911]">
                  ৳{outsideFee}
                </span>
              </div>

              <p className="text-[10px] text-[#5C635A] leading-[1.5] mb-3">
                {checkoutCfg.outside_desc || "All 64 Districts via Pathao / Steadfast / RedX Courier with real-time SMS tracking."}
              </p>
            </div>

            <div className="flex items-center gap-2 text-[9.5px]">
              <span className="px-2 py-0.5 rounded-md bg-white border border-[#E5E1D7] text-[#4E544C] font-semibold">
                🕒 {outsideDays}
              </span>
              <span className="hidden sm:inline text-[#7A7E78]">
                Nationwide courier reach
              </span>
            </div>
          </button>
        </div>
      </div>

      {/* 4. Payment Method Selection */}
      <div className="bg-white rounded-[20px] border border-[#ECE8DF] p-4 sm:p-6 shadow-2xs">
        <div className="flex flex-wrap items-start justify-between gap-3 mb-4 sm:mb-5">
          <div className="flex items-center lg:items-start gap-2.5 sm:gap-3">
            <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#0D3314] lg:bg-[#EEF5EE] text-white lg:text-[#1D4722] flex items-center justify-center text-xs font-extrabold shrink-0 lg:mt-0.5">
              <span className="lg:hidden">4</span>
              <span className="hidden lg:inline">💳</span>
            </div>
            <div>
              <h2 className="font-playfair text-lg sm:text-xl font-bold text-[#122911] leading-snug">
                <span className="hidden lg:inline">4. </span>{checkoutCfg.payment_title || "Payment Method Selection"}
              </h2>
              <p className="hidden lg:block text-[11px] text-[#6A6F68]">
                {checkoutCfg.payment_subtitle || "Official instant MFS gateways & doorstep Cash on Delivery."}
              </p>
            </div>
          </div>

          <span className="hidden lg:inline-block text-[9.5px] font-bold text-[#8B5E2B] shrink-0">
            Zero Hidden Fees
          </span>
        </div>

        <div className="space-y-3" role="radiogroup" aria-label="Payment method">
          {paymentOptions
            .filter((opt) => opt.enabled)
            .map((opt) => {
            const isSelected = paymentMethod === opt.id;
            return (
              <div
                key={opt.id}
                role="radio"
                aria-checked={isSelected}
                tabIndex={0}
                onClick={() => onChangePayment(opt.id)}
                onKeyDown={(e) => {
                  if (e.key === "Enter" || e.key === " ") {
                    e.preventDefault();
                    onChangePayment(opt.id);
                  }
                }}
                className={`rounded-2xl border p-3.5 sm:p-4 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#122911]/40 ${
                  isSelected
                    ? "bg-[#FAFBF9] border-[#122911] ring-1 ring-[#122911]"
                    : "bg-white border-[#ECE8DF] hover:border-[#CFC9BC]"
                }`}
              >
                <div className="flex items-start justify-between gap-3">
                  <div className="flex items-start gap-2.5">
                    <span
                      className={`mt-0.5 w-4 h-4 rounded-full border flex items-center justify-center shrink-0 ${
                        isSelected ? "border-[#122911]" : "border-[#B6B2A8]"
                      }`}
                    >
                      {isSelected && (
                        <span className="w-2 h-2 rounded-full bg-[#122911]" />
                      )}
                    </span>

                    <div>
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="text-xs font-bold text-[#122911]">
                          {opt.title}
                        </span>
                        {opt.badge && (
                          <span
                            className={`px-2 py-0.5 rounded-md text-[9px] font-bold ${opt.badgeStyle}`}
                          >
                            {opt.badge}
                          </span>
                        )}
                      </div>
                      <p className="text-[10px] text-[#6A6F68] mt-1">
                        {opt.desc}
                      </p>
                    </div>
                  </div>

                  <span
                    className={`px-2.5 py-1 rounded-md text-[10px] shrink-0 ${
                      opt.rightTagStyle || "bg-[#F5F3EE] text-[#122911]"
                    }`}
                  >
                    {opt.rightTag}
                  </span>
                </div>

                {isSelected && opt.infoBox && (
                  <div className="hidden lg:flex mt-3 rounded-xl bg-[#FDF8EC] border border-[#F2E5C4] px-3.5 py-2.5 items-start gap-2 text-[10px] text-[#6B4E1B]">
                    <span>ℹ</span>
                    <span>{opt.infoBox}</span>
                  </div>
                )}
              </div>
            );
          })}
        </div>
      </div>

      {/* Special Instructions for Rider */}
      <div className="bg-white rounded-[20px] border border-[#ECE8DF] p-4 sm:p-6 shadow-2xs">
        <div className="flex items-center justify-between gap-2 mb-2.5">
          <h3 className="font-playfair text-base sm:text-lg font-bold text-[#122911] inline-flex items-center gap-2">
            <span className="lg:hidden text-xs">📝</span>
            <span>{checkoutCfg.rider_note_title || "Special Instructions for Rider (রাইডার)"}</span>
          </h3>
          <span className="text-[10px] text-[#8A8F87]">Optional</span>
        </div>

        <textarea
          rows={2}
          value={riderNote}
          onChange={(e) => onChangeRiderNote(e.target.value)}
          placeholder={checkoutCfg.rider_note_placeholder || "e.g. Please ring doorbell twice, leave with reception if unavailable, or call 5 mins ahead."}
          className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors resize-none"
        />
      </div>
    </div>
  );
};

export default CheckoutDeliveryAndPayment;