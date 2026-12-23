"use client";

import React, { useEffect, useState } from "react";
import Image from "next/image";
import productDetailsIcon1 from "@/asset/icon/productDetails-1.png";
import productDetailsIcon2 from "@/asset/icon/productDetials-2.png";
import productDetailsIcon3 from "@/asset/icon/productDetails-3.png";
import deliveryIcon1 from "@/asset/icon/delivery.png";
import deliveryIcon2 from "@/asset/icon/delivery-2.png";
import deliveryIcon3 from "@/asset/icon/delivery-3.png";
import { useSiteConfig } from "@/context/SiteConfigContext";

const defaultGuaranteeBadges = [
  {
    id: "sugar",
    icon: productDetailsIcon1,
    title: "0% Added Sugar",
    subtitle: "Natural Fructose",
    desktopSubtitle: "Pure fruit sweetness",
  },
  {
    id: "preservatives",
    icon: productDetailsIcon2,
    title: "Zero Preservatives",
    subtitle: "No Sulphur Dioxide",
    desktopSubtitle: "No sulfur dioxide or additives",
  },
  {
    id: "freshness",
    icon: productDetailsIcon3,
    title: "12-Mo Fresh",
    subtitle: "Nitrogen Flushed",
    desktopSubtitle: "Multi-barrier foil pouch",
  },
];

function GuaranteeCards({ guaranteeItems }) {
  return (
    <div className="grid grid-cols-3 gap-2 sm:gap-2.5 pt-1">
      {guaranteeItems.map((g) => (
        <div
          key={g.id}
          className="bg-white rounded-xl border border-[#ECE8DF] px-2 sm:px-3 py-2.5 text-center shadow-2xs min-w-0 flex flex-col items-center justify-center"
        >
          <div className="relative w-5 h-5 mb-1 flex items-center justify-center">
            <Image
              src={g.icon}
              alt={g.title}
              width={20}
              height={20}
              className="w-5 h-5 object-contain"
            />
          </div>

          <p className="text-[10px] sm:text-[10.5px] font-bold text-[#122911] leading-tight">
            {g.title}
          </p>

          <p className="text-[8px] sm:text-[9px] text-[#7A7E78] mt-0.5 leading-tight">
            <span className="lg:hidden">{g.subtitle}</span>
            <span className="hidden lg:inline">{g.desktopSubtitle}</span>
          </p>
        </div>
      ))}
    </div>
  );
}

