"use client";

import React, { useState } from "react";
import Link from "next/link";
import { ChevronUp, ChevronDown, Headphones } from "lucide-react";
import { toast } from "react-toastify";
import Image from "next/image";
import keyLogo from "../asset/icon/key.png";
import { useSiteConfig } from "@/context/SiteConfigContext";

const parseWeightGrams = (weightLabel) => {
  const str = String(weightLabel || "").trim();
  const match = str.match(/(\d+(?:\.\d+)?)\s*(kg|g)/i);
  if (!match) return 250;
  const val = parseFloat(match[1]);
  if (!Number.isFinite(val) || val <= 0) return 250;
  return match[2].toLowerCase() === "kg" ? val * 1000 : val;
};

const CheckoutOrderSummary = ({
  items = [],
  onRemoveItem,
  deliveryZone = "dhaka",
  deliveryFee,
  discountAmount = 0,
  voucherCode = null,
  taxAmount = 0,
  vatPercent = 0,
  totalPayable: propTotalPayable,
  onApplyVoucher,
  onRemoveVoucher,
  onPlaceOrder,
  isSubmitting = false,
  isOtpVerified = false,
  isOtpRequired,
}) => {
  const [isMobileExpanded, setIsMobileExpanded] = useState(true);
  const [promoInput, setPromoInput] = useState("");
  const [isApplyingPromo, setIsApplyingPromo] = useState(false);

  const handlePromoSubmit = async (e) => {
    if (e?.preventDefault) e.preventDefault();
    const code = promoInput.trim().toUpperCase();
    if (!code || !onApplyVoucher) return;
    setIsApplyingPromo(true);
    try {
      const ok = await onApplyVoucher(code);
      if (ok) setPromoInput("");
    } finally {
      setIsApplyingPromo(false);
    }
  };
  const { config } = useSiteConfig();
  const checkoutCfg = config?.pages?.checkout || {};
  const smsCfg = config?.sms || {};
  const smsOtpEnabled = smsCfg.otp_enabled !== false;
  const whatsappOtpEnabled = Boolean(smsCfg.whatsapp_enabled);
  const resolvedOtpRequired =
    typeof isOtpRequired === "boolean"
      ? isOtpRequired
      : smsOtpEnabled || whatsappOtpEnabled;
  const requiredChannelLabel =
    smsOtpEnabled && whatsappOtpEnabled
      ? "SMS or WhatsApp"
      : smsOtpEnabled
      ? "SMS"
      : "WhatsApp";

  const hotlinePhone = config?.header?.topbar?.hotline_phone || "+880 1711-254867";
  const hotlineDigits = hotlinePhone.replace(/[^\d+]/g, "");
  const whatsappDigits = hotlineDigits.replace(/^\+/, "");
  const defaultZoneFee =
    deliveryZone === "dhaka"
      ? Number(config?.shipping?.dhaka_fee ?? 80)
      : Number(config?.shipping?.outside_fee ?? 120);

  const hasItems = Array.isArray(items) && items.length > 0;

  const itemsSubtotal = hasItems
    ? items.reduce(
        (sum, item) =>
          sum + Number(item.unitPrice || 0) * Number(item.quantity || 1),
        0
      )
    : 0;

  const resolvedDiscount = hasItems ? Math.max(0, Number(discountAmount || 0)) : 0;
  const shippingCost = !hasItems
    ? 0
    : typeof deliveryFee === "number"
    ? deliveryFee
    : defaultZoneFee;
  const resolvedTax = hasItems ? Math.max(0, Number(taxAmount || 0)) : 0;
  const resolvedVatPercent = Math.max(0, Number(vatPercent || 0));
  const totalPayable = !hasItems
    ? 0
    : typeof propTotalPayable === "number"
    ? propTotalPayable
    : Math.max(0, itemsSubtotal - resolvedDiscount) + resolvedTax + shippingCost;

  const totalUnits = hasItems
    ? items.reduce((sum, item) => sum + Number(item.quantity || 1), 0)
    : 0;

  const handleRemove = (item) => {
    if (onRemoveItem) {
      onRemoveItem(item.lineKey);
      toast.info(`${item.title} (${item.weight}) removed from order`);
    }
  };

  return (
    <div className="space-y-4 font-jakarta lg:sticky lg:top-36">
      {/* MOBILE COLLAPSIBLE HARVEST BASKET (< lg) */}
      <div className="lg:hidden bg-white rounded-2xl border border-[#ECE8DF] p-3.5 shadow-2xs">
        <button
          type="button"
          onClick={() => setIsMobileExpanded((prev) => !prev)}
          className="w-full flex items-center justify-between gap-2 text-left cursor-pointer"
        >
          <div className="flex items-center gap-2">
            <span className="text-sm text-[#9C6214]">🧺</span>
            <span className="text-xs font-extrabold text-[#122911]">
              Harvest Basket ({totalUnits} {totalUnits === 1 ? "Item" : "Items"})
            </span>
          </div>

          <div className="flex items-center gap-1.5">
            <span className="text-xs font-extrabold text-[#122911]">
              ৳{totalPayable.toLocaleString()}
            </span>
            {isMobileExpanded ? (
              <ChevronUp className="w-4 h-4 text-[#5C635A]" />
            ) : (
              <ChevronDown className="w-4 h-4 text-[#5C635A]" />
            )}
          </div>
        </button>

        {isMobileExpanded && (
          <div className="mt-3 pt-3 border-t border-[#F2EFE7] space-y-2.5">
            {!hasItems ? (
              <p className="text-[11px] text-[#6A6F68] text-center py-2">
                Your Harvest Basket is empty.
              </p>
            ) : (
              items.map((item) => {
                const lineTotal =
                  Number(item.unitPrice || 0) * Number(item.quantity || 1);

                return (
                  <div
                    key={item.lineKey}
                    className="flex items-center justify-between gap-2.5 py-1"
                  >
                    <div className="flex items-center gap-2.5 min-w-0">
                      <div className="relative w-10 h-10 rounded-lg bg-[#F5F3EE] border border-[#E6E2D8] overflow-hidden shrink-0 flex items-center justify-center">
                        {item.image ? (
                          <Image
                            src={item.image}
                            alt={item.title || "Product"}
                            fill
                            sizes="40px"
                            unoptimized={typeof item.image === "string"}
                            className="object-cover"
                          />
                        ) : (
                          <span className="text-[9px] font-bold text-[#122911]">
                            {item.weight}
                          </span>
                        )}
                      </div>

                      <div className="min-w-0">
                        <p className="text-[11px] font-bold text-[#122911] truncate">
                          {item.title}
                        </p>
                        <p className="text-[9.5px] text-[#6A6F68] truncate">
                          {item.weight} pouch •{" "}
                          {item.subtitle || "0% Added Sugar"}
                          {item.quantity > 1 ? ` × ${item.quantity}` : ""}
                        </p>
                      </div>
                    </div>

                    <span className="text-[11px] font-extrabold text-[#122911] shrink-0">
                      ৳{lineTotal.toLocaleString()}
                    </span>
                  </div>
                );
              })
            )}

            {onApplyVoucher && hasItems && (
              <div className="pt-2.5 border-t border-[#F2EFE7]">
                {voucherCode ? (
                  <div className="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#EEF5EE] border border-[#CBE0CC] text-[10.5px]">
                    <span className="font-bold text-[#1D4722] truncate">
                      🎟 {voucherCode} applied
                    </span>
                    {onRemoveVoucher && (
                      <button
                        type="button"
                        onClick={onRemoveVoucher}
                        className="font-bold text-[#B91C1C] hover:underline cursor-pointer shrink-0"
                      >
                        Remove
                      </button>
                    )}
                  </div>
                ) : (
                  <form onSubmit={handlePromoSubmit} className="flex items-center gap-2">
                    <input
                      type="text"
                      value={promoInput}
                      onChange={(e) => setPromoInput(e.target.value.toUpperCase())}
                      placeholder="Promo code"
                      aria-label="Promo code"
                      className="flex-1 h-9 px-3 rounded-xl bg-[#FAF9F5] border border-[#E2DDD2] focus:border-[#122911] focus:bg-white text-[11px] font-semibold uppercase text-[#122911] placeholder-[#9BA098] focus:outline-none min-w-0"
                    />
                    <button
                      type="submit"
                      disabled={isApplyingPromo || !promoInput.trim()}
                      className="h-9 px-3 rounded-xl bg-[#122911] hover:bg-[#1B3B19] disabled:opacity-50 text-white text-[10.5px] font-bold shrink-0 cursor-pointer"
                    >
                      {isApplyingPromo ? "..." : "Apply"}
                    </button>
                  </form>
                )}
              </div>
            )}

            <div className="pt-2.5 border-t border-[#F2EFE7] space-y-1.5 text-[10.5px]">
              <div className="flex items-center justify-between text-[#5C635A]">
                <span>Items Subtotal</span>
                <span className="font-semibold text-[#4E544C]">
                  ৳{itemsSubtotal.toLocaleString()}
                </span>
              </div>
              {resolvedDiscount > 0 && (
                <div className="flex items-center justify-between text-[#1D4722]">
                  <span>Voucher{voucherCode ? ` (${voucherCode})` : ""}</span>
                  <span className="font-semibold">
                    −৳{resolvedDiscount.toLocaleString()}
                  </span>
                </div>
              )}
              <div className="flex items-center justify-between text-[#5C635A]">
                <span>
                  Shipping Cost (
                  {deliveryZone === "dhaka"
                    ? "Inside Dhaka EcoFleet"
                    : "Outside Dhaka"}
                  )
                </span>
                <span className="font-semibold text-[#4E544C]">
                  {shippingCost === 0 ? "FREE" : `৳${shippingCost}`}
                </span>
              </div>
              {resolvedTax > 0 && (
                <div className="flex items-center justify-between text-[#5C635A]">
                  <span>VAT &amp; SD ({resolvedVatPercent}%)</span>
                  <span className="font-semibold text-[#4E544C]">
                    ৳{resolvedTax.toLocaleString()}
                  </span>
                </div>
              )}
              <div className="flex items-center justify-between pt-1.5 border-t border-[#F2EFE7] text-xs font-extrabold text-[#122911]">
                <span>Total Payable</span>
                <span>৳{totalPayable.toLocaleString()} BDT</span>
              </div>
            </div>
          </div>
        )}
      </div>

      {/* DESKTOP HARVEST BASKET CARD (lg+) */}
      <div className="hidden lg:block bg-white rounded-[20px] border border-[#ECE8DF] p-5 shadow-2xs">
        <div className="flex items-center justify-between gap-2 pb-3.5 mb-4 border-b border-[#F2EFE7]">
          <div className="flex items-center gap-2">
            <span className="text-[#8B5E2B] text-sm">🧺</span>
            <div>
              <h2 className="font-playfair text-lg font-bold text-[#122911] leading-tight">
                {checkoutCfg.basket_title || "Harvest Basket"}
              </h2>
              <p className="text-[10px] text-[#7A7E78]">
                {totalUnits} Artisanal {totalUnits === 1 ? "Item" : "Items"} in
                Order
              </p>
            </div>
          </div>

          <Link
            href="/cart"
            className="text-[10.5px] font-bold text-[#5C635A] hover:text-[#122911] underline underline-offset-2"
          >
            {checkoutCfg.edit_cart_label || "Edit Cart"}
          </Link>
        </div>

        {!hasItems ? (
          <div className="rounded-2xl bg-[#FAF9F5] border border-[#ECE8DF] p-6 text-center mb-4">
            <p className="font-playfair text-base font-bold text-[#122911] mb-1">
              Your Harvest Basket is empty
            </p>
            <p className="text-[10.5px] text-[#6A6F68] mb-4">
              You removed all items. Add fresh freeze-dried fruits to place an
              order.
            </p>
            <Link
              href="/category"
              className="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#122911] hover:bg-[#1B3B19] text-white text-xs font-bold transition-colors"
            >
              Browse Fruits
            </Link>
          </div>
        ) : (
          <div className="space-y-3 mb-4">
            {items.map((item) => {
              const lineTotal =
                Number(item.unitPrice || 0) * Number(item.quantity || 1);
              const weightGrams = parseWeightGrams(item.weight);
              const perGram =
                item.perGramText ||
                `৳${(Number(item.unitPrice || 0) / weightGrams).toFixed(2)}/gram`;

              return (
                <div
                  key={item.lineKey}
                  className="rounded-2xl bg-[#FAF9F5] border border-[#ECE8DF] p-3 flex items-center justify-between gap-3"
                >
                  <div className="flex items-center gap-3 min-w-0">
                    <div className="relative w-12 h-12 rounded-xl bg-[#EFECE4] overflow-hidden shrink-0 flex items-center justify-center border border-[#E2DDD2]">
                      {item.image ? (
                        <Image
                          src={item.image}
                          alt={item.title || "Product"}
                          fill
                          sizes="48px"
                          unoptimized={typeof item.image === "string"}
                          className="object-cover"
                        />
                      ) : (
                        <span className="text-[10px] font-extrabold text-[#122911]">
                          {item.weight}
                        </span>
                      )}
                      <span className="absolute bottom-0 inset-x-0 bg-[#122911]/85 text-white text-[8px] font-bold text-center py-0.5">
                        {item.weight}
                      </span>
                    </div>

                    <div className="min-w-0">
                      <p className="text-xs font-bold text-[#122911] truncate">
                        {item.title}
                      </p>
                      <p className="text-[9.5px] text-[#6A6F68] truncate">
                        {item.subtitle ||
                          `Vacuum Dried Orchard Harvest • ${item.weight} Pouch`}
                      </p>
                      <div className="flex items-center gap-2.5 mt-1">
                        <span className="text-[9.5px] text-[#7A7E78]">
                          Qty: {item.quantity}{" "}
                          {item.quantity > 1 ? "pouches" : "pouch"}
                        </span>
                        <button
                          type="button"
                          onClick={() => handleRemove(item)}
                          className="text-[9.5px] font-bold text-[#B91C1C] hover:text-[#7F1D1D] underline underline-offset-2 cursor-pointer"
                        >
                          Remove
                        </button>
                      </div>
                    </div>
                  </div>

                  <div className="text-right shrink-0">
                    <p className="text-xs font-extrabold text-[#122911]">
                      ৳{lineTotal.toLocaleString()}
                    </p>
                    <p className="text-[9px] text-[#858A82] mt-0.5">{perGram}</p>
                  </div>
                </div>
              );
            })}
          </div>
        )}

        {/* Dark Green Vacuum Microwave Dried Info Box */}
        {checkoutCfg.vacuum_box_enabled !== false && (
          <div className="rounded-2xl bg-[#0D3314] text-white p-4 mb-4">
            <p className="text-[9px] font-bold uppercase tracking-[0.12em] text-[#C7DEC9] mb-1">
              {checkoutCfg.vacuum_box_eyebrow || "✦ VACUUM MICROWAVE DRIED"}
            </p>
            <p className="text-[10px] text-[#E3EFE4] leading-[1.55] mb-3">
              {checkoutCfg.vacuum_box_text || "Processed under vacuum pressure at 40°C in Dhaka processing plant. Preserves 98% bioactive vitamins, vitamin C, and enzymes with 0% added cane sugar or sulfites."}
            </p>

            <div className="grid grid-cols-3 gap-2 text-center">
              <div className="rounded-xl bg-white/10 py-2 px-1.5">
                <p className="text-xs font-extrabold text-[#FBBF48]">0%</p>
                <p className="text-[8.5px] text-[#DCE8DD] mt-0.5">Added Sugar</p>
              </div>
              <div className="rounded-xl bg-white/10 py-2 px-1.5">
                <p className="text-xs font-extrabold text-white">98%</p>
                <p className="text-[8.5px] text-[#DCE8DD] mt-0.5">Nutrient Ret.</p>
              </div>
              <div className="rounded-xl bg-white/10 py-2 px-1.5">
                <p className="text-xs font-extrabold text-white">12 Mo</p>
                <p className="text-[8.5px] text-[#DCE8DD] mt-0.5">Shelf Life</p>
              </div>
            </div>
          </div>
        )}

        {/* Promo / Voucher Code Input */}
        {onApplyVoucher && hasItems && (
          <div className="mb-3.5 pb-3.5 border-b border-[#EFECE6]">
            {voucherCode ? (
              <div className="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#EEF5EE] border border-[#CBE0CC] text-[11px]">
                <span className="font-bold text-[#1D4722] truncate">
                  🎟 Voucher Applied: {voucherCode}
                </span>
                {onRemoveVoucher && (
                  <button
                    type="button"
                    onClick={onRemoveVoucher}
                    className="font-bold text-[#B91C1C] hover:underline cursor-pointer shrink-0"
                  >
                    Remove
                  </button>
                )}
              </div>
            ) : (
              <form onSubmit={handlePromoSubmit} className="flex items-center gap-2">
                <input
                  type="text"
                  value={promoInput}
                  onChange={(e) => setPromoInput(e.target.value.toUpperCase())}
                  placeholder="Promo / Voucher code"
                  aria-label="Promo code"
                  className="flex-1 h-9 px-3 rounded-xl bg-[#FAF9F5] border border-[#E2DDD2] focus:border-[#122911] focus:bg-white text-[11px] font-semibold uppercase text-[#122911] placeholder-[#9BA098] focus:outline-none min-w-0"
                />
                <button
                  type="submit"
                  disabled={isApplyingPromo || !promoInput.trim()}
                  className="h-9 px-3.5 rounded-xl bg-[#122911] hover:bg-[#1B3B19] disabled:opacity-50 text-white text-[11px] font-bold shrink-0 cursor-pointer"
                >
                  {isApplyingPromo ? "Checking..." : "Apply"}
                </button>
              </form>
            )}
          </div>
        )}

        {/* Totals Breakdown */}
        <div className="space-y-2 text-[11px] pb-3.5 border-b border-[#EFECE6]">
          <div className="flex items-center justify-between text-[#5C635A]">
            <span>Items Subtotal</span>
            <span className="font-bold text-[#122911]">
              ৳{itemsSubtotal.toLocaleString()} BDT
            </span>
          </div>
          {resolvedDiscount > 0 && (
            <div className="flex items-center justify-between text-[#1D4722]">
              <span>Voucher Discount{voucherCode ? ` (${voucherCode})` : ""}</span>
              <span className="font-bold">
                −৳{resolvedDiscount.toLocaleString()} BDT
              </span>
            </div>
          )}
          <div className="flex items-center justify-between text-[#5C635A]">
            <span>
              Shipping Cost (
              {deliveryZone === "dhaka" ? "Inside Dhaka" : "Outside Dhaka"})
            </span>
            <span className="font-bold text-[#122911]">
              {shippingCost === 0 ? "FREE" : `৳${shippingCost} BDT`}
            </span>
          </div>
          <div className="flex items-center justify-between text-[#5C635A]">
            <span>
              {resolvedVatPercent > 0
                ? `VAT & SD (${resolvedVatPercent}%)`
                : "VAT & SD"}
            </span>
            <span className={`font-bold ${resolvedTax > 0 ? "text-[#122911]" : "text-[#2E7D32]"}`}>
              {resolvedTax > 0 ? `৳${resolvedTax.toLocaleString()} BDT` : "Included"}
            </span>
          </div>
        </div>

        {/* Total Payable */}
        <div className="flex items-baseline justify-between gap-2 py-3.5">
          <div>
            <p className="text-[9.5px] font-extrabold uppercase tracking-[0.06em] text-[#122911]">
              TOTAL PAYABLE
            </p>
            <p className="text-[9px] text-[#7A7E78]">
              {resolvedTax > 0 ? "Taxes & delivery included" : "All local taxes inclusive"}
            </p>
          </div>
          <div className="text-right">
            <p className="text-xl sm:text-2xl font-extrabold text-[#122911] leading-none">
              ৳{totalPayable.toLocaleString()}
            </p>
            <p className="text-[8.5px] font-bold uppercase tracking-[0.06em] text-[#8A5A14] mt-1">
              BDT (BANGLADESHI TAKA)
            </p>
          </div>
        </div>

        {/* OTP Verification Status Notice */}
        {hasItems && resolvedOtpRequired && (
          <div
            className={`mb-2.5 rounded-xl px-3 py-2 text-[10px] font-bold flex items-center gap-2 border ${
              isOtpVerified
                ? "bg-[#EEF5EE] border-[#BFE0C1] text-[#1D4722]"
                : "bg-[#FDF2D6] border-[#F0D593] text-[#8A5A14]"
            }`}
          >
            <span className="shrink-0">{isOtpVerified ? "✓" : "🔒"}</span>
            <span>
              {isOtpVerified
                ? "Mobile number OTP verified — ready to confirm order"
                : `${requiredChannelLabel} OTP verification required before placing order`}
            </span>
          </div>
        )}

        {/* Confirm & Place Order CTA */}
        <button
          type="button"
          onClick={() =>
            onPlaceOrder?.({ itemsSubtotal, shippingCost, totalPayable })
          }
          disabled={!hasItems || isSubmitting}
          className="checkout-summary-main-cta w-full h-12 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs sm:text-[13px] font-bold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer"
        >
          <span><Image src={keyLogo} height={12} width={12} alt="logo"/></span>
          <span>
            {isSubmitting
              ? "Processing Order..."
              : `${checkoutCfg.place_order_label || "Confirm & Place Order"} (৳${totalPayable.toLocaleString()} BDT)`}
          </span>
          <span>→</span>
        </button>

        <p className="text-[9.5px] text-center text-[#7A7E78] mt-2.5">
          {checkoutCfg.guarantee_note || "🛡 Money-Back Freshness Guarantee if vacuum seal is breached."}
        </p>

        {/* Instant Help Box */}
        {checkoutCfg.help_box_enabled !== false && (
          <div className="mt-4 rounded-2xl bg-[#FAF9F5] border border-[#ECE8DF] p-3.5">
            <p className="text-[11px] font-bold text-[#122911] mb-1">
              {checkoutCfg.help_box_title || "🎧 Need Instant Help Ordering?"}
            </p>
            <p className="text-[9.5px] text-[#6A6F68] leading-[1.5] mb-3">
              {checkoutCfg.help_box_text || "Direct concierge line open 9 AM – 10 PM. Our food scientists can guide diabetic-friendly portions or bulk wedding/corporate gifting."}
            </p>
            <div className="flex flex-wrap items-center gap-2">
              <a
                href={`tel:${hotlineDigits}`}
                className="px-3 py-1.5 rounded-lg bg-white border border-[#E2DDD2] text-[10px] font-bold text-[#122911] hover:border-[#122911]"
              >
                📞 {hotlinePhone}
              </a>
              <a
                href={`https://wa.me/${whatsappDigits}`}
                target="_blank"
                rel="noreferrer"
                className="px-3 py-1.5 rounded-lg bg-[#EEF5EE] border border-[#CBE0CC] text-[10px] font-bold text-[#1D4722] hover:bg-[#E2EFE2]"
              >
                💬 WhatsApp Concierge
              </a>
            </div>
          </div>
        )}
      </div>

      {/* MOBILE URGENT ASSISTANCE CARD (< lg) */}
      <div className="lg:hidden bg-white rounded-2xl border border-[#ECE8DF] p-3.5 flex items-center gap-3 shadow-2xs">
        <div className="w-8 h-8 rounded-full bg-[#EEF5EE] text-[#1D4722] flex items-center justify-center shrink-0">
          <Headphones className="w-4 h-4" />
        </div>
        <div className="min-w-0 text-[10.5px]">
          <p className="font-bold text-[#122911]">
            Need urgent ordering assistance?
          </p>
          <p className="text-[#5C635A] mt-0.5">
            <a href={`tel:${hotlineDigits}`} className="font-semibold underline">
              {hotlinePhone}
            </a>{" "}
            <span className="text-[#8A5A14] font-semibold">
              (WhatsApp Available)
            </span>
          </p>
        </div>
      </div>

      {/* DESKTOP BOTTOM 2 TRUST BADGES (lg+) */}
      <div className="hidden lg:grid grid-cols-2 gap-3">
        <div className="bg-white rounded-2xl border border-[#ECE8DF] p-3 flex items-center gap-2.5 shadow-2xs">
          <span className="text-sm text-[#8B5E2B]">🍃</span>
          <div>
            <p className="text-[10.5px] font-bold text-[#122911]">
              {checkoutCfg.badge1_title || "Zero Chemicals"}
            </p>
            <p className="text-[9px] text-[#7A7E78]">{checkoutCfg.badge1_sub || "No artificial sulfur"}</p>
          </div>
        </div>

        <div className="bg-white rounded-2xl border border-[#ECE8DF] p-3 flex items-center gap-2.5 shadow-2xs">
          <span className="text-sm text-[#2E7D32]">🧪</span>
          <div>
            <p className="text-[10.5px] font-bold text-[#122911]">
              {checkoutCfg.badge2_title || "Lab Verified"}
            </p>
            <p className="text-[9px] text-[#7A7E78]">{checkoutCfg.badge2_sub || "BSTI ISO-17025 test"}</p>
          </div>
        </div>
      </div>
    </div>
  );
};

export default CheckoutOrderSummary;