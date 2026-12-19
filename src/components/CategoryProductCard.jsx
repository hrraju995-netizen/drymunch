"use client";

import React, { useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { Heart, Plus, Star } from "lucide-react";
import { toast } from "react-toastify";
import addToCardIcon from "./../asset/icon/addToCardIcon.png";
import fallbackProductImg from "./../asset/image/product-1.png";
import { useCart } from "@/context/CartContext";
import { useAuth } from "@/context/AuthContext";

const CategoryProductCard = ({
  product,
  globalWeight = "250g",
  onAddToCart,
  compact = false,
  labels = {},
}) => {
  const { addItem } = useCart();
  const { wishlistSlugs, toggleWishlist } = useAuth();
  const variantKeys = Object.keys(product.variants || {});
  const [localWeight, setLocalWeight] = useState(null);
  const [prevGlobalWeight, setPrevGlobalWeight] = useState(globalWeight);

  if (prevGlobalWeight !== globalWeight) {
    setPrevGlobalWeight(globalWeight);
    setLocalWeight(null);
  }

  const preferredWeight = localWeight || globalWeight;
  const selectedWeight = variantKeys.includes(preferredWeight)
    ? preferredWeight
    : variantKeys[0] || "250g";

  const [qty, setQty] = useState(1);
  const liked = wishlistSlugs.includes(product.id);

  const activeVariant = product.variants?.[selectedWeight] ||
    product.variants?.[variantKeys[0]] || {
      title: selectedWeight,
      subtitle: "",
      price: 0,
      perGram: "0.00",
      stockQty: 0,
    };

  const isOutOfStock =
    Boolean(product.outOfStock) ||
    product.stockStatus === "Out of Stock" ||
    (typeof activeVariant.stockQty === "number" && activeVariant.stockQty <= 0);

  const maxQty =
    typeof activeVariant.stockQty === "number" && activeVariant.stockQty > 0
      ? Math.min(50, activeVariant.stockQty)
      : 50;

  const imgSrc = product.image || fallbackProductImg;
  const productHref = `/category/product/${product.id}`;

  const handleAdd = async () => {
    if (isOutOfStock) {
      toast.error(`${product.title} is currently out of stock.`);
      return;
    }

    const itemPayload = {
      id: product.id,
      slug: product.slug || product.id,
      title: product.title,
      weight: selectedWeight,
      quantity: qty,
      unitPrice: activeVariant.price,
      totalPrice: activeVariant.price * qty,
      image: imgSrc,
      locationPill: product.locationPill,
    };

    const res = await addItem(itemPayload, { openDrawer: false });
    if (res?.ok !== false) {
      toast.success(
        `${product.title} (${selectedWeight} × ${qty}) added to cart`
      );
      if (onAddToCart) {
        onAddToCart(itemPayload);
      }
    }
  };

  const handleWishlist = async () => {
    try {
      const res = await toggleWishlist(product.id);
      if (res.requiresAuth) {
        toast.info("Please sign in to save favorites to your account.");
      } else {
        toast.success(
          res.saved ? `${product.title} saved` : `Removed from saved`
        );
      }
    } catch {
      toast.error("Could not update wishlist right now.");
    }
  };

  return (
    <article
      className={`group flex flex-col justify-between bg-white rounded-2xl sm:rounded-[18px] border border-[#E8E4DA] shadow-2xs hover:shadow-md hover:border-[#D6CFC0] transition-all duration-300 font-jakarta min-w-0 ${
        compact ? "p-2.5 sm:p-3" : "p-2.5 sm:p-3.5"
      }`}
    >
      <div>
        {/* Desktop Top Tag + Optional Badge (sm+) */}
        <div className="hidden sm:flex items-center justify-between gap-2 mb-2.5">
          <span className="inline-flex items-center px-2 py-0.5 rounded-[5px] bg-[#EEF5EE] border border-[#D7E6D7] text-[8.5px] font-bold uppercase tracking-[0.06em] text-[#1D4722]">
            {product.topPill}
          </span>

          {product.topBadge && (
            <span
              className={`inline-flex items-center px-2 py-0.5 rounded-[5px] text-[8.5px] font-bold ${
                product.topBadge === "Limited Batch"
                  ? "bg-[#FDF2D6] text-[#8A5A14]"
                  : "bg-[#F5F3EE] text-[#5C635A]"
              }`}
            >
              {product.topBadge}
            </span>
          )}
        </div>

        {/* Product Image Container (sibling wishlist button avoids invalid button-inside-Link) */}
        <div
          className={`relative w-full rounded-xl sm:rounded-[12px] overflow-hidden bg-[#F5F3EE] mb-2 sm:mb-3 ${
            compact ? "h-[126px] sm:h-[152px]" : "h-[126px] sm:h-[180px]"
          }`}
        >
          <Link href={productHref} className="block relative w-full h-full">
            <Image
              src={imgSrc}
              alt={product.title}
              fill
              unoptimized={typeof imgSrc === "string"}
              sizes="(max-width: 640px) 50vw, 33vw"
              className="object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
            />

            {/* Mobile Top-Left Pill (< sm) */}
            {product.topPill && (
              <span className="sm:hidden absolute top-2 left-2 z-10 inline-flex items-center px-2 py-0.5 rounded-full bg-[#FDF1DC] text-[#8B5E2B] text-[9px] font-bold shadow-2xs">
                {product.topPill}
              </span>
            )}

            {/* Desktop Location Pin Pill (sm+) */}
            {product.locationPill && (
              <div className="hidden sm:inline-flex absolute bottom-2.5 left-2.5 z-10 items-center gap-1 px-2 py-0.5 rounded-[6px] bg-white/95 backdrop-blur-2xs text-[#1A1D19] text-[9px] font-semibold shadow-2xs border border-black/5">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2.2"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  className="w-3 h-3 text-[#2E7D32] shrink-0"
                  aria-hidden="true"
                >
                  <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                  <circle cx="12" cy="10" r="3" />
                </svg>
                <span>{product.locationPill}</span>
              </div>
            )}
          </Link>

          {/* Wishlist Button (all viewports, outside <Link>) */}
          <button
            type="button"
            onClick={handleWishlist}
            aria-label={`Save ${product.title}`}
            className="absolute top-2 right-2 z-10 w-7 h-7 rounded-full bg-white/95 text-[#122911] flex items-center justify-center shadow-2xs hover:scale-105 transition-transform cursor-pointer"
          >
            <Heart
              className={`w-3.5 h-3.5 ${
                liked ? "fill-[#C62828] text-[#C62828]" : "text-[#5C635A]"
              }`}
            />
          </button>
        </div>

        {/* Mobile Rating + Weight Line (< sm) */}
        <div className="flex sm:hidden items-center gap-1 text-[9.5px] text-[#6A6F68] mb-0.5 truncate">
          <Star className="w-2.5 h-2.5 fill-[#F5A623] text-[#F5A623] shrink-0" />
          <span className="font-bold text-[#122911]">
            {product.rating || "4.9"}
          </span>
          <span>({product.reviewCount ?? 0})</span>
          <span>•</span>
          <span className="truncate">{selectedWeight}</span>
        </div>

        {/* Title */}
        <Link href={productHref} className="block">
          <h3
            className={`font-jakarta sm:font-playfair font-bold text-[#122911] group-hover:text-[#2E7D32] transition-colors leading-snug mb-0.5 sm:mb-1 truncate sm:line-clamp-2 ${
              compact ? "text-[13px] sm:text-[16.5px]" : "text-[13px] sm:text-[19.5px]"
            }`}
          >
            {product.title}
          </h3>
        </Link>

        {/* Mobile Short Subtitle (< sm) */}
        <p className="sm:hidden text-[9.5px] text-[#7A7E78] leading-snug truncate mb-2">
          {product.metrics?.[0] || product.fullDescription}
        </p>

        {/* Desktop Description & Nutrient Pills (sm+) */}
        <div className="hidden sm:block">
          <p
            className={`text-[10.5px] text-[#5C635A] leading-[1.52] ${
              compact ? "line-clamp-2 mb-2" : "line-clamp-3 mb-2.5"
            }`}
          >
            {product.fullDescription}
          </p>

          <div className="flex flex-wrap items-center gap-1 mb-2.5">
            {product.metrics?.slice(0, compact ? 2 : 6).map((metric, idx) => (
              <span
                key={idx}
                className="inline-flex items-center px-1.5 py-0.5 rounded-[5px] bg-[#FAF9F5] border border-[#ECE8DF] text-[9px] font-medium text-[#5A5F58]"
              >
                {metric}
              </span>
            ))}
          </div>
        </div>
      </div>

      {/* Bottom Pack Selector, Price & Add Action */}
      <div className="pt-1 sm:pt-2 sm:border-t sm:border-[#F2EFE7]">
        {/* Mobile Variant Switcher (when > 1 variant) */}
        {variantKeys.length > 1 && (
          <div className="flex sm:hidden items-center gap-1 mb-2">
            {variantKeys.map((wKey) => (
              <button
                key={wKey}
                type="button"
                onClick={() => setLocalWeight(wKey)}
                className={`px-2 py-0.5 rounded-md text-[9.5px] font-bold border cursor-pointer ${
                  selectedWeight === wKey
                    ? "bg-[#122911] border-[#122911] text-white"
                    : "bg-[#FAF9F5] border-[#ECE8DF] text-[#5C635A]"
                }`}
              >
                {wKey}
              </button>
            ))}
          </div>
        )}

        {/* Desktop Portion Selector (sm+) */}
        {variantKeys.length > 0 && (
          <div className="hidden sm:block">
            <div className="flex items-center justify-between text-[9.5px] mb-1.5">
              <span className="font-medium text-[#6A6F68]">
                {labels.select_portion_label || "Select Portion:"}
              </span>
              <span className="text-[#858A82]">৳{activeVariant.perGram}/gram</span>
            </div>

            <div className={`grid grid-cols-2 gap-1.5 ${compact ? "mb-2.5" : "mb-3"}`}>
              {variantKeys.map((wKey) => {
                const variant = product.variants[wKey];
                if (!variant) return null;
                const isActive = selectedWeight === wKey;
                return (
                  <button
                    key={wKey}
                    type="button"
                    onClick={() => setLocalWeight(wKey)}
                    className={`flex flex-col items-start rounded-[10px] border text-left transition-all cursor-pointer min-w-0 ${
                      compact ? "px-2 py-1.5" : "px-2.5 py-1.5"
                    } ${
                      isActive
                        ? "bg-[#F3F8F3] border-[#122911]"
                        : "bg-[#FAF9F5] border-[#ECE8DF] hover:border-[#D5CFC2]"
                    }`}
                  >
                    <span className="text-[10.5px] font-bold text-[#122911] leading-tight truncate w-full">
                      {variant.title || wKey}
                    </span>
                    <span
                      className={`text-[9px] mt-0.5 font-medium leading-tight truncate w-full ${
                        wKey === "500g" ? "text-[#2E7D32]" : "text-[#7A7E78]"
                      }`}
                    >
                      {variant.subtitle || `৳${variant.price}`}
                    </span>
                  </button>
                );
              })}
            </div>
          </div>
        )}

        {/* Mobile Price + Per-Gram + Green Plus Button (< sm) */}
        <div className="flex sm:hidden items-end justify-between gap-1.5">
          <div className="flex flex-col leading-none min-w-0">
            <span className="text-[14px] font-extrabold text-[#122911] tracking-tight">
              ৳{activeVariant.price * qty}
            </span>
            <span className="text-[9px] text-[#7A7E78] mt-0.5 truncate">
              ৳{activeVariant.perGram}/g
            </span>
          </div>

          <button
            type="button"
            disabled={isOutOfStock}
            onClick={handleAdd}
            aria-label={
              isOutOfStock
                ? `${product.title} out of stock`
                : `Add ${product.title}`
            }
            className="w-7 h-7 rounded-lg bg-[#122911] hover:bg-[#1B3B19] disabled:bg-[#9CA39B] text-white flex items-center justify-center shrink-0 transition-colors cursor-pointer"
          >
            <Plus className="w-3.5 h-3.5 stroke-[2.5]" />
          </button>
        </div>

        {/* Desktop Price + Quantity Stepper + Add CTA (sm+) */}
        <div
          className={`hidden sm:flex items-center justify-between gap-2 ${
            compact ? "flex-wrap gap-y-2" : ""
          }`}
        >
          <div className="flex flex-col leading-none">
            <span className="text-[8.5px] font-medium text-[#858A82] mb-1">
              {labels.total_price_label || "Total Price:"}
            </span>
            <span
              className={`font-extrabold text-[#122911] tracking-tight ${
                compact ? "text-[17px]" : "text-[19px]"
              }`}
            >
              ৳{activeVariant.price * qty}
            </span>
          </div>

          <div className="flex items-center gap-1.5">
            <div className="inline-flex items-center border border-[#E2DDD2] rounded-[8px] bg-[#FAF9F5] h-[30px]">
              <button
                type="button"
                onClick={() => setQty((prev) => Math.max(1, prev - 1))}
                className="px-2 text-xs font-bold text-[#3B4039] hover:text-[#122911] cursor-pointer"
                aria-label="Decrease quantity"
              >
                −
              </button>
              <span className="px-1 text-[10.5px] font-bold text-[#122911]">
                {qty}
              </span>
              <button
                type="button"
                disabled={qty >= maxQty}
                onClick={() => setQty((prev) => Math.min(maxQty, prev + 1))}
                className="px-2 text-xs font-bold text-[#3B4039] hover:text-[#122911] disabled:opacity-40 cursor-pointer"
                aria-label="Increase quantity"
              >
                +
              </button>
            </div>

            <button
              type="button"
              disabled={isOutOfStock}
              onClick={handleAdd}
              className="h-[30px] px-2.5 inline-flex items-center justify-center gap-1.5 rounded-[8px] bg-[#122911] hover:bg-[#1B3B19] disabled:bg-[#9CA39B] disabled:cursor-not-allowed text-white text-[10.5px] font-bold transition-colors cursor-pointer"
            >
              <Image
                src={addToCardIcon}
                alt="Add"
                width={12}
                height={12}
                className="w-3 h-3 object-contain brightness-0 invert shrink-0"
              />
              <span>
                {isOutOfStock
                  ? labels.out_of_stock_label || "Out of Stock"
                  : labels.add_button_label || "Add"}
              </span>
            </button>
          </div>
        </div>
      </div>
    </article>
  );
};

export default CategoryProductCard;
