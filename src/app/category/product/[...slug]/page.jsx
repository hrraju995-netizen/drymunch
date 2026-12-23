"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { useParams, useRouter } from "next/navigation";
import { toast } from "react-toastify";
import { getProductDetailsBySlug } from "@/data/productDetailsData";
import { useCart } from "@/context/CartContext";
import { apiFetch } from "@/lib/api";
import { trackEcommerceEvent } from "@/components/TrackingPixels";
import { useSiteConfig } from "@/context/SiteConfigContext";

import ProductDetailsHero from "@/components/ProductDetailsHero";
import ProductNutritionSection from "@/components/ProductNutritionSection";
import RelatedHarvestSection from "@/components/RelatedHarvestSection";
import ProductReviewsSection from "@/components/ProductReviewsSection";
import cartLogo from "../../../../asset/icon/cart.png";

const ProductDetailsPage = () => {
  const params = useParams();
  const router = useRouter();

  const rawSlug = params?.slug;
  const slug = Array.isArray(rawSlug) ? rawSlug[0] : rawSlug;

  const [prevSlug, setPrevSlug] = useState(slug);
  const [product, setProduct] = useState(() => getProductDetailsBySlug(slug));
  const [isLoading, setIsLoading] = useState(() => !getProductDetailsBySlug(slug));
  const { addItem } = useCart();
  const { config } = useSiteConfig();
  const pdCfg = config?.pages?.product_detail || {};

  const [selectedPack, setSelectedPack] = useState("250g");
  const [qty, setQty] = useState(1);

  if (prevSlug !== slug) {
    setPrevSlug(slug);
    const localMatch = getProductDetailsBySlug(slug);
    setProduct(localMatch);
    setIsLoading(!localMatch);
    const keys = Object.keys(localMatch?.packs || {});
    setSelectedPack(keys.includes("250g") ? "250g" : keys[0] || "250g");
    setQty(1);
  }

  useEffect(() => {
    if (!slug) return;
    let active = true;
    apiFetch(`/products/${encodeURIComponent(slug)}`)
      .then((data) => {
        if (!active) return;
        if (data?.product) {
          setProduct(data.product);
          const keys = Object.keys(data.product?.packs || {});
          if (keys.length > 0 && !data.product.packs[selectedPack]) {
            setSelectedPack(keys.includes("250g") ? "250g" : keys[0]);
          }
          if (typeof document !== "undefined") {
            document.title = data.product.seo?.title || `${data.product.title} | Dry Munch`;
          }
          trackEcommerceEvent("view_item", {
            currency: "BDT",
            value: Number(data.product?.packs?.["250g"]?.price || 0),
            items: [{ item_id: data.product.slug, item_name: data.product.title }],
          });
        }
      })
      .catch(() => {
        if (active && !getProductDetailsBySlug(slug)) {
          setProduct(null);
        }
      })
      .finally(() => {
        if (active) setIsLoading(false);
      });
    return () => {
      active = false;
    };
  }, [slug, selectedPack]);

  if (isLoading && !product) {
    return (
      <section className="min-h-[55vh] flex items-center justify-center bg-[#FAF9F5] font-jakarta">
        <p className="text-sm font-semibold text-[#5C635A]">Loading product details...</p>
      </section>
    );
  }

  if (!product) {
    return (
      <section className="min-h-[55vh] flex flex-col items-center justify-center gap-4 bg-[#FAF9F5] px-4 text-center font-jakarta">
        <h1 className="font-playfair text-2xl sm:text-3xl font-bold text-[#122911]">
          Product Not Found
        </h1>
        <p className="text-xs sm:text-sm text-[#5C635A] max-w-md">
          The requested harvest item could not be found or is currently unavailable.
        </p>
        <Link
          href="/category"
          className="px-6 py-2.5 rounded-xl bg-[#122911] hover:bg-[#1B3B19] text-white text-xs font-bold transition-colors"
        >
          Browse All Superfoods
        </Link>
      </section>
    );
  }

  const packKeys = Object.keys(product.packs || {});
  const resolvedPackKey = product.packs?.[selectedPack]
    ? selectedPack
    : packKeys[0] || "250g";
  const activePack = product.packs?.[resolvedPackKey] || { price: 0, stockQty: 0 };
  const isOutOfStock =
    product.stockText === "Out of Stock" ||
    (typeof activePack.stockQty === "number" && activePack.stockQty <= 0);
  const totalAmount = (activePack.price || 0) * qty;

  const buildCartPayload = (payload = {}) => {
    const packKey = payload.pack || resolvedPackKey;
    const quantity = Math.min(50, Math.max(1, Number(payload.qty) || qty || 1));

    const unitPrice =
      product.packs?.[packKey]?.price ||
      product.packs?.[resolvedPackKey]?.price ||
      0;

    return {
      id: product.slug || product.id,
      slug: product.slug || product.id,
      title: product.title,
      weight: packKey,
      quantity,
      unitPrice,
      totalPrice: unitPrice * quantity,
      image: product.galleryItems?.[0]?.image || product.image || "",
      locationPill: product.originPill,
    };
  };

  const handleAdd = async (payload) => {
    if (isOutOfStock) {
      toast.error(`${product.title} is currently out of stock.`);
      return;
    }

    const itemPayload = buildCartPayload(payload);
    const res = await addItem(itemPayload, { openDrawer: false });
    if (res?.ok !== false) {
      trackEcommerceEvent("add_to_cart", {
        currency: "BDT",
        value: Number(itemPayload.unitPrice || 0) * Number(itemPayload.quantity || 1),
        items: [{ item_id: itemPayload.id, item_name: itemPayload.title }],
      });

      toast.success(
        `${product.title} (${itemPayload.weight} × ${itemPayload.quantity}) added to cart`
      );
    }
  };

  const handleBuyNow = async (payload) => {
    if (isOutOfStock) {
      toast.error(`${product.title} is currently out of stock.`);
      return;
    }

    const itemPayload = buildCartPayload(payload);
    const res = await addItem(itemPayload, { openDrawer: false });
    if (res?.ok !== false) {
      router.push("/checkout");
    }
  };

  const productSchema = {
    "@context": "https://schema.org",
    "@type": "Product",
    name: product.title,
    description: product.seo?.description || product.shortSubtitle,
    brand: {
      "@type": "Brand",
      name: product.brand?.name || "Dry Munch",
    },
    offers: {
      "@type": "Offer",
      priceCurrency: "BDT",
      price: Number(activePack.price || 0),
      availability: isOutOfStock
        ? "https://schema.org/OutOfStock"
        : "https://schema.org/InStock",
    },
  };

  return (
    <section className="w-full bg-[#FAF9F5] font-jakarta pt-2 sm:pt-6 lg:py-14 pb-36 lg:pb-16 border-b border-[#EFECE6]">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{
          __html: JSON.stringify(productSchema).replace(/</g, "\\u003c"),
        }}
      />
      {/* Mobile-e Footer-er niche sticky bar-er jonno extra space */}
      <style jsx global>{`
        @media (max-width: 1023px) {
          footer {
            padding-bottom: 60px !important;
          }
        }
      `}</style>

      <div className="container mx-auto max-w-6xl px-3 sm:px-5 lg:px-8">
        <ProductDetailsHero
          product={product}
          selectedPack={resolvedPackKey}
          onSelectPack={setSelectedPack}
          qty={qty}
          onChangeQty={setQty}
          onAddToCart={handleAdd}
          onBuyNow={handleBuyNow}
        />

        {pdCfg.nutrition_enabled !== false && <ProductNutritionSection product={product} />}

        {pdCfg.related_enabled !== false && <RelatedHarvestSection product={product} />}

        {pdCfg.reviews_enabled !== false && <ProductReviewsSection product={product} />}
      </div>

      {/* MOBILE STICKY INSTANT ORDER BAR (< lg) */}
      <div className="fixed bottom-[64px] md:bottom-0 inset-x-0 z-50 lg:hidden bg-white/98 backdrop-blur-xs border-t border-[#E5E0D5] px-3 py-2 shadow-[0_-6px_20px_rgba(18,41,17,0.08)] font-jakarta">
        <div className="flex items-center gap-2">
          <button
            type="button"
            disabled={isOutOfStock}
            onClick={() =>
              handleAdd({
                pack: resolvedPackKey,
                qty,
                totalAmount,
              })
            }
            aria-label="Add to cart"
            className="w-11 h-11 rounded-xl bg-[#FAF9F5] hover:bg-[#F2EFE7] disabled:opacity-40 text-[#122911] flex items-center justify-center shrink-0 transition-colors cursor-pointer"
          >
            <Image src={cartLogo} height={20} width={20} alt="Cart icon" />
          </button>

          <button
            type="button"
            disabled={isOutOfStock}
            onClick={() =>
              handleBuyNow({
                pack: resolvedPackKey,
                qty,
                totalAmount,
              })
            }
            className="flex-1 h-11 px-3.5 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:bg-[#8E968D] text-white flex items-center justify-between gap-2 transition-colors shadow-xs cursor-pointer"
          >
            <div className="text-left leading-tight">
              <p className="text-[8.5px] font-extrabold uppercase tracking-[0.1em] text-[#B7E4BC]">
                {isOutOfStock ? "CURRENTLY UNAVAILABLE" : (pdCfg.mobile_instant_eyebrow || "INSTANT ORDER")}
              </p>
              <p className="text-[11.5px] font-bold text-white">
                {isOutOfStock ? "Out of Stock" : (pdCfg.mobile_instant_sub || "bKash / COD")}
              </p>
            </div>

            <div className="inline-flex items-center gap-1.5 text-xs font-extrabold">
              <span>৳{totalAmount.toLocaleString()}</span>
              <span aria-hidden="true">→</span>
            </div>
          </button>
        </div>
      </div>
    </section>
  );
};

export default ProductDetailsPage;
