"use client";

import React, { useEffect } from "react";
import Link from "next/link";
import Image from "next/image";
import { X, Plus, Minus, Trash2, ArrowRight, ShoppingBag } from "lucide-react";
import { useCart } from "@/context/CartContext";
import { useSiteConfig } from "@/context/SiteConfigContext";
import pineappleImg from "../asset/image/product-2.png";

const TopCartDrawer = ({ open, onClose }) => {
  const {
    items,
    addItem,
    updateQuantity,
    removeItem,
    clearCart,
    totalCount,
    subtotal,
    freeDeliveryThreshold,
  } = useCart();
  const { config } = useSiteConfig();
  const shippingCfg = config?.shipping || {};
  const dhakaFee = Number(shippingCfg.dhaka_fee ?? 80);
  const outsideFee = Number(shippingCfg.outside_fee ?? 120);

  useEffect(() => {
    if (!open) return;

    const onKeyDown = (e) => {
      if (e.key === "Escape") onClose?.();
    };

    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", onKeyDown);

    return () => {
      document.body.style.overflow = prevOverflow;
      window.removeEventListener("keydown", onKeyDown);
    };
  }, [open, onClose]);

  if (!open) return null;

  const handleQuickBooster = () => {
    addItem?.(
      {
        id: "srimangal-pineapple",
        slug: "srimangal-pineapple",
        title: "Srimangal Honey Queen Dried Pineapple",
        weight: "250g",
        sizeLabel: "250g Pouch",
        quantity: 1,
        unitPrice: 450,
        perGramText: "৳1.80/g",
        image: pineappleImg,
        highlightPill: "TROPICAL ENZYME CRISP",
      },
      { openDrawer: false }
    );
  };

  return (
    <div
      className="fixed inset-0 z-[80] hidden md:block"
      role="dialog"
      aria-modal="true"
      aria-label="Top Cart Drawer"
    >
      {/* Backdrop */}
      <div
        onClick={() => onClose?.()}
        className="fixed inset-0 bg-black/50 backdrop-blur-[2px]"
      />

      {/* Tall Straight Top-to-Bottom Drawer */}
      <aside className="relative z-10 ml-auto mr-0 w-full max-w-md h-dvh bg-[#FAF9F5] border-l border-[#E5E0D5] shadow-2xl font-jakarta flex flex-col justify-between">
        {/* Top Header */}
        <div className="px-5 py-4 bg-white border-b border-[#ECE8DF] flex items-center justify-between gap-3 shrink-0">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-10 h-10 rounded-xl bg-[#122911] text-white flex items-center justify-center shrink-0">
              <ShoppingBag className="w-5 h-5" />
            </div>
            <div className="min-w-0">
              <div className="flex items-center gap-2">
                <h2 className="font-playfair text-lg font-bold text-[#122911] truncate">
                  Your Harvest Cart
                </h2>
                <span className="px-2 py-0.5 rounded-full bg-[#EEF5EE] border border-[#D4E6D5] text-[#1D4722] text-[10px] font-bold shrink-0">
                  {totalCount} {totalCount === 1 ? "item" : "items"}
                </span>
              </div>
              <p className="text-[10.5px] text-[#6A6F68] truncate">
                Vacuum Microwave Preserved • 98% Bioactive Lock
              </p>
            </div>
          </div>

          <div className="flex items-center gap-1.5 shrink-0">
            {items.length > 0 && typeof clearCart === "function" && (
              <button
                type="button"
                onClick={clearCart}
                className="px-2.5 py-1.5 rounded-lg border border-[#E2DDD2] bg-[#FAF9F5] hover:bg-[#FEF2F2] hover:border-[#FECACA] text-[10.5px] font-semibold text-[#5C635A] hover:text-[#B91C1C] transition-colors cursor-pointer"
              >
                Clear
              </button>
            )}

            <button
              type="button"
              onClick={() => onClose?.()}
              aria-label="Close cart drawer"
              className="w-8 h-8 rounded-lg bg-[#FAF9F5] hover:bg-[#F3F2EE] border border-[#E2DDD2] text-[#122911] flex items-center justify-center transition-colors cursor-pointer"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>

        {/* Scrollable Vertical Body */}
        <div className="flex-1 overflow-y-auto px-5 py-4 space-y-3.5">
          {items.length === 0 ? (
            <div className="bg-white rounded-2xl border border-[#ECE8DF] p-8 text-center space-y-3 mt-4">
              <p className="font-playfair text-lg font-bold text-[#122911]">
                Your harvest cart is empty
              </p>
              <p className="text-xs text-[#6A6F68]">
                Add freeze-dried fruits or start with our seasonal pineapple
                booster.
              </p>
              <div className="flex flex-col gap-2 pt-2">
                <button
                  type="button"
                  onClick={handleQuickBooster}
                  className="w-full py-2.5 px-4 rounded-xl bg-[#FDF3E3] border border-[#F2DFBE] text-[#8B5E2B] text-xs font-bold hover:bg-[#FBEAC9] transition-colors cursor-pointer"
                >
                  + Add Pineapple Booster (৳450)
                </button>
                <Link
                  href="/category"
                  onClick={() => onClose?.()}
                  className="w-full py-2.5 px-4 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-xs font-bold transition-colors"
                >
                  Browse Fruits
                </Link>
              </div>
            </div>
          ) : (
            <>
              {/* Vertical Cart Items List */}
              <div className="space-y-3">
                {items.map((item) => {
                  const unitPrice = Number(item.unitPrice || 0);
                  const qty = Number(item.quantity || 1);
                  const lineSubtotal = unitPrice * qty;
                  const rawDigits = parseInt(item.weight, 10) || 250;
                  const grams =
                    String(item.weight || "").toLowerCase().includes("kg") &&
                    rawDigits <= 10
                      ? rawDigits * 1000
                      : rawDigits;
                  const perGram =
                    item.perGramText || `৳${(unitPrice / grams).toFixed(2)}/g`;
                  const maxQty =
                    item.stock_qty > 0 ? Math.min(50, item.stock_qty) : 50;

                  return (
                    <div
                      key={item.lineKey}
                      className="bg-white rounded-2xl border border-[#ECE8DF] p-3.5 shadow-2xs space-y-2.5"
                    >
                      <div className="flex items-start gap-3">
                        <Link
                          href={`/category/product/${item.id}`}
                          onClick={() => onClose?.()}
                          className="w-16 h-16 rounded-xl bg-[#F5F3EE] border border-[#EAE6DC] overflow-hidden shrink-0 flex items-center justify-center"
                        >
                          {item.image ? (
                            <Image
                              src={item.image}
                              alt={item.title}
                              width={64}
                              height={64}
                              unoptimized={typeof item.image === "string"}
                              className="w-full h-full object-cover"
                            />
                          ) : (
                            <span className="text-xs font-extrabold text-[#122911]">
                              {item.weight}
                            </span>
                          )}
                        </Link>

                        <div className="min-w-0 flex-1">
                          <div className="flex items-start justify-between gap-2">
                            <Link
                              href={`/category/product/${item.id}`}
                              onClick={() => onClose?.()}
                              className="font-playfair text-sm font-bold text-[#122911] hover:text-[#2E7D32] leading-snug line-clamp-2"
                            >
                              {item.title}
                            </Link>
                            <button
                              type="button"
                              onClick={() => removeItem?.(item.lineKey)}
                              aria-label={`Remove ${item.title}`}
                              className="p-1 rounded-md text-[#7A7E78] hover:text-[#B91C1C] hover:bg-[#FEF2F2] transition-colors shrink-0 cursor-pointer"
                            >
                              <Trash2 className="w-3.5 h-3.5" />
                            </button>
                          </div>

                          <p className="text-[10.5px] text-[#6A6F68] mt-0.5">
                            {item.weight} •{" "}
                            <strong className="text-[#122911]">
                              ৳{unitPrice.toLocaleString()}
                            </strong>{" "}
                            <span className="text-[#8B5E2B] font-semibold">
                              ({perGram})
                            </span>
                          </p>
                        </div>
                      </div>

                      <div className="flex items-center justify-between pt-2 border-t border-[#F4F1EA]">
                        {/* Quantity Stepper */}
                        <div className="inline-flex items-center border border-[#E2DDD2] rounded-lg bg-[#FAF9F5] h-7 px-1">
                          <button
                            type="button"
                            onClick={() =>
                              updateQuantity?.(item.lineKey, qty - 1)
                            }
                            aria-label="Decrease quantity"
                            className="p-1 text-[#122911] hover:text-[#2E7D32] cursor-pointer"
                          >
                            <Minus className="w-3 h-3" />
                          </button>
                          <span className="px-2 text-xs font-extrabold text-[#122911]">
                            {qty}
                          </span>
                          <button
                            type="button"
                            disabled={qty >= maxQty}
                            onClick={() =>
                              updateQuantity?.(item.lineKey, qty + 1)
                            }
                            aria-label="Increase quantity"
                            className="p-1 text-[#122911] hover:text-[#2E7D32] disabled:opacity-40 cursor-pointer"
                          >
                            <Plus className="w-3 h-3" />
                          </button>
                        </div>

                        <div className="text-right">
                          <span className="text-[10px] text-[#7A7E78] mr-1.5">
                            Subtotal:
                          </span>
                          <span className="text-sm font-extrabold text-[#122911]">
                            ৳{lineSubtotal.toLocaleString()}
                          </span>
                        </div>
                      </div>
                    </div>
                  );
                })}
              </div>

              {/* Quick Booster Card */}
              <div className="bg-white rounded-2xl border border-[#ECE8DF] p-3.5 flex items-center justify-between gap-3 shadow-2xs">
                <div className="flex items-center gap-2.5 min-w-0">
                  <div className="w-10 h-10 rounded-xl bg-[#FDF5E2] border border-[#F2E3BE] overflow-hidden flex items-center justify-center shrink-0">
                    <Image
                      src={pineappleImg}
                      alt="Srimangal Honey Queen Pineapple"
                      width={40}
                      height={40}
                      className="w-full h-full object-cover"
                    />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[8.5px] font-bold uppercase tracking-[0.1em] text-[#8B5E2B]">
                      QUICK BOOSTER
                    </p>
                    <p className="text-xs font-bold text-[#122911] truncate">
                      Srimangal Honey Queen Pineapple
                    </p>
                    <p className="text-[10px] text-[#6A6F68]">
                      250g Pouch • <strong className="text-[#122911]">৳450</strong>
                    </p>
                  </div>
                </div>

                <button
                  type="button"
                  onClick={handleQuickBooster}
                  className="h-8 px-3 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-[10.5px] font-bold shrink-0 transition-colors cursor-pointer"
                >
                  + Add
                </button>
              </div>
            </>
          )}
        </div>

        {/* Bottom Summary & Checkout Actions */}
        {items.length > 0 && (
          <div className="px-5 py-4 bg-white border-t border-[#ECE8DF] space-y-3 shrink-0">
            <div className="space-y-1.5 text-xs">
              <div className="flex items-center justify-between text-[#5C635A]">
                <span>Nitrogen Air-Seal</span>
                <span className="px-2 py-0.5 rounded bg-[#EEF5EE] text-[#1D4722] text-[9px] font-extrabold uppercase">
                  FREE
                </span>
              </div>
              <div className="flex items-center justify-between text-[#5C635A]">
                <span>Delivery</span>
                <span className="font-semibold text-[#8B5E2B]">
                  {subtotal >= freeDeliveryThreshold
                    ? "FREE Delivery Unlocked!"
                    : `Dhaka ৳${dhakaFee} / Outside ৳${outsideFee}`}
                </span>
              </div>
              <div className="flex items-baseline justify-between pt-2 border-t border-[#F2EFE7]">
                <span className="text-sm font-extrabold text-[#122911]">
                  Harvest Subtotal
                </span>
                <div className="text-right">
                  <span className="text-xl font-extrabold text-[#122911]">
                    ৳{subtotal.toLocaleString()}
                  </span>
                  <span className="text-[9.5px] font-bold text-[#7A7E78] ml-1">
                    BDT
                  </span>
                </div>
              </div>
            </div>

            <div className="grid grid-cols-2 gap-2.5 pt-1">
              <Link
                href="/cart"
                onClick={() => onClose?.()}
                className="h-10 rounded-xl bg-[#FAF9F5] hover:bg-[#F3F2EE] border border-[#E2DDD2] text-[#122911] text-xs font-bold inline-flex items-center justify-center transition-colors"
              >
                View Cart Page
              </Link>
              <Link
                href="/checkout"
                onClick={() => onClose?.()}
                className="h-10 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-colors"
              >
                <span>Checkout</span>
                <ArrowRight className="w-3.5 h-3.5" />
              </Link>
            </div>
          </div>
        )}
      </aside>
    </div>
  );
};

export default TopCartDrawer;
