"use client";

import React from "react";
import Link from "next/link";
import Image from "next/image";
import { toast } from "react-toastify";
import { useAuth } from "@/context/AuthContext";

const CartItemsList = ({ items = [], onUpdateQuantity, onRemoveItem }) => {
  const { toggleWishlist } = useAuth();

  const handleRemove = (item) => {
    onRemoveItem?.(item.lineKey);
    toast.info(`${item.title} (${item.weight}) removed from cart`);
  };

  const handleSaveForLater = async (item) => {
    try {
      const res = await toggleWishlist(item.slug || item.id);
      if (res.requiresAuth) {
        toast.info("Please sign in to save items to your wishlist.");
        return;
      }
      if (res.saved) {
        onRemoveItem?.(item.lineKey);
        toast.success(`${item.title} moved to your saved wishlist`);
      } else {
        toast.info(`${item.title} was already in your wishlist`);
      }
    } catch {
      toast.error("Could not save item right now.");
    }
  };

  return (
    <div className="bg-white rounded-2xl sm:rounded-[20px] border border-[#ECE8DF] p-3.5 sm:p-6 shadow-2xs font-jakarta">
      {/* Desktop Column Headers */}
      <div className="hidden md:grid md:grid-cols-12 gap-3 pb-3 border-b border-[#F2EFE7] text-[9.5px] font-bold uppercase tracking-[0.1em] text-[#7A7E78]">
        <div className="col-span-6">HARVEST SELECTION</div>
        <div className="col-span-2 text-center">UNIT PRICE</div>
        <div className="col-span-2 text-center">QUANTITY</div>
        <div className="col-span-2 text-right">SUBTOTAL</div>
      </div>

      {/* Items */}
      <div className="divide-y divide-[#F2EFE7]">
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
              className="py-3.5 sm:py-4 first:pt-1 md:first:pt-4 last:pb-1 grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-center"
            >
              {/* Product Info + Badge + Actions */}
              <div className="md:col-span-6 flex items-start gap-3 min-w-0">
                <Link
                  href={`/category/product/${item.id}`}
                  className="relative w-16 h-16 sm:w-20 sm:h-20 rounded-xl sm:rounded-2xl bg-[#F5F3EE] border border-[#EAE6DC] overflow-hidden shrink-0 flex items-center justify-center"
                >
                  {item.image ? (
                    <Image
                      src={item.image}
                      alt={item.title}
                      width={80}
                      height={80}
                      unoptimized={typeof item.image === "string"}
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <span className="text-xs font-extrabold text-[#122911]">
                      {item.weight}
                    </span>
                  )}

                  {item.cornerTag && (
                    <span className="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-[#122911]/85 text-white text-[7.5px] sm:text-[8px] font-bold uppercase tracking-wide">
                      {item.cornerTag}
                    </span>
                  )}
                </Link>

                <div className="min-w-0 flex-1">
                  {/* Desktop Highlight Pill */}
                  <div className="hidden md:flex items-center gap-1.5 mb-1">
                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#FDF3E3] border border-[#F5E1BE] text-[#8B5E2B] text-[8.5px] font-bold uppercase tracking-wider">
                      <span>✦</span>
                      <span>{item.highlightPill || "100% PURE FREEZE-DRIED"}</span>
                    </span>
                  </div>

                  <div className="flex items-start justify-between gap-2">
                    <Link
                      href={`/category/product/${item.id}`}
                      className="block font-playfair text-sm sm:text-[17px] font-bold text-[#122911] hover:text-[#2E7D32] leading-snug line-clamp-2"
                    >
                      {item.title}
                    </Link>

                    <button
                      type="button"
                      onClick={() => handleRemove(item)}
                      aria-label={`Remove ${item.title}`}
                      className="md:hidden text-[#8A8F87] hover:text-[#B91C1C] text-xs font-bold px-1 shrink-0 cursor-pointer"
                    >
                      ✕
                    </button>
                  </div>

                  {/* Mobile Weight + Bioactive Line */}
                  <p className="md:hidden text-[10.5px] text-[#6A6F68] mt-0.5 truncate">
                    {item.weight} •{" "}
                    <span className="text-[#2E7D32] font-semibold">
                      {item.bioactiveText || "98% Bioactive Nutrient Lock"}
                    </span>
                  </p>

                  {/* Desktop Size Line */}
                  <p className="hidden md:block text-[11px] text-[#5C635A] mt-0.5">
                    Size:{" "}
                    <strong className="font-semibold text-[#122911]">
                      {item.sizeLabel || `${item.weight} Pack`}
                    </strong>
                  </p>

                  {/* Mobile Unit Price */}
                  <p className="md:hidden text-[10.5px] text-[#5C635A] mt-1">
                    Unit:{" "}
                    <strong className="text-[#122911]">
                      ৳{unitPrice.toLocaleString()}
                    </strong>{" "}
                    <span className="text-[#8B5E2B] font-semibold">
                      ({perGram})
                    </span>
                  </p>

                  {/* Desktop Remove & Save for Later */}
                  <div className="hidden md:flex items-center gap-3 mt-2 text-[10px]">
                    <button
                      type="button"
                      onClick={() => handleRemove(item)}
                      className="font-medium text-[#6A6F68] hover:text-[#B91C1C] inline-flex items-center gap-1 cursor-pointer"
                    >
                      <span>🗑</span>
                      <span>Remove</span>
                    </button>
                    <span className="text-[#D4CFC3]">•</span>
                    <button
                      type="button"
                      onClick={() => handleSaveForLater(item)}
                      className="font-medium text-[#6A6F68] hover:text-[#122911] inline-flex items-center gap-1 cursor-pointer"
                    >
                      <span>♡</span>
                      <span>Save for Later</span>
                    </button>
                  </div>
                </div>
              </div>

              {/* Mobile Bottom Row: Stepper + Save + Subtotal (< md) */}
              <div className="flex md:hidden items-center justify-between gap-2 pt-0.5">
                <div className="flex items-center gap-2.5">
                  <div className="inline-flex items-center border border-[#E2DDD2] rounded-lg bg-[#FAF9F5] h-7 px-1">
                    <button
                      type="button"
                      onClick={() => onUpdateQuantity?.(item.lineKey, qty - 1)}
                      aria-label="Decrease quantity"
                      className="px-2 text-xs font-bold text-[#122911] cursor-pointer"
                    >
                      −
                    </button>
                    <span className="px-2 text-xs font-bold text-[#122911]">
                      {qty}
                    </span>
                    <button
                      type="button"
                      disabled={qty >= maxQty}
                      onClick={() => onUpdateQuantity?.(item.lineKey, qty + 1)}
                      aria-label="Increase quantity"
                      className="px-2 text-xs font-bold text-[#122911] disabled:opacity-40 cursor-pointer"
                    >
                      +
                    </button>
                  </div>

                  <button
                    type="button"
                    onClick={() => handleSaveForLater(item)}
                    className="text-[10px] font-semibold text-[#5C635A] hover:text-[#122911] cursor-pointer"
                  >
                    ♡ Save
                  </button>
                </div>

                <div className="text-right leading-tight">
                  <p className="text-[9px] text-[#7A7E78]">Subtotal</p>
                  <p className="text-sm font-extrabold text-[#122911]">
                    ৳{lineSubtotal.toLocaleString()}
                  </p>
                </div>
              </div>

              {/* Desktop Unit Price */}
              <div className="hidden md:block md:col-span-2 md:text-center">
                <p className="text-xs sm:text-sm font-bold text-[#122911]">
                  ৳{unitPrice.toLocaleString()}
                </p>
                <p className="text-[9.5px] text-[#858A82]">{perGram}</p>
              </div>

              {/* Desktop Quantity Stepper */}
              <div className="hidden md:flex md:col-span-2 items-center justify-center">
                <div className="inline-flex items-center border border-[#E2DDD2] rounded-xl bg-[#FAF9F5] h-8 px-1">
                  <button
                    type="button"
                    onClick={() => onUpdateQuantity?.(item.lineKey, qty - 1)}
                    aria-label="Decrease quantity"
                    className="px-2 text-xs font-bold text-[#122911] cursor-pointer"
                  >
                    −
                  </button>
                  <span className="px-2 text-xs font-bold text-[#122911]">
                    {qty}
                  </span>
                  <button
                    type="button"
                    disabled={qty >= maxQty}
                    onClick={() => onUpdateQuantity?.(item.lineKey, qty + 1)}
                    aria-label="Increase quantity"
                    className="px-2 text-xs font-bold text-[#122911] disabled:opacity-40 cursor-pointer"
                  >
                    +
                  </button>
                </div>
              </div>

              {/* Desktop Line Subtotal */}
              <div className="hidden md:block md:col-span-2 md:text-right">
                <p className="text-sm sm:text-[15px] font-bold text-[#122911]">
                  ৳{lineSubtotal.toLocaleString()}
                </p>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

export default CartItemsList;
