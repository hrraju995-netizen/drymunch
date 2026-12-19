"use client";

import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { usePathname, useRouter } from "next/navigation";
import {
  ArrowRight,
  Loader2,
  MapPin,
  Search,
  X,
} from "lucide-react";
import { categoryProducts as fallbackCategoryProducts } from "@/data/categoryPageData";
import { apiFetch } from "@/lib/api";
import fallbackProductImg from "../asset/image/product-1.png";

const CACHE_TTL_MS = 60_000;
const MAX_DROPDOWN_RESULTS = 8;

const catalogCache = {
  products: null,
  fetchedAt: 0,
  inflight: null,
};

function fetchCatalogProducts() {
  const now = Date.now();
  if (
    Array.isArray(catalogCache.products) &&
    now - catalogCache.fetchedAt < CACHE_TTL_MS
  ) {
    return Promise.resolve(catalogCache.products);
  }

  if (catalogCache.inflight) {
    return catalogCache.inflight;
  }

  catalogCache.inflight = apiFetch("/products")
    .then((data) => {
      if (Array.isArray(data?.products) && data.products.length > 0) {
        catalogCache.products = data.products;
        catalogCache.fetchedAt = Date.now();
        return data.products;
      }
      return catalogCache.products;
    })
    .catch(() => catalogCache.products)
    .finally(() => {
      catalogCache.inflight = null;
    });

  return catalogCache.inflight;
}

function stripHtml(value) {
  return String(value || "")
    .replace(/<[^>]*>/g, " ")
    .replace(/\s+/g, " ")
    .trim();
}

function escapeRegExp(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

function HighlightText({ text, tokens }) {
  const source = String(text || "");
  if (!source || !Array.isArray(tokens) || tokens.length === 0) {
    return source;
  }

  const uniqueTokens = Array.from(
    new Set(tokens.map((t) => t.trim()).filter(Boolean))
  ).sort((a, b) => b.length - a.length);

  if (uniqueTokens.length === 0) {
    return source;
  }

  const pattern = new RegExp(`(${uniqueTokens.map(escapeRegExp).join("|")})`, "gi");
  const lowerSet = new Set(uniqueTokens.map((t) => t.toLowerCase()));
  const parts = source.split(pattern);

  return parts.map((part, idx) =>
    lowerSet.has(part.toLowerCase()) ? (
      <mark
        key={`${part}-${idx}`}
        className="bg-[#FDF1DC] text-[#122911] font-semibold rounded-[3px] px-0.5"
      >
        {part}
      </mark>
    ) : (
      part
    )
  );
}

function buildDescriptionSnippet(fullDescText, shortDescText, normalizedQuery, tokens) {
  const fullLower = fullDescText.toLowerCase();
  const shortLower = shortDescText.toLowerCase();

  let chosen = fullDescText || shortDescText;
  if (
    fullDescText &&
    (fullLower.includes(normalizedQuery) ||
      tokens.some((t) => fullLower.includes(t)))
  ) {
    chosen = fullDescText;
  } else if (
    shortDescText &&
    (shortLower.includes(normalizedQuery) ||
      tokens.some((t) => shortLower.includes(t)))
  ) {
    chosen = shortDescText;
  }

  if (!chosen) return "";

  const chosenLower = chosen.toLowerCase();
  let matchIndex = chosenLower.indexOf(normalizedQuery);
  if (matchIndex === -1) {
    for (const token of tokens) {
      const idx = chosenLower.indexOf(token);
      if (idx !== -1 && (matchIndex === -1 || idx < matchIndex)) {
        matchIndex = idx;
      }
    }
  }

  if (matchIndex > 70) {
    const start = Math.max(0, matchIndex - 38);
    const slice = chosen.slice(start).replace(/^\S*\s+/, "");
    return `...${slice || chosen.slice(start)}`;
  }

  return chosen;
}

function getDefaultVariantInfo(product) {
  const variants = product?.variants || {};
  const keys = Object.keys(variants);
  if (keys.length === 0) {
    return { weight: "", price: 0, stockQty: null };
  }
  const weight = keys.includes("250g") ? "250g" : keys[0];
  const variant = variants[weight] || {};
  return {
    weight,
    price: Number(variant.price || 0),
    stockQty: typeof variant.stockQty === "number" ? variant.stockQty : null,
  };
}

function isProductOutOfStock(product, variantInfo) {
  return (
    Boolean(product?.outOfStock) ||
    product?.stockStatus === "Out of Stock" ||
    (typeof variantInfo?.stockQty === "number" && variantInfo.stockQty <= 0)
  );
}

const NavbarSearch = ({
  query,
  onQueryChange,
  placeholder = "Search pure dried mango, strawberry, pineapple...",
  variant = "desktop",
  autoFocus = false,
  onNavigate,
  className = "",
}) => {
  const pathname = usePathname();
  const router = useRouter();
  const containerRef = useRef(null);
  const inputRef = useRef(null);
  const mountedRef = useRef(true);

  const [products, setProducts] = useState(
    () => catalogCache.products || fallbackCategoryProducts
  );
  const [isLoading, setIsLoading] = useState(false);
  const [openPath, setOpenPath] = useState(null);
  const [activeIndex, setActiveIndex] = useState(-1);

  const isOpen = openPath === pathname;
  const isMobile = variant === "mobile";

  const ensureProductsLoaded = useCallback(() => {
    const isFresh =
      Array.isArray(catalogCache.products) &&
      Date.now() - catalogCache.fetchedAt < CACHE_TTL_MS;
    if (isFresh) return;

    const shouldShowSpinner = !Array.isArray(catalogCache.products);
    if (shouldShowSpinner) {
      setIsLoading(true);
    }

    fetchCatalogProducts().then((loaded) => {
      if (!mountedRef.current) return;
      if (Array.isArray(loaded) && loaded.length > 0) {
        setProducts(loaded);
      }
      setIsLoading(false);
    });
  }, []);

  useEffect(() => {
    mountedRef.current = true;
    return () => {
      mountedRef.current = false;
    };
  }, []);

  useEffect(() => {
    if (!autoFocus) return;
    inputRef.current?.focus();
    const timer = setTimeout(() => {
      ensureProductsLoaded();
    }, 0);
    return () => clearTimeout(timer);
  }, [autoFocus, ensureProductsLoaded]);

  useEffect(() => {
    if (!isOpen) return;
    const handleOutsideClick = (e) => {
      if (containerRef.current && !containerRef.current.contains(e.target)) {
        setOpenPath(null);
        setActiveIndex(-1);
      }
    };

    document.addEventListener("mousedown", handleOutsideClick);
    document.addEventListener("touchstart", handleOutsideClick, { passive: true });
    return () => {
      document.removeEventListener("mousedown", handleOutsideClick);
      document.removeEventListener("touchstart", handleOutsideClick);
    };
  }, [isOpen]);

  const normalizedQuery = query.trim().toLowerCase();
  const tokens = useMemo(
    () => (normalizedQuery ? normalizedQuery.split(/\s+/).filter(Boolean) : []),
    [normalizedQuery]
  );

  const matches = useMemo(() => {
    if (!normalizedQuery || tokens.length === 0) return [];

    const results = [];
    for (const product of products) {
      const titleText = stripHtml(product?.title);
      const shortDescText = stripHtml(product?.description);
      const fullDescText = stripHtml(product?.fullDescription);
      const metaText = stripHtml(
        [
          product?.locationPill,
          product?.originTag,
          product?.subOrigin,
          product?.category?.name,
          product?.brand?.name,
          ...(Array.isArray(product?.tags) ? product.tags : []),
          ...(Array.isArray(product?.metrics) ? product.metrics : []),
        ]
          .filter(Boolean)
          .join(" ")
      );

      const titleLower = titleText.toLowerCase();
      const shortDescLower = shortDescText.toLowerCase();
      const fullDescLower = fullDescText.toLowerCase();
      const descLower = `${shortDescLower} ${fullDescLower}`;
      const combinedLower = `${titleLower} ${descLower} ${metaText.toLowerCase()}`;

      if (!tokens.every((token) => combinedLower.includes(token))) {
        continue;
      }

      const matchedInTitle =
        titleLower.includes(normalizedQuery) ||
        tokens.every((token) => titleLower.includes(token));
      const matchedInDescription =
        descLower.includes(normalizedQuery) ||
        tokens.every((token) => descLower.includes(token));

      let rank = 3;
      if (titleLower.startsWith(normalizedQuery)) {
        rank = 0;
      } else if (matchedInTitle) {
        rank = 1;
      } else if (matchedInDescription) {
        rank = 2;
      }

      const snippet = buildDescriptionSnippet(
        fullDescText,
        shortDescText,
        normalizedQuery,
        tokens
      );

      results.push({
        product,
        rank,
        matchedInTitle,
        matchedInDescription,
        snippet,
      });
    }

    results.sort((a, b) => {
      if (a.rank !== b.rank) return a.rank - b.rank;
      return (a.product?.popularityIndex ?? 0) - (b.product?.popularityIndex ?? 0);
    });

    return results;
  }, [products, normalizedQuery, tokens]);

  const visibleMatches = matches.slice(0, MAX_DROPDOWN_RESULTS);
  const showDropdown = isOpen && normalizedQuery.length > 0;
  const listboxId = isMobile ? "navbar-search-results-mobile" : "navbar-search-results-desktop";

  const closeDropdown = () => {
    setOpenPath(null);
    setActiveIndex(-1);
  };

  const handleInputFocus = () => {
    setOpenPath(pathname);
    ensureProductsLoaded();
  };

  const handleInputChange = (e) => {
    const nextValue = e.target.value;
    onQueryChange(nextValue);
    setOpenPath(pathname);
    setActiveIndex(-1);
    ensureProductsLoaded();
  };

  const handleClear = () => {
    onQueryChange("");
    setActiveIndex(-1);
    setOpenPath(null);
    inputRef.current?.focus();
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const q = query.trim();
    closeDropdown();
    onNavigate?.();
    router.push(q ? `/category?q=${encodeURIComponent(q)}` : "/category");
  };

  const handleKeyDown = (e) => {
    if (e.key === "Escape") {
      if (showDropdown) {
        e.preventDefault();
        closeDropdown();
      }
      return;
    }

    if (!showDropdown || visibleMatches.length === 0) return;

    if (e.key === "ArrowDown") {
      e.preventDefault();
      setActiveIndex((prev) =>
        prev < visibleMatches.length - 1 ? prev + 1 : 0
      );
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      setActiveIndex((prev) =>
        prev > 0 ? prev - 1 : visibleMatches.length - 1
      );
    } else if (e.key === "Enter" && activeIndex >= 0 && visibleMatches[activeIndex]) {
      e.preventDefault();
      const target = visibleMatches[activeIndex].product;
      const slug = target?.slug || target?.id;
      if (slug) {
        closeDropdown();
        onNavigate?.();
        router.push(`/category/product/${slug}`);
      }
    }
  };

  return (
    <div ref={containerRef} className={`relative w-full ${className}`}>
      <form onSubmit={handleSubmit} role="search" className="w-full">
        <div className="relative w-full flex items-center">
          <Search
            className={`text-[#5C635A] absolute pointer-events-none ${
              isMobile ? "w-4 h-4 left-3.5" : "w-[18px] h-[18px] left-4"
            }`}
          />

          <input
            ref={inputRef}
            type="text"
            role="combobox"
            value={query}
            onFocus={handleInputFocus}
            onChange={handleInputChange}
            onKeyDown={handleKeyDown}
            placeholder={placeholder}
            aria-label="Search products by title or description"
            aria-autocomplete="list"
            aria-expanded={showDropdown}
            aria-controls={showDropdown ? listboxId : undefined}
            autoComplete="off"
            className={`w-full bg-[#F3F2EE] text-[#122911] placeholder-[#787E75] font-medium rounded-xl border border-transparent focus:border-[#122911]/20 focus:bg-white focus:outline-none transition-all font-jakarta ${
              isMobile
                ? "text-xs pl-10 pr-[76px] py-2.5 focus:ring-1 focus:ring-[#122911]/20"
                : "text-sm pl-11 pr-20 py-3"
            }`}
          />

          <div className="absolute right-2 flex items-center gap-1">
            {isLoading && normalizedQuery.length > 0 && (
              <Loader2 className="w-3.5 h-3.5 text-[#5C635A] animate-spin mr-0.5" />
            )}

            {query.length > 0 && (
              <button
                type="button"
                onClick={handleClear}
                aria-label="Clear search"
                className="w-6 h-6 rounded-full hover:bg-[#E4E1D9] text-[#5C635A] hover:text-[#122911] flex items-center justify-center transition-colors cursor-pointer"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}

            <button
              type="submit"
              aria-label="Submit search"
              className={`rounded-lg bg-[#122911] hover:bg-[#1B3B19] text-white flex items-center justify-center transition-colors cursor-pointer ${
                isMobile ? "w-7 h-7" : "w-8 h-8"
              }`}
            >
              <Search className="w-3.5 h-3.5 stroke-[2.2]" />
            </button>
          </div>
        </div>
      </form>

      {showDropdown && (
        <div
          id={listboxId}
          role="listbox"
          aria-label="Matching products"
          className="absolute left-0 right-0 top-full mt-2 z-[75] rounded-2xl bg-white border border-[#E5E0D5] shadow-2xl overflow-hidden font-jakarta"
        >
          {/* Top Status Bar */}
          <div className="flex items-center justify-between gap-2 px-3.5 sm:px-4 py-2 bg-[#FAF9F5] border-b border-[#EFECE6]">
            <span className="text-[11px] font-semibold text-[#5C635A] truncate">
              {isLoading && matches.length === 0
                ? "Searching products..."
                : `${matches.length} ${matches.length === 1 ? "product" : "products"} found`}
            </span>
            <span className="hidden md:inline text-[10px] font-medium text-[#858A82] shrink-0">
              Esc to close
            </span>
          </div>

          {visibleMatches.length > 0 ? (
            <>
              <ul className="max-h-[min(60dvh,380px)] md:max-h-[min(65vh,420px)] overflow-y-auto divide-y divide-[#F3EFE7]">
                {visibleMatches.map(({ product, matchedInTitle, matchedInDescription, snippet }, idx) => {
                  const slug = product?.slug || product?.id;
                  const imgSrc = product?.image || fallbackProductImg;
                  const variantInfo = getDefaultVariantInfo(product);
                  const outOfStock = isProductOutOfStock(product, variantInfo);
                  const isActive = idx === activeIndex;

                  return (
                    <li key={slug || idx} role="option" aria-selected={isActive}>
                      <Link
                        href={`/category/product/${slug}`}
                        onClick={() => {
                          closeDropdown();
                          onNavigate?.();
                        }}
                        onMouseEnter={() => setActiveIndex(idx)}
                        className={`flex items-start gap-3 px-3 sm:px-4 py-2.5 sm:py-3 transition-colors ${
                          isActive ? "bg-[#F3F8F3]" : "hover:bg-[#FAF9F5]"
                        }`}
                      >
                        <div className="relative w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-[#F5F3EE] border border-[#ECE8DF] overflow-hidden shrink-0">
                          <Image
                            src={imgSrc}
                            alt={product?.title || "Product"}
                            fill
                            unoptimized={typeof imgSrc === "string"}
                            sizes="56px"
                            className="object-cover"
                          />
                        </div>

                        <div className="min-w-0 flex-1">
                          <h4 className="font-playfair text-[13.5px] sm:text-[15px] font-bold text-[#122911] leading-snug truncate">
                            <HighlightText text={product?.title} tokens={tokens} />
                          </h4>

                          {snippet && (
                            <p className="text-[11px] sm:text-xs text-[#5C635A] leading-snug line-clamp-2 mt-0.5">
                              <HighlightText text={snippet} tokens={tokens} />
                            </p>
                          )}

                          <div className="flex flex-wrap items-center gap-1.5 mt-1">
                            {product?.locationPill && (
                              <span className="inline-flex items-center gap-0.5 text-[10px] font-medium text-[#6A6F68]">
                                <MapPin className="w-2.5 h-2.5 text-[#2E7D32] shrink-0" />
                                <HighlightText
                                  text={product.locationPill}
                                  tokens={tokens}
                                />
                              </span>
                            )}

                            {!matchedInTitle && matchedInDescription && (
                              <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-[#FDF1DC] text-[#8B5E2B] text-[9.5px] font-bold leading-none">
                                In description
                              </span>
                            )}

                            {outOfStock && (
                              <span className="inline-flex items-center px-1.5 py-0.5 rounded bg-[#FEF2F2] text-[#B91C1C] text-[9.5px] font-bold leading-none">
                                Out of Stock
                              </span>
                            )}
                          </div>
                        </div>

                        {variantInfo.price > 0 && (
                          <div className="shrink-0 text-right pl-1">
                            <span className="block text-[13px] sm:text-sm font-extrabold text-[#122911] leading-tight">
                              ৳{variantInfo.price.toLocaleString()}
                            </span>
                            {variantInfo.weight && (
                              <span className="block text-[10px] font-medium text-[#7A7E78] mt-0.5">
                                {variantInfo.weight}
                              </span>
                            )}
                          </div>
                        )}
                      </Link>
                    </li>
                  );
                })}
              </ul>

              <Link
                href={`/category?q=${encodeURIComponent(query.trim())}`}
                onClick={() => {
                  closeDropdown();
                  onNavigate?.();
                }}
                className="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-[#FAF9F5] hover:bg-[#EEF5EE] border-t border-[#EFECE6] text-xs font-bold text-[#122911] hover:text-[#1D4722] transition-colors"
              >
                <span className="truncate">
                  View all {matches.length}{" "}
                  {matches.length === 1 ? "result" : "results"} for &ldquo;{query.trim()}&rdquo;
                </span>
                <ArrowRight className="w-3.5 h-3.5 shrink-0" />
              </Link>
            </>
          ) : (
            !isLoading && (
              <div className="px-4 py-6 text-center space-y-2.5">
                <p className="text-xs sm:text-sm font-semibold text-[#122911]">
                  No products found for &ldquo;{query.trim()}&rdquo;
                </p>
                <p className="text-[11px] text-[#7A7E78]">
                  Try another keyword from the product title or description.
                </p>
                <Link
                  href="/category"
                  onClick={() => {
                    closeDropdown();
                    onNavigate?.();
                  }}
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#122911] hover:bg-[#1B3B19] text-white text-xs font-bold transition-colors"
                >
                  <span>Browse All Products</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </Link>
              </div>
            )
          )}
        </div>
      )}
    </div>
  );
};

export default NavbarSearch;