const ProductDetailsHero = ({
  product,
  selectedPack,
  onSelectPack,
  qty,
  onChangeQty,
  onAddToCart,
  onBuyNow,
}) => {
  const { config } = useSiteConfig();
  const pdCfg = config?.pages?.product_detail || {};
  const shippingCfg = config?.shipping || {};
  const dhakaFee = Number(shippingCfg.dhaka_fee ?? 80);
  const outsideFee = Number(shippingCfg.outside_fee ?? 120);
  const dhakaDays = shippingCfg.estimated_dhaka_days || "24–48 Hours";
  const outsideDays = shippingCfg.estimated_outside_days || "3–4 Days";

  const [prevProductId, setPrevProductId] = useState(product?.id);
  const [activeThumbIdx, setActiveThumbIdx] = useState(0);
  const [isLightboxOpen, setIsLightboxOpen] = useState(false);

  if (prevProductId !== product?.id) {
    setPrevProductId(product?.id);
    setActiveThumbIdx(0);
    setIsLightboxOpen(false);
  }

  const packKeys = Object.keys(product.packs || {});
  const resolvedPackKey = product.packs?.[selectedPack]
    ? selectedPack
    : packKeys[0] || "250g";
  const activePack = product.packs?.[resolvedPackKey] || {
    price: 0,
    perGram: "0.00",
    stockQty: 0,
  };

  const isOutOfStock =
    product.stockText === "Out of Stock" ||
    (typeof activePack.stockQty === "number" && activePack.stockQty <= 0);
  const maxQty =
    typeof activePack.stockQty === "number" && activePack.stockQty > 0
      ? Math.min(50, activePack.stockQty)
      : 50;

  const rawGallery = Array.isArray(product.galleryItems)
    ? product.galleryItems.filter((item) => item && item.image)
    : [];
  const galleryItems =
    rawGallery.length > 0
      ? rawGallery
      : product.image
        ? [
            {
              id: "main",
              tabLabel: "Main View",
              caption: product.title || "",
              image: product.image,
            },
          ]
        : [];
  const safeThumbIdx =
    galleryItems.length > 0 && activeThumbIdx < galleryItems.length
      ? activeThumbIdx
      : 0;
  const currentMedia = galleryItems[safeThumbIdx] || {};

  const totalAmount = (activePack?.price || 0) * qty;
  const ratingRounded = Math.max(
    1,
    Math.min(5, Math.round(Number(product.rating) || 5))
  );

  const guaranteeSource =
    Array.isArray(pdCfg.guarantees) && pdCfg.guarantees.length > 0
      ? pdCfg.guarantees
      : Array.isArray(product.guarantees) && product.guarantees.length > 0
        ? product.guarantees
        : null;

  const guaranteeItems = guaranteeSource
    ? guaranteeSource.map((g, idx) => {
        const fallback = defaultGuaranteeBadges[idx] || defaultGuaranteeBadges[0];
        return {
          id: g.id || fallback.id,
          icon: g.icon || fallback.icon,
          title: g.title || fallback.title,
          subtitle: g.subtitle || fallback.subtitle,
          desktopSubtitle: g.desktopSubtitle || g.subtitle || fallback.desktopSubtitle,
        };
      })
    : defaultGuaranteeBadges;

  const addToCartLabel = pdCfg.add_to_cart_label || "Add to Cart";
  const buyNowLabel = pdCfg.buy_now_label || "Buy Now with bKash / COD";

  useEffect(() => {
    if (!isLightboxOpen) return;

    const handleKeyDown = (e) => {
      if (e.key === "Escape") {
        setIsLightboxOpen(false);
      } else if (e.key === "ArrowRight" && galleryItems.length > 0) {
        setActiveThumbIdx((prev) => (prev + 1) % galleryItems.length);
      } else if (e.key === "ArrowLeft" && galleryItems.length > 0) {
        setActiveThumbIdx(
          (prev) => (prev - 1 + galleryItems.length) % galleryItems.length
        );
      }
    };

    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [isLightboxOpen, galleryItems.length]);

  return (
    <div className="mb-10 sm:mb-12 lg:mb-16 font-jakarta">
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 lg:gap-9 items-start">
        {/* LEFT: PRODUCT GALLERY */}
        <div className="lg:col-span-6 space-y-2.5 sm:space-y-3.5">
          {/* Main Image */}
          <div
            role="button"
            tabIndex={0}
            onClick={() => setIsLightboxOpen(true)}
            onKeyDown={(e) => {
              if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                setIsLightboxOpen(true);
              }
            }}
            aria-label={`Open full view image of ${product.title}`}
            className="relative w-full h-[230px] sm:h-[340px] md:h-[390px] lg:h-[430px] rounded-[15px] sm:rounded-[20px] overflow-hidden bg-[#EFECE4] border border-[#E6E2D8] shadow-2xs cursor-zoom-in group"
          >
            {currentMedia.image && (
              <Image
                src={currentMedia.image}
                alt={product.title}
                fill
                unoptimized={typeof currentMedia.image === "string"}
                sizes="(max-width: 1024px) 100vw, 50vw"
                className="object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                priority
              />
            )}

            {/* Origin Pill */}
            <div className="absolute top-2.5 sm:top-3.5 left-2.5 sm:left-3.5 z-10 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-[#112614]/90 text-white text-[8px] sm:text-[9.5px] font-bold uppercase tracking-[0.07em] shadow-xs">
              <span className="text-[#F5A623]">✦</span>
              <span>{product.originPill}</span>
            </div>

            {/* Prev / Next Gallery Arrows */}
            {galleryItems.length > 1 && (
              <>
                <button
                  type="button"
                  aria-label="Previous product photo"
                  onClick={(e) => {
                    e.stopPropagation();
                    setActiveThumbIdx(
                      (prev) => (prev - 1 + galleryItems.length) % galleryItems.length
                    );
                  }}
                  className="absolute left-2.5 sm:left-3 top-1/2 -translate-y-1/2 z-10 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white/90 hover:bg-white text-[#122911] border border-black/10 shadow-sm flex items-center justify-center text-lg font-bold transition-all cursor-pointer"
                >
                  ‹
                </button>
                <button
                  type="button"
                  aria-label="Next product photo"
                  onClick={(e) => {
                    e.stopPropagation();
                    setActiveThumbIdx((prev) => (prev + 1) % galleryItems.length);
                  }}
                  className="absolute right-2.5 sm:right-3 top-1/2 -translate-y-1/2 z-10 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white/90 hover:bg-white text-[#122911] border border-black/10 shadow-sm flex items-center justify-center text-lg font-bold transition-all cursor-pointer"
                >
                  ›
                </button>
                <div className="absolute bottom-2.5 sm:bottom-3.5 left-2.5 sm:left-3.5 z-10 px-2.5 py-1 rounded-lg bg-[#112614]/85 text-white text-[9px] sm:text-[10px] font-bold tracking-wide shadow-xs">
                  {safeThumbIdx + 1} / {galleryItems.length}
                </div>
              </>
            )}

            {/* Tech Badge */}
            <div className="absolute bottom-2.5 sm:bottom-3.5 right-2.5 sm:right-3.5 z-10 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-white/95 backdrop-blur-2xs text-[#122911] text-[8px] sm:text-[10px] font-bold shadow-xs border border-black/5">
              <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                className="w-3.5 h-3.5 text-[#2E7D32]"
                aria-hidden="true"
              >
                <path d="M12 3v18" />
                <path d="m8 7 4-4 4 4" />
                <path d="M5 14h14" />
              </svg>

              <span>{product.galleryBadge}</span>
            </div>
          </div>

          {/* Thumbnail Gallery */}
          {galleryItems.length > 1 && (
            <div className="grid grid-cols-4 gap-2 sm:gap-2.5">
              {galleryItems.map((thumb, idx) => {
                const isSelected = idx === safeThumbIdx;
                const label = thumb.tabLabel || `Photo ${idx + 1}`;

                return (
                  <button
                    key={`${thumb.id || "gallery"}-${idx}`}
                    type="button"
                    onClick={() => setActiveThumbIdx(idx)}
                    className={`group flex flex-col rounded-lg sm:rounded-xl overflow-hidden bg-white border text-left transition-all cursor-pointer ${
                      isSelected
                        ? "border-[#122911] ring-1 ring-[#122911]"
                        : "border-[#E6E2D8] hover:border-[#C8C2B4]"
                    }`}
                  >
                    <div className="relative w-full h-[54px] sm:h-[68px] bg-[#F5F3EE]">
                      {thumb.image && (
                        <Image
                          src={thumb.image}
                          alt={label}
                          fill
                          unoptimized={typeof thumb.image === "string"}
                          sizes="150px"
                          className="object-cover"
                        />
                      )}
                    </div>

                    <span
                      className={`py-1 px-1 text-center text-[8.5px] sm:text-[10px] font-semibold truncate w-full ${
                        isSelected
                          ? "bg-[#F4F8F4] text-[#122911] font-bold"
                          : "text-[#5C635A]"
                      }`}
                    >
                      {label}
                    </span>
                  </button>
                );
              })}
            </div>
          )}

          {/* DESKTOP GUARANTEES */}
          <div className="hidden lg:block">
            <GuaranteeCards guaranteeItems={guaranteeItems} />
          </div>
        </div>

        {/* RIGHT: PRODUCT INFORMATION */}
        <div className="lg:col-span-6 space-y-3 sm:space-y-4">
          {/* Batch Code */}
          <p className="text-[8px] sm:text-[9.5px] font-bold uppercase tracking-[0.12em] text-[#8B5E2B]">
            | {product.batchCode}
          </p>

          {/* Product Title */}
          <div>
            <h1 className="font-playfair text-[25px] sm:text-3xl md:text-4xl lg:text-[38px] font-bold text-[#122911] leading-[1.15] tracking-tight mb-2">
              {product.title}
            </h1>

            <p className="text-[11px] sm:text-xs lg:text-[12.5px] text-[#5C635A] leading-[1.62]">
              {product.shortSubtitle}
            </p>
          </div>

          {/* Rating */}
          <div className="flex flex-wrap items-center gap-2 text-[10px] sm:text-[11px] pb-0.5">
            <span className="text-[#F5A623] tracking-tight text-xs" aria-label={`${ratingRounded} out of 5 stars`}>
              {"★".repeat(ratingRounded)}
              <span className="text-[#D9D5CC]">{"★".repeat(5 - ratingRounded)}</span>
            </span>

            <span className="font-extrabold text-[#122911]">
              {product.rating}
            </span>

            <a
              href="#customer-reviews"
              className="text-[#5C635A] underline underline-offset-2 hover:text-[#122911]"
            >
              {product.reviewCountText}
            </a>

            <span className="text-[#C8C3B8]">•</span>

            <span
              className={`font-bold ${
                isOutOfStock
                  ? "text-[#C62828]"
                  : product.stockText === "Limited Harvest"
                    ? "text-[#B67A28]"
                    : "text-[#2E7D32]"
              }`}
            >
              {isOutOfStock ? "Out of Stock" : product.stockText}
            </span>
          </div>

          {/* Price Card */}
          <div className="bg-white rounded-xl sm:rounded-2xl border border-[#ECE8DF] px-3.5 sm:px-4 py-3 sm:py-3.5 flex items-center justify-between gap-3 shadow-2xs">
            <div>
              <p className="text-[8px] sm:text-[8.5px] font-bold uppercase tracking-[0.1em] text-[#858A82] mb-1">
                ARTISANAL PRICE
              </p>

              <div className="flex items-baseline gap-1.5">
                <span className="text-xl sm:text-2xl lg:text-[26px] font-extrabold text-[#122911] tracking-tight">
                  ৳{activePack.price}
                </span>

                <span className="text-[9px] sm:text-[11px] font-medium text-[#7A7E78]">
                  (৳{activePack.perGram || "0.00"}/gram)
                </span>
              </div>
            </div>

            <span className="px-2 sm:px-2.5 py-1 rounded-md bg-[#FAF9F5] border border-[#EAE6DC] text-[8px] sm:text-[9.5px] font-semibold text-[#5C635A]">
              {pdCfg.vat_note || product.vatNote}
            </span>
          </div>

          {/* Pack Selector */}
          {packKeys.length > 0 && (
            <div>
              <div className="flex items-center justify-between gap-2 text-[9px] sm:text-[10.5px] mb-2">
                <span className="font-bold text-[#1A1D19]">
                  Select Pack Size
                </span>

                <span className="text-[#7A7E78]">
                  {pdCfg.pack_note || product.packNote}
                </span>
              </div>

              <div className="grid grid-cols-2 gap-2 sm:gap-3">
                {packKeys.map((packKey) => {
                  const pack = product.packs?.[packKey];
                  if (!pack) return null;
                  const isSelected = resolvedPackKey === packKey;

                  return (
                    <button
                      key={packKey}
                      type="button"
                      onClick={() => onSelectPack(packKey)}
                      className={`p-2.5 sm:p-3.5 rounded-lg sm:rounded-xl border text-left transition-all cursor-pointer ${
                        isSelected
                          ? "bg-[#F3F8F3] border-[#122911] ring-1 ring-[#122911]"
                          : "bg-white border-[#E5E1D7] hover:border-[#CFC9BC]"
                      }`}
                    >
                      <div className="flex items-center justify-between mb-0.5">
                        <span className="text-[11px] sm:text-xs font-bold text-[#122911]">
                          {pack.label || packKey}
                        </span>

                        {isSelected && (
                          <span className="w-4 h-4 rounded-full bg-[#122911] text-white text-[9px] inline-flex items-center justify-center font-bold">
                            ✓
                          </span>
                        )}
                      </div>

                      <p
                        className={`text-[9px] sm:text-[10px] font-medium mb-1.5 ${
                          packKey === "500g"
                            ? "text-[#2E7D32]"
                            : "text-[#7A7E78]"
                        }`}
                      >
                        {pack.subtitle || "Resealable Foil Pack"}
                      </p>

                      <p className="text-xs sm:text-sm font-extrabold text-[#122911]">
                        ৳{pack.price}
                      </p>
                    </button>
                  );
                })}
              </div>
            </div>
          )}

          {/* Quantity + Add To Cart */}
          <div className="flex items-center gap-2 sm:gap-3 pt-0.5">
            <div className="inline-flex items-center border border-[#DFDBD0] rounded-lg sm:rounded-xl bg-white h-10 sm:h-11 px-1 shrink-0">
              <button
                type="button"
                onClick={() => onChangeQty(Math.max(1, qty - 1))}
                className="px-2 sm:px-2.5 text-sm font-bold text-[#3B4039] hover:text-[#122911] cursor-pointer"
                aria-label="Decrease quantity"
              >
                −
              </button>

              <span className="px-2 text-xs font-bold text-[#122911] min-w-[24px] text-center">
                {qty}
              </span>

              <button
                type="button"
                disabled={qty >= maxQty || isOutOfStock}
                onClick={() => onChangeQty(Math.min(maxQty, qty + 1))}
                className="px-2 sm:px-2.5 text-sm font-bold text-[#3B4039] hover:text-[#122911] disabled:opacity-40 cursor-pointer"
                aria-label="Increase quantity"
              >
                +
              </button>
            </div>

            <button
              type="button"
              disabled={isOutOfStock}
              onClick={() =>
                onAddToCart({
                  pack: resolvedPackKey,
                  qty,
                  totalAmount,
                })
              }
              className="flex-1 min-w-0 h-10 sm:h-11 rounded-lg sm:rounded-xl bg-white hover:bg-[#F5F3EE] disabled:bg-[#F2EFE7] disabled:text-[#8E968D] disabled:cursor-not-allowed border border-[#DDD8CD] text-[#122911] text-[10px] sm:text-xs lg:text-[13px] font-bold inline-flex items-center justify-center gap-1.5 sm:gap-2 transition-colors cursor-pointer"
            >
              <span>🛍</span>
              <span>{isOutOfStock ? "Out of Stock" : addToCartLabel}</span>
            </button>
          </div>

          {/* MOBILE GUARANTEE BADGES */}
          <div className="lg:hidden">
            <GuaranteeCards guaranteeItems={guaranteeItems} />
          </div>

          {/* DESKTOP BUY NOW BUTTON */}
          <button
            type="button"
            disabled={isOutOfStock}
            onClick={() =>
              onBuyNow({
                pack: resolvedPackKey,
                qty,
                totalAmount,
              })
            }
            className="hidden lg:inline-flex w-full h-11 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:bg-[#8E968D] disabled:cursor-not-allowed text-white text-[13px] font-bold items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer"
          >
            <span className="text-[#F5A623]">⚡</span>
            <span>
              {isOutOfStock
                ? "Currently Out of Stock"
                : `${buyNowLabel} (৳${totalAmount})`}
            </span>
          </button>

          {/* DESKTOP DELIVERY INFORMATION */}
          <div className="hidden lg:block bg-white rounded-2xl border border-[#ECE8DF] p-4 space-y-2.5 shadow-2xs">
            <div className="flex items-start justify-between gap-3">
              <div className="flex items-start gap-2.5">
                <div className="w-4 h-4 mt-0.5 shrink-0 flex items-center justify-center">
                  <Image
                    src={deliveryIcon1}
                    alt="Inside Dhaka Express"
                    width={16}
                    height={16}
                    className="w-4 h-4 object-contain"
                  />
                </div>

                <div>
                  <p className="text-[11px] font-bold text-[#122911]">
                    {product.delivery?.dhakaTitle || "Inside Dhaka Express:"}
                  </p>

                  <p className="text-[9.5px] text-[#6A6F68] mt-0.5">
                    {product.delivery?.dhakaSub ||
                      "Dispatched directly from Tejgaon Food Labs via eco-van courier."}
                  </p>
                </div>
              </div>

              <span className="text-[11px] font-extrabold text-[#122911] shrink-0">
                {product.delivery?.dhakaFee || `৳${dhakaFee} (${dhakaDays})`}
              </span>
            </div>

            <div className="flex items-start justify-between gap-3 pt-2.5 border-t border-[#F3F0E8]">
              <div className="flex items-start gap-2.5">
                <div className="w-4 h-4 mt-0.5 shrink-0 flex items-center justify-center">
                  <Image
                    src={deliveryIcon2}
                    alt="All Bangladesh Districts"
                    width={16}
                    height={16}
                    className="w-4 h-4 object-contain"
                  />
                </div>

                <div>
                  <p className="text-[11px] font-bold text-[#122911]">
                    {product.delivery?.nationwideTitle ||
                      "All Bangladesh Districts:"}
                  </p>

                  <p className="text-[9.5px] text-[#6A6F68] mt-0.5">
                    {product.delivery?.nationwideSub ||
                      "Steadfast / Pathao express courier with safe fragile packaging."}
                  </p>
                </div>
              </div>

              <span className="text-[11px] font-extrabold text-[#122911] shrink-0">
                {product.delivery?.nationwideFee || `৳${outsideFee} (${outsideDays})`}
              </span>
            </div>

            <div className="pt-2.5 border-t border-[#F3F0E8] flex items-center gap-2 text-[10px] font-semibold text-[#5C635A]">
              <div className="w-4 h-4 shrink-0 flex items-center justify-center">
                <Image
                  src={deliveryIcon3}
                  alt="Cash on Delivery"
                  width={16}
                  height={16}
                  className="w-4 h-4 object-contain"
                />
              </div>
              <span>
                {product.delivery?.codNote ||
                  "Cash on Delivery (COD) available nationwide with 0% prepayment."}
              </span>
            </div>
          </div>

          {/* MOBILE DELIVERY INFORMATION */}
          <div className="lg:hidden bg-[#F3F5F1] rounded-2xl border border-[#E4E8E0] p-3.5 space-y-2.5">
            <div className="flex items-center gap-2 text-[#122911]">
              <Image
                src={deliveryIcon1}
                alt="Fast Guaranteed Shipping"
                width={18}
                height={18}
                className="w-4.5 h-4.5 object-contain shrink-0"
              />
              <h3 className="text-[12.5px] font-extrabold tracking-tight">
                Fast Guaranteed Shipping
              </h3>
            </div>

            <div className="bg-white rounded-xl border border-[#ECEAE2] px-3.5 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
              <div className="flex items-start gap-2.5 min-w-0">
                <span className="w-2 h-2 rounded-full bg-[#2E7D32] mt-1.5 shrink-0" />
                <div className="min-w-0">
                  <p className="text-[11.5px] font-bold text-[#122911] leading-snug">
                    {product.delivery?.dhakaTitle?.replace(/:$/, "") || "Inside Dhaka Express"}
                  </p>
                  <p className="text-[10px] text-[#5C635A] leading-snug">
                    Delivery within {dhakaDays}
                  </p>
                </div>
              </div>
              <span className="text-[12.5px] font-extrabold text-[#122911] shrink-0">
                ৳{dhakaFee}
              </span>
            </div>

            <div className="bg-white rounded-xl border border-[#ECEAE2] px-3.5 py-2.5 flex items-center justify-between gap-2 shadow-2xs">
              <div className="flex items-start gap-2.5 min-w-0">
                <span className="w-2 h-2 rounded-full bg-[#9C6214] mt-1.5 shrink-0" />
                <div className="min-w-0">
                  <p className="text-[11.5px] font-bold text-[#122911] leading-snug">
                    All 64 District Hubs
                  </p>
                  <p className="text-[10px] text-[#5C635A] leading-snug">
                    Steadfast Logistics ({outsideDays})
                  </p>
                </div>
              </div>
              <span className="text-[12.5px] font-extrabold text-[#122911] shrink-0">
                ৳{outsideFee}
              </span>
            </div>

            <div className="flex items-start gap-2 pt-0.5 px-0.5 text-[10.5px] font-semibold text-[#4E544C] leading-snug">
              <Image
                src={deliveryIcon3}
                alt="Cash on Delivery"
                width={16}
                height={16}
                className="w-4 h-4 object-contain mt-0.5 shrink-0"
              />
              <span>
                {product.delivery?.codNote ||
                  "Cash on Delivery (COD) available with 0% advance requirement."}
              </span>
            </div>
          </div>
        </div>
      </div>

      {/* IMAGE LIGHTBOX */}
      {isLightboxOpen && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={product.title}
          onClick={() => setIsLightboxOpen(false)}
          className="fixed inset-0 z-50 bg-black/80 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="relative w-full max-w-3xl bg-[#FAF9F5] rounded-xl sm:rounded-[22px] border border-[#E5E1D7] p-3 sm:p-6 shadow-2xl"
          >
            <div className="flex items-center justify-between gap-3 pb-3 mb-3 sm:mb-4 border-b border-[#ECE8DF]">
              <div className="min-w-0">
                <p className="font-playfair text-sm sm:text-lg font-bold text-[#122911]">
                  {product.title}
                </p>

                <p className="text-[9px] sm:text-[11px] text-[#6A6F68]">
                  {[currentMedia.tabLabel || `Photo ${safeThumbIdx + 1}`, currentMedia.caption]
                    .filter(Boolean)
                    .join(" — ")}
                </p>
              </div>

              <button
                type="button"
                onClick={() => setIsLightboxOpen(false)}
                aria-label="Close image popup"
                className="w-8 h-8 rounded-full bg-white hover:bg-[#EFECE4] border border-[#E2DDD2] text-[#122911] text-sm font-bold inline-flex items-center justify-center cursor-pointer shrink-0"
              >
                ✕
              </button>
            </div>

            <div className="relative w-full h-[250px] sm:h-[420px] rounded-xl sm:rounded-2xl overflow-hidden bg-[#EFECE4] mb-3 sm:mb-4">
              {currentMedia.image && (
                <Image
                  src={currentMedia.image}
                  alt={product.title}
                  fill
                  unoptimized={typeof currentMedia.image === "string"}
                  sizes="(max-width: 1024px) 100vw, 800px"
                  className="object-contain"
                />
              )}

              {galleryItems.length > 1 && (
                <>
                  <button
                    type="button"
                    aria-label="Previous lightbox photo"
                    onClick={() =>
                      setActiveThumbIdx(
                        (prev) => (prev - 1 + galleryItems.length) % galleryItems.length
                      )
                    }
                    className="absolute left-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/95 hover:bg-white text-[#122911] border border-black/10 shadow-md flex items-center justify-center text-xl font-bold cursor-pointer"
                  >
                    ‹
                  </button>
                  <button
                    type="button"
                    aria-label="Next lightbox photo"
                    onClick={() =>
                      setActiveThumbIdx((prev) => (prev + 1) % galleryItems.length)
                    }
                    className="absolute right-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/95 hover:bg-white text-[#122911] border border-black/10 shadow-md flex items-center justify-center text-xl font-bold cursor-pointer"
                  >
                    ›
                  </button>
                </>
              )}
            </div>

            {galleryItems.length > 1 && (
              <div className="grid grid-cols-4 gap-2">
                {galleryItems.map((thumb, idx) => {
                  const isSelected = idx === safeThumbIdx;
                  const label = thumb.tabLabel || `Photo ${idx + 1}`;

                  return (
                    <button
                      key={`lb-${thumb.id || "gallery"}-${idx}`}
                      type="button"
                      onClick={() => setActiveThumbIdx(idx)}
                      className={`py-1.5 px-1 sm:px-2 rounded-lg text-[9px] sm:text-[11px] font-semibold border transition-all cursor-pointer truncate ${
                        isSelected
                          ? "bg-[#122911] text-white border-[#122911]"
                          : "bg-white text-[#4E544C] border-[#E5E1D7] hover:border-[#CFC9BC]"
                      }`}
                    >
                      {label}
                    </button>
                  );
                })}
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
};

export default ProductDetailsHero;
