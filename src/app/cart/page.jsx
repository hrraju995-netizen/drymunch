"use client";

import React from "react";
import Link from "next/link";
import { toast } from "react-toastify";
import { useCart } from "@/context/CartContext";
import { useSiteConfig } from "@/context/SiteConfigContext";
import CartHeaderBanner from "@/components/CartHeaderBanner";
import CartItemsList from "@/components/CartItemsList";
import CartBoosterAndVoucher from "@/components/CartBoosterAndVoucher";
import CartHarvestJourney from "@/components/CartHarvestJourney";
import CartOrderSummary from "@/components/CartOrderSummary";
import CartWhyChooseSection from "@/components/CartWhyChooseSection";

const CartPage = () => {
  const {
    items,
    isHydrated,
    addItem,
    updateQuantity,
    removeItem,
    totalCount,
    subtotal,
    voucherCode,
    discountAmount,
    netSubtotal,
    vatPercent,
    taxAmount,
    freeDeliveryThreshold,
    applyVoucher,
    removeVoucher,
  } = useCart();
  const { config } = useSiteConfig();
  const cartCfg = config?.pages?.cart || {};
  const isOtpEnabled =
    config?.sms?.otp_enabled !== false ||
    Boolean(config?.sms?.whatsapp_enabled);
  const shippingCfg = config?.shipping || {};
  const dhakaFee = Number(shippingCfg.dhaka_fee ?? 80);
  const outsideFee = Number(shippingCfg.outside_fee ?? 120);

  const handleApplyVoucher = async (code) => {
    const normalized = code.trim().toUpperCase();
    try {
      const res = await applyVoucher(normalized);
      toast.success(res?.message || `Voucher ${normalized} applied!`);
    } catch (err) {
      toast.error(err?.message || "Invalid voucher code. Try DRYMUNCH10");
    }
  };

  const handleRemoveVoucher = async () => {
    await removeVoucher();
    toast.info("Voucher removed.");
  };

  const estimatedPreShipTotal = netSubtotal + taxAmount;

  return (
    <section className="w-full bg-[#FAF9F5] font-jakarta py-5 sm:py-10 lg:py-14 pb-10 lg:pb-16 border-b border-[#EFECE6]">
      {items.length > 0 && (
        <style jsx global>{`
          @media (max-width: 1023px) {
            footer {
              padding-bottom: 100px !important;
            }
          }
        `}</style>
      )}

      <div className="container mx-auto max-w-6xl px-3.5 sm:px-6 lg:px-8">
        <CartHeaderBanner totalCount={totalCount} />

        {!isHydrated ? (
          <div className="bg-white rounded-2xl border border-[#ECE8DF] p-10 text-center shadow-2xs max-w-2xl mx-auto my-6">
            <p className="text-xs sm:text-sm text-[#5C635A]">Loading your harvest cart...</p>
          </div>
        ) : items.length === 0 ? (
          <div className="bg-white rounded-2xl sm:rounded-[22px] border border-[#ECE8DF] p-7 sm:p-14 text-center shadow-2xs max-w-2xl mx-auto my-6">
            <h2 className="font-playfair text-xl sm:text-2xl font-bold text-[#122911] mb-2">
              {cartCfg.empty_title || "Your harvest cart is currently empty"}
            </h2>
            <p className="text-xs sm:text-sm text-[#5C635A] mb-6">
              {cartCfg.empty_subtitle || "Explore our single-origin freeze-dried fruits and add your favorite packs to begin your order."}
            </p>
            <Link
              href="/category"
              className="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-xs sm:text-sm font-bold transition-colors"
            >
              {cartCfg.empty_cta_label || "Browse Fruits"}
            </Link>
          </div>
        ) : (
          <>
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 lg:gap-7 items-start">
              {/* Left 8 Columns */}
              <div className="lg:col-span-8 flex flex-col gap-3.5 sm:gap-5 min-w-0">
                <div className="order-2 lg:order-1">
                  <CartItemsList
                    items={items}
                    onUpdateQuantity={updateQuantity}
                    onRemoveItem={removeItem}
                  />
                </div>

                <div className="order-1 lg:order-2">
                  <CartBoosterAndVoucher
                    onAddBooster={(boosterItem) =>
                      addItem(boosterItem, { openDrawer: false })
                    }
                    voucherCode={voucherCode}
                    netSubtotal={netSubtotal}
                    freeDeliveryThreshold={freeDeliveryThreshold}
                    onApplyVoucher={handleApplyVoucher}
                    onRemoveVoucher={handleRemoveVoucher}
                  />
                </div>

                {/* Desktop Harvest Journey */}
                <div className="hidden lg:block order-3">
                  <CartHarvestJourney />
                </div>
              </div>

              {/* Right 4 Columns */}
              <div className="lg:col-span-4 flex flex-col gap-4 min-w-0">
                <CartOrderSummary
                  subtotal={subtotal}
                  discountAmount={discountAmount}
                  voucherCode={voucherCode}
                  vatPercent={vatPercent}
                  taxAmount={taxAmount}
                  dhakaFee={dhakaFee}
                  outsideFee={outsideFee}
                />

                {/* Mobile Dark Green Journey + Why Families Trust Dry Munch */}
                <div className="lg:hidden space-y-4">
                  <CartHarvestJourney />
                  <CartWhyChooseSection />
                </div>
              </div>
            </div>

            {/* Desktop "Why Discerning Families Choose Dry Munch" */}
            <div className="hidden lg:block">
              <CartWhyChooseSection />
            </div>
          </>
        )}
      </div>

      {/* Mobile & Tablet Sticky Bottom Checkout Bar */}
      {isHydrated && items.length > 0 && (
        <div className="fixed bottom-[64px] md:bottom-0 inset-x-0 z-50 lg:hidden bg-white/98 backdrop-blur-xs border-t border-[#E6E2D8] px-3.5 py-2.5 shadow-[0_-6px_20px_rgba(18,41,17,0.08)] font-jakarta">
          <div className="flex items-center justify-between gap-3">
            <div className="min-w-0">
              <p className="text-[9.5px] font-medium text-[#7A7E78] leading-none">
                Payable Amount
              </p>
              <div className="flex items-baseline gap-1 mt-1">
                <span className="text-base sm:text-lg font-extrabold text-[#122911] leading-none">
                  ৳{estimatedPreShipTotal.toLocaleString()}
                </span>
                <span className="text-[9px] font-bold text-[#7A7E78]">BDT</span>
              </div>
            </div>

            <Link
              href="/checkout"
              className="h-10 px-4 sm:px-5 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors"
            >
              <span>{cartCfg.checkout_cta_label || "Proceed to Checkout"}</span>
              <span aria-hidden="true">→</span>
            </Link>
          </div>
          <p className="text-[8.5px] text-[#7A7E78] text-center mt-1.5 truncate">
            Dhaka (৳{dhakaFee}) &amp; Nationwide (৳{outsideFee}) courier options selected at
            checkout{isOtpEnabled ? " • Instant OTP confirmation" : ""}
          </p>
        </div>
      )}
    </section>
  );
};

export default CartPage;
