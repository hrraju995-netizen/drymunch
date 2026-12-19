"use client";

import React, { useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { toast } from "react-toastify";
import productCardIcon from "./../asset/icon/productCardIcon.png";
import addToCardIcon from "./../asset/icon/addToCardIcon.png";
import fallbackProductImg from "./../asset/image/product-1.png";
import { useCart } from "@/context/CartContext";

const ProductCard = ({ product, quickAddLabel = "Quick Add" }) => {
  const { addItem } = useCart();
  const weights = Object.keys(product.variants || {});
  const defaultWeight = weights.includes("250g") ? "250g" : weights[0] || "250g";
  const [selectedWeight, setSelectedWeight] = useState(defaultWeight);

  const activeVariant =
    product.variants?.[selectedWeight] ||
    product.variants?.[defaultWeight] || { price: 0, perGram: "0.00", stockQty: 0 };

  const isOutOfStock =
    Boolean(product.outOfStock) ||
    product.stockStatus === "Out of Stock" ||
    (typeof activeVariant.stockQty === "number" && activeVariant.stockQty <= 0);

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
      quantity: 1,
      unitPrice: activeVariant.price,
      price: activeVariant.price,
      image: imgSrc,
    };

    const res = await addItem(itemPayload, { openDrawer: false });
    if (res?.ok !== false) {
      toast.success(`${product.title} (${selectedWeight}) added to cart`);
    }
  };

  return (
    <article className="group flex flex-col justify-between bg-white rounded-[20px] sm:rounded-[20px] border border-[#EAE6DC] p-3 sm:p-3.5 shadow-2xs hover:shadow-md hover:border-[#D6D0C2] transition-all duration-300 font-jakarta">
      <div>
        {/* Product Image + Origin Overlay Badge */}
        <Link
          href={productHref}
          className="block relative w-full h-[148px] sm:h-[195px] rounded-[14px] overflow-hidden bg-[#F5F3EE] mb-2.5 sm:mb-3.5"
        >
          <Image
            src={imgSrc}
            alt={product.title}
            fill
            unoptimized={typeof imgSrc === "string"}
            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 50vw, 25vw"
            className="object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
          />

          {/* Top-Left Badge */}
          {product.originTag && (
            <div className="absolute top-2.5 left-2.5 z-10 inline-flex items-center px-2.5 sm:px-3 py-1 rounded-full sm:rounded-md bg-[#122911]/90 sm:bg-[#111812]/80 backdrop-blur-2xs text-white text-[9.5px] sm:text-[9.5px] font-semibold sm:font-bold uppercase tracking-[0.05em] sm:tracking-[0.07em]">
              {product.originTag}
            </div>
          )}
        </Link>

        {/* Mobile Sub-Origin, Title & Highlight Line (< sm) */}
        <div className="block sm:hidden px-0.5 mb-2.5">
          {product.subOrigin && (
            <p className="text-[10.5px] font-semibold text-[#8B5E2B] leading-tight mb-1 truncate">
              {product.subOrigin}
            </p>
          )}

          <Link href={productHref} className="block">
            <h3 className="text-[14.5px] font-bold text-[#122911] leading-snug mb-0.5 truncate">
              {product.title}
            </h3>
          </Link>

          {(product.tags?.[0] || product.description) && (
            <p className="text-[10.5px] font-medium text-[#7A7E78] leading-snug truncate">
              {product.tags?.[0] || product.description}
            </p>
          )}
        </div>

        {/* Desktop & Tablet Sub-Origin, Title, Description & Tags (sm+) */}
        <div className="hidden sm:block">
          {product.subOrigin && (
            <div className="flex items-center gap-1.5 mb-1.5 px-0.5">
              <Image
                src={productCardIcon}
                alt="Origin Icon"
                width={13}
                height={13}
                className="w-[13px] h-[13px] object-contain shrink-0"
              />
              <span className="text-[11px] font-medium text-[#7A7E78] truncate">
                {product.subOrigin}
              </span>
            </div>
          )}

          <Link href={productHref} className="block">
            <h3 className="font-playfair text-[20px] font-bold text-[#122911] group-hover:text-[#2E7D32] transition-colors leading-7 mb-1.5 px-0.5">
              {product.title}
            </h3>
          </Link>

          {product.description && (
            <p className="text-[11.5px] text-[#5C635A] leading-[1.55] line-clamp-3 mb-3 px-0.5">
              {product.description}
            </p>
          )}

          {Array.isArray(product.tags) && product.tags.length > 0 && (
            <div className="flex flex-wrap items-center gap-1.5 mb-3.5 px-0.5">
              {product.tags.map((tag, idx) => (
                <span
                  key={idx}
                  className="inline-flex items-center px-2 py-0.5 rounded-md bg-[#F6F5F0] border border-[#ECE9E0] text-[10px] font-medium text-[#5A5F58]"
                >
                  {tag}
                </span>
              ))}
            </div>
          )}
        </div>
      </div>

      {/* Bottom Weight Selector, Price & Add Action */}
      <div className="pt-0.5 px-0.5">
        {/* Weight Segmented Selector */}
        {weights.length > 0 && (
          <div className="grid grid-cols-2 gap-1 bg-[#F3F2EE] p-1 rounded-xl mb-2.5 sm:mb-3">
            {weights.map((weight) => {
              const isSelected = selectedWeight === weight;
              return (
                <button
                  key={weight}
                  type="button"
                  onClick={() => setSelectedWeight(weight)}
                  className={`py-1.5 rounded-lg text-[11px] sm:text-[11.5px] font-semibold transition-all duration-200 cursor-pointer ${
                    isSelected
                      ? "bg-[#122911] sm:bg-white text-white sm:text-[#122911] shadow-2xs font-bold"
                      : "text-[#6E736C] hover:text-[#1A1D19]"
                  }`}
                >
                  {weight}
                </button>
              );
            })}
          </div>
        )}

        {/* Mobile Price + Circular Amber Add Button (< sm) */}
        <div className="flex sm:hidden items-center justify-between gap-2 pt-0.5">
          <span className="text-[17px] font-extrabold text-[#122911] tracking-tight">
            ৳{activeVariant.price}
          </span>

          <button
            type="button"
            disabled={isOutOfStock}
            onClick={handleAdd}
            aria-label={
              isOutOfStock
                ? `${product.title} out of stock`
                : `Add ${product.title} (${selectedWeight}) to cart`
            }
            className="w-9 h-9 rounded-full bg-[#F5A623] hover:bg-[#E49514] disabled:bg-[#E0DDD5] disabled:text-[#7A7E78] active:scale-95 text-[#122911] flex items-center justify-center shadow-xs transition-all duration-200 cursor-pointer shrink-0"
          >
            <Image
              src={addToCardIcon}
              alt="Quick Add"
              width={16}
              height={16}
              className="w-4 h-4 object-contain shrink-0"
            />
          </button>
        </div>

        {/* Desktop & Tablet Price Row + Full Quick Add CTA (sm+) */}
        <div className="hidden sm:block">
          <div className="flex items-baseline justify-between gap-2 mb-3">
            <div className="flex items-baseline gap-1.5">
              <span className="text-[21px] font-extrabold text-[#122911] tracking-tight">
                ৳{activeVariant.price}
              </span>
              <span className="text-[10.5px] font-medium text-[#858A82]">
                ৳{activeVariant.perGram}/gram
              </span>
            </div>

            {product.stockStatus && (
              <span
                className={`text-[10.5px] font-semibold ${
                  isOutOfStock
                    ? "text-[#C62828]"
                    : product.stockStatus === "Limited Harvest"
                      ? "text-[#B67A28]"
                      : "text-[#2E7D32]"
                }`}
              >
                {isOutOfStock ? "Out of Stock" : product.stockStatus}
              </span>
            )}
          </div>

          <button
            type="button"
            disabled={isOutOfStock}
            onClick={handleAdd}
            className="w-full inline-flex items-center justify-center gap-2 bg-[#122911] hover:bg-[#1B3B19] disabled:bg-[#9CA39B] disabled:cursor-not-allowed active:scale-[0.99] text-white text-[12.5px] font-semibold py-2.5 px-4 rounded-xl transition-all duration-200 cursor-pointer"
          >
            <Image
              src={addToCardIcon}
              alt="Quick Add"
              width={15}
              height={15}
              className="w-[15px] h-[15px] object-contain brightness-0 invert shrink-0"
            />
            <span>{isOutOfStock ? "Out of Stock" : quickAddLabel}</span>
          </button>
        </div>
      </div>
    </article>
  );
};

export default ProductCard;
