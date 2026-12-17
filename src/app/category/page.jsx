"use client";

import { Suspense, useEffect, useMemo, useState } from "react";
import { useSearchParams } from "next/navigation";
import {
  Search,
  SlidersHorizontal,
  X,
  Truck,
  Wallet,
  Droplets,
  Award,
  ShieldCheck,
  RotateCw,
} from "lucide-react";
import {
  categoryHeaderData,
  categoryProducts as fallbackCategoryProducts,
} from "@/data/categoryPageData";
import { apiFetch } from "@/lib/api";
import { useSiteConfig } from "@/context/SiteConfigContext";
import CategoryFilterSidebar from "@/components/CategoryFilterSidebar";
import CategoryToolbar from "@/components/CategoryToolbar";
import CategoryProductCard from "@/components/CategoryProductCard";
import CategoryMidBanner from "@/components/CategoryMidBanner";
import FaqSection from "@/components/FaqSection";

function getMaxProductPrice(products) {
  let highest = 1500;
  for (const item of products) {
    const variants = Object.values(item.variants || {});
    for (const v of variants) {
      if (Number(v?.price || 0) > highest) {
        highest = Number(v.price);
      }
    }
  }
  return Math.ceil(highest / 50) * 50;
}

function CategoryPageInner() {
  const searchParams = useSearchParams();
  const { config } = useSiteConfig();
  const dhakaFee = Number(config?.shipping?.dhaka_fee ?? 80);

  const [catalogProducts, setCatalogProducts] = useState(fallbackCategoryProducts);
  const [categories, setCategories] = useState([]);
  const [brands, setBrands] = useState([]);

  const urlKey = searchParams.toString();
  const [prevUrlKey, setPrevUrlKey] = useState(urlKey);

  const [selectedCategorySlug, setSelectedCategorySlug] = useState(
    () => searchParams.get("cat") || ""
  );
  const [selectedSubcategorySlug, setSelectedSubcategorySlug] = useState(
    () => searchParams.get("sub") || ""
  );
  const [selectedBrandSlug, setSelectedBrandSlug] = useState(
    () => searchParams.get("brand") || ""
  );
  const [searchTerm, setSearchTerm] = useState(
    () => searchParams.get("q") || ""
  );

  if (prevUrlKey !== urlKey) {
    setPrevUrlKey(urlKey);
    setSelectedCategorySlug(searchParams.get("cat") || "");
    setSelectedSubcategorySlug(searchParams.get("sub") || "");
    setSelectedBrandSlug(searchParams.get("brand") || "");
    setSearchTerm(searchParams.get("q") || "");
  }

  const maxCatalogPrice = useMemo(
    () => getMaxProductPrice(catalogProducts),
    [catalogProducts]
  );

  const [selectedPackageSize, setSelectedPackageSize] = useState(null);
  const [selectedFocus, setSelectedFocus] = useState([]);
  const [customMaxPrice, setCustomMaxPrice] = useState(null);
  const maxPrice = customMaxPrice ?? maxCatalogPrice;
  const [selectedRegions, setSelectedRegions] = useState([]);
  const [defaultWeight, setDefaultWeight] = useState("250g");
  const [sortBy, setSortBy] = useState("most-popular");
  const [activePill, setActivePill] = useState("all");
  const [inStockOnly, setInStockOnly] = useState(true);
  const [noSugarOnly, setNoSugarOnly] = useState(true);
  const [visibleLimit, setVisibleLimit] = useState(8);

  useEffect(() => {
    let active = true;
    Promise.all([
      apiFetch("/products").catch(() => null),
      apiFetch("/categories").catch(() => null),
      apiFetch("/brands").catch(() => null),
    ]).then(([prodData, catData, brandData]) => {
      if (!active) return;
      if (Array.isArray(prodData?.products) && prodData.products.length > 0) {
        setCatalogProducts(prodData.products);
      }
      if (Array.isArray(catData?.categories)) {
        setCategories(catData.categories);
      }
      if (Array.isArray(brandData?.brands)) {
        setBrands(brandData.brands);
      }
    });
    return () => {
      active = false;
    };
  }, []);

  const [mobileFilterOpen, setMobileFilterOpen] = useState(false);
  const [drawerMounted, setDrawerMounted] = useState(false);

  const openDrawer = () => {
    setDrawerMounted(true);
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        setMobileFilterOpen(true);
      });
    });
  };

  const closeDrawer = () => {
    setMobileFilterOpen(false);
  };

  useEffect(() => {
    if (mobileFilterOpen) return;
    const timer = setTimeout(() => {
      setDrawerMounted(false);
    }, 300);
    return () => clearTimeout(timer);
  }, [mobileFilterOpen]);

  useEffect(() => {
    if (!drawerMounted) return;
    const onKeyDown = (e) => {
      if (e.key === "Escape") closeDrawer();
    };
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, [drawerMounted]);

  const quickCategoryPills = useMemo(() => {
    const mangoCount = catalogProducts.filter((item) =>
      `${item.title} ${item.id}`.toLowerCase().includes("mango")
    ).length;
    const pineappleCount = catalogProducts.filter((item) =>
      `${item.title} ${item.id}`.toLowerCase().includes("pineapple")
    ).length;
    const chipCount = catalogProducts.filter((item) =>
      `${item.title} ${item.id} ${(item.metrics || []).join(" ")}`
        .toLowerCase()
        .match(/chip|crisp|strip/)
    ).length;

    return [
      { id: "all", label: "All Dried Fruits", count: catalogProducts.length },
      { id: "mango", label: "Dried Mangoes", count: mangoCount },
      { id: "pineapple", label: "Pineapples", count: pineappleCount },
      { id: "chips", label: "Fruit Chips", count: chipCount },
    ];
  }, [catalogProducts]);

  const pledgeItems = [
    {
      id: "next-day",
      title: "Next-Day Dhaka",
      sub: `Flat ৳${dhakaFee} Express`,
      icon: Truck,
    },
    {
      id: "cod-bkash",
      title: "COD & bKash",
      sub: "Zero extra fees",
      icon: Wallet,
    },
    {
      id: "zero-sugar",
      title: "0% Added Sugar",
      sub: "No artificial sulphur",
      icon: Droplets,
    },
    {
      id: "bsti",
      title: "BSTI Certified",
      sub: "Export Grade Batch",
      icon: Award,
    },
  ];

  const activeFilterCount =
    (selectedPackageSize ? 1 : 0) +
    (selectedCategorySlug ? 1 : 0) +
    (selectedSubcategorySlug ? 1 : 0) +
    (selectedBrandSlug ? 1 : 0) +
    selectedFocus.length +
    selectedRegions.length +
    (maxPrice < maxCatalogPrice ? 1 : 0);

  const handleToggleFocus = (focusId) => {
    setSelectedFocus((prev) =>
      prev.includes(focusId)
        ? prev.filter((id) => id !== focusId)
        : [...prev, focusId]
    );
  };

  const handleToggleRegion = (regionId) => {
    setSelectedRegions((prev) =>
      prev.includes(regionId)
        ? prev.filter((id) => id !== regionId)
        : [...prev, regionId]
    );
  };

  const handleResetAll = () => {
    setSelectedCategorySlug("");
    setSelectedSubcategorySlug("");
    setSelectedBrandSlug("");
    setSelectedPackageSize(null);
    setSelectedFocus([]);
    setCustomMaxPrice(null);
    setSelectedRegions([]);
    setDefaultWeight("250g");
    setSortBy("most-popular");
    setSearchTerm("");
    setActivePill("all");
    setInStockOnly(false);
    setNoSugarOnly(false);
    setVisibleLimit(8);
  };

  const filteredProducts = useMemo(() => {
    const activeWeightKey = selectedPackageSize || defaultWeight;
    const q = searchTerm.trim().toLowerCase();

    const getVariantPrice = (item) => {
      const firstKey = Object.keys(item.variants || {})[0];
      return (
        item.variants?.[activeWeightKey]?.price ??
        item.variants?.["250g"]?.price ??
        (firstKey ? item.variants[firstKey]?.price : 0) ??
        0
      );
    };

    const list = catalogProducts.filter((item) => {
      if (q) {
        const hay = `${item.title || ""} ${item.fullDescription || ""} ${
          item.locationPill || ""
        }`.toLowerCase();
        if (!hay.includes(q)) return false;
      }

      if (activePill === "mango") {
        if (!`${item.title} ${item.id}`.toLowerCase().includes("mango"))
          return false;
      } else if (activePill === "pineapple") {
        if (!`${item.title} ${item.id}`.toLowerCase().includes("pineapple"))
          return false;
      } else if (activePill === "chips") {
        if (
          !`${item.title} ${item.id} ${(item.metrics || []).join(" ")}`
            .toLowerCase()
            .match(/chip|crisp|strip/)
        ) {
          return false;
        }
      }

      if (
        selectedCategorySlug &&
        item.category?.slug !== selectedCategorySlug &&
        item.subcategory?.slug !== selectedCategorySlug
      ) {
        return false;
      }

      if (
        selectedSubcategorySlug &&
        item.subcategory?.slug !== selectedSubcategorySlug
      ) {
        return false;
      }

      if (selectedBrandSlug && item.brand?.slug !== selectedBrandSlug) {
        return false;
      }

      if (selectedPackageSize && !item.variants?.[selectedPackageSize]) {
        return false;
      }

      if (inStockOnly && item.outOfStock) return false;
      if (noSugarOnly && item.hasAddedSugar) return false;

      const priceForCheck = getVariantPrice(item);
      if (priceForCheck > maxPrice) return false;

      if (
        selectedFocus.length > 0 &&
        !selectedFocus.some((f) => item.focusIds?.includes(f))
      ) {
        return false;
      }

      if (
        selectedRegions.length > 0 &&
        !selectedRegions.includes(item.regionId)
      ) {
        return false;
      }

      return true;
    });

    const sorted = [...list];
    if (sortBy === "price-low-high") {
      sorted.sort((a, b) => getVariantPrice(a) - getVariantPrice(b));
    } else if (sortBy === "price-high-low") {
      sorted.sort((a, b) => getVariantPrice(b) - getVariantPrice(a));
    } else if (sortBy === "name-az") {
      sorted.sort((a, b) => a.title.localeCompare(b.title));
    } else {
      sorted.sort((a, b) => (a.popularityIndex ?? 0) - (b.popularityIndex ?? 0));
    }

    return sorted;
  }, [
    catalogProducts,
    selectedCategorySlug,
    selectedSubcategorySlug,
    selectedBrandSlug,
    selectedPackageSize,
    defaultWeight,
    selectedFocus,
    maxPrice,
    selectedRegions,
    sortBy,
    searchTerm,
    activePill,
    inStockOnly,
    noSugarOnly,
  ]);

  const displayedProducts = filteredProducts.slice(0, visibleLimit);
  const firstHalf = displayedProducts.slice(0, 4);
  const secondHalf = displayedProducts.slice(4);

  return (
    <section className="w-full bg-[#FAF9F5] font-jakarta py-5 sm:py-12 border-b border-[#EFECE6] overflow-x-clip">
      <div className="container px-3.5 sm:px-6 lg:px-8">
        {/* Mobile Header & Quick Controls (< sm) */}
        <div className="block sm:hidden mb-4">
          <div className="flex items-start justify-between gap-2 mb-3">
            <div className="min-w-0">
              <div className="flex items-center gap-1.5">
                <h1 className="font-playfair text-[22px] font-bold text-[#122911] leading-tight tracking-tight truncate">
                  Dry Fruits &amp; Superfoods
                </h1>
                <span className="w-2 h-2 rounded-full bg-[#F5A623] shrink-0" />
              </div>
              <p className="text-[10.5px] text-[#5C635A] mt-0.5 leading-snug">
                100% Vacuum-Dried &amp; Pure{" "}
                <span className="mx-1 text-[#A0A59E]">•</span>
                <strong className="font-bold text-[#122911]">
                  {catalogProducts.length} Artisanal Items
                </strong>
              </p>
            </div>

            <span className="px-2.5 py-1 rounded-lg bg-[#FDF1DC] border border-[#F3DFB8] text-[#8B5E2B] text-[9px] font-extrabold uppercase leading-tight text-center shrink-0">
              BATCH
              <span className="block">{new Date().getFullYear()}</span>
            </span>
          </div>

          {/* Search Input + Right Filter Trigger Button */}
          <div className="flex items-center gap-2 mb-3">
            <div className="relative flex-1 min-w-0">
              <Search className="w-3.5 h-3.5 text-[#7A7E78] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                aria-label="Search dried fruits"
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                placeholder="Search dried mango, pineapple, papaya..."
                className="w-full h-9 pl-8 pr-3 rounded-xl bg-white border border-[#E6E2D8] text-[11px] text-[#122911] placeholder-[#8A8F87] focus:outline-none focus:border-[#122911]"
              />
            </div>

            <button
              type="button"
              onClick={openDrawer}
              aria-label="Open filters"
              className="h-9 px-3 rounded-xl bg-white border border-[#E6E2D8] text-[#122911] inline-flex items-center gap-1.5 shrink-0 shadow-2xs cursor-pointer"
            >
              <SlidersHorizontal className="w-3.5 h-3.5 text-[#122911]" />
              {activeFilterCount > 0 && (
                <span className="w-4 h-4 rounded-md bg-[#122911] text-white text-[9.5px] font-extrabold flex items-center justify-center">
                  {activeFilterCount}
                </span>
              )}
            </button>
          </div>

          {/* Horizontal Category Pills */}
          <div className="flex items-center gap-2 overflow-x-auto pb-1.5 no-scrollbar mb-2">
            {quickCategoryPills.map((pill) => {
              const isSel = activePill === pill.id;
              return (
                <button
                  key={pill.id}
                  type="button"
                  onClick={() => setActivePill(pill.id)}
                  className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[10.5px] font-bold whitespace-nowrap shrink-0 transition-colors cursor-pointer ${
                    isSel
                      ? "bg-[#122911] text-white"
                      : "bg-white border border-[#E6E2D8] text-[#3B4039]"
                  }`}
                >
                  <span>{pill.label}</span>
                  <span
                    className={`px-1.5 py-0.2 rounded-full text-[9px] ${
                      isSel
                        ? "bg-white/15 text-white"
                        : "bg-[#F3F2EE] text-[#6A6F68]"
                    }`}
                  >
                    {pill.count}
                  </span>
                </button>
              );
            })}
          </div>

          {/* Status Toggles + Sort Dropdown Row */}
          <div className="flex items-center justify-between gap-2 overflow-x-auto pb-1 no-scrollbar">
            <div className="flex items-center gap-1.5 shrink-0">
              <button
                type="button"
                onClick={() => setInStockOnly((prev) => !prev)}
                className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border transition-colors cursor-pointer ${
                  inStockOnly
                    ? "bg-white border-[#D6D0C2] text-[#122911]"
                    : "bg-[#FAF9F5] border-[#EAE6DC] text-[#7A7E78]"
                }`}
              >
                <span className="w-1.5 h-1.5 rounded-full bg-[#2E7D32]" />
                <span>In Stock</span>
              </button>

              <button
                type="button"
                onClick={() => setNoSugarOnly((prev) => !prev)}
                className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border transition-colors cursor-pointer ${
                  noSugarOnly
                    ? "bg-[#E6F4E7] border-[#B9DEC0] text-[#1D4722]"
                    : "bg-white border-[#E6E2D8] text-[#5C635A]"
                }`}
              >
                <span>✓</span>
                <span>No Sugar Added</span>
              </button>
            </div>

            <select
              aria-label="Sort products"
              value={sortBy}
              onChange={(e) => setSortBy(e.target.value)}
              className="bg-transparent text-[10.5px] font-bold text-[#122911] focus:outline-none shrink-0 cursor-pointer"
            >
              <option value="most-popular">Best Selling</option>
              <option value="price-low-high">Price: Low to High</option>
              <option value="price-high-low">Price: High to Low</option>
              <option value="name-az">Name: A–Z</option>
            </select>
          </div>
        </div>

        {/* Tablet & Desktop Header + Certification Badges (sm+) */}
        <div className="hidden sm:flex flex-col lg:flex-row lg:items-start justify-between gap-5 mb-8">
          <div className="max-w-[660px]">
            <h1 className="font-playfair text-3xl sm:text-4xl lg:text-[42px] font-bold text-[#122911] leading-tight tracking-tight mb-2">
              {categoryHeaderData.eyebrow}
            </h1>
            <p className="text-xs sm:text-[13.5px] text-[#5C635A] leading-[1.65]">
              {categoryHeaderData.description}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 shrink-0">
            {categoryHeaderData.badges.map((badge) => (
              <div
                key={badge.id}
                className="flex items-center gap-2.5 bg-white border border-[#ECE8DF] rounded-xl px-3.5 py-2 shadow-2xs"
              >
                <span
                  className={`w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold ${
                    badge.tone === "amber"
                      ? "bg-[#FDF3DC] text-[#B67A28]"
                      : "bg-[#E9F5EA] text-[#2E7D32]"
                  }`}
                >
                  ✓
                </span>
                <div className="flex flex-col leading-tight">
                  <span className="text-[11px] font-bold text-[#122911]">
                    {badge.title}
                  </span>
                  <span className="text-[9.5px] text-[#7A7E78]">
                    {badge.subtitle}
                  </span>
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* Dynamic Categories, Sub-Categories & Brands Bar (populated from Admin CRUD) */}
        {(categories.length > 0 || brands.length > 0) && (
          <div className="mb-5 flex flex-wrap items-center gap-2 bg-white border border-[#ECE8DF] rounded-2xl px-4 py-3 shadow-2xs">
            <button
              type="button"
              onClick={() => {
                setSelectedCategorySlug("");
                setSelectedSubcategorySlug("");
              }}
              className={`px-3 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer ${
                !selectedCategorySlug && !selectedSubcategorySlug
                  ? "bg-[#122911] text-white"
                  : "bg-[#FAF9F5] border border-[#E6E2D8] text-[#3B4039]"
              }`}
            >
              All Categories
            </button>
            {categories.map((cat) => (
              <button
                key={cat.id}
                type="button"
                onClick={() => {
                  setSelectedCategorySlug(
                    cat.slug === selectedCategorySlug ? "" : cat.slug
                  );
                  setSelectedSubcategorySlug("");
                }}
                className={`px-3 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer ${
                  selectedCategorySlug === cat.slug
                    ? "bg-[#122911] text-white"
                    : "bg-[#FAF9F5] border border-[#E6E2D8] text-[#3B4039] hover:border-[#122911]"
                }`}
              >
                {cat.name}
              </button>
            ))}

            {categories
              .filter(
                (c) => !selectedCategorySlug || c.slug === selectedCategorySlug
              )
              .flatMap((c) => c.children || [])
              .map((sub) => (
                <button
                  key={sub.id}
                  type="button"
                  onClick={() =>
                    setSelectedSubcategorySlug(
                      sub.slug === selectedSubcategorySlug ? "" : sub.slug
                    )
                  }
                  className={`px-2.5 py-1 rounded-full text-[11px] font-semibold transition-colors cursor-pointer ${
                    selectedSubcategorySlug === sub.slug
                      ? "bg-[#8B5E2B] text-white"
                      : "bg-[#FDF6EB] border border-[#EFE2CE] text-[#8B5E2B]"
                  }`}
                >
                  ↳ {sub.name}
                </button>
              ))}

            {brands.length > 0 && (
              <select
                aria-label="Filter by brand"
                value={selectedBrandSlug}
                onChange={(e) => setSelectedBrandSlug(e.target.value)}
                className="ml-auto rounded-xl border border-[#DCD7CC] bg-[#FAF9F5] px-3 py-1.5 text-xs font-bold text-[#122911] focus:outline-none cursor-pointer"
              >
                <option value="">All Brands ({brands.length})</option>
                {brands.map((b) => (
                  <option key={b.id} value={b.slug}>
                    {b.name}
                  </option>
                ))}
              </select>
            )}
          </div>
        )}

        {/* Desktop & Tablet Toolbar (sm+) */}
        <div className="hidden sm:block">
          <CategoryToolbar
            visibleCount={displayedProducts.length}
            totalCount={filteredProducts.length}
            defaultWeight={defaultWeight}
            onChangeDefaultWeight={setDefaultWeight}
            sortBy={sortBy}
            onChangeSortBy={setSortBy}
            searchTerm={searchTerm}
            onChangeSearchTerm={setSearchTerm}
            inStockOnly={inStockOnly}
            onToggleInStock={() => setInStockOnly((prev) => !prev)}
            noSugarOnly={noSugarOnly}
            onToggleNoSugar={() => setNoSugarOnly((prev) => !prev)}
            onOpenFilters={openDrawer}
            activeFilterCount={activeFilterCount}
          />
        </div>

        {/* Main 2-Column Layout: Left Sidebar (3 cols) + Right Grid (9 cols) */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-stretch">
          <div className="hidden lg:block lg:col-span-3 relative">
            <CategoryFilterSidebar
              selectedPackageSize={selectedPackageSize}
              onSelectPackageSize={setSelectedPackageSize}
              selectedFocus={selectedFocus}
              onToggleFocus={handleToggleFocus}
              maxPrice={maxPrice}
              maxCatalogPrice={maxCatalogPrice}
              onChangeMaxPrice={setCustomMaxPrice}
              selectedRegions={selectedRegions}
              onToggleRegion={handleToggleRegion}
              onResetAll={handleResetAll}
            />
          </div>

          <div className="lg:col-span-9 min-w-0">
            {filteredProducts.length === 0 ? (
              <div className="bg-white rounded-2xl border border-[#ECE8DF] p-7 sm:p-10 text-center">
                <p className="font-playfair text-lg sm:text-xl font-bold text-[#122911] mb-2">
                  No fruits match your selected filter
                </p>
                <p className="text-xs text-[#6A6F68] mb-4">
                  Try increasing the price range or resetting filters to view all
                  signature harvests.
                </p>
                <button
                  type="button"
                  onClick={handleResetAll}
                  className="px-4 py-2 rounded-xl bg-[#122911] text-white text-xs font-semibold cursor-pointer"
                >
                  Reset All Filters
                </button>
              </div>
            ) : (
              <>
                {/* First Row / Group */}
                <div className="grid grid-cols-2 gap-3 sm:gap-5 items-stretch">
                  {firstHalf.map((product) => (
                    <CategoryProductCard
                      key={product.id}
                      product={product}
                      globalWeight={selectedPackageSize || defaultWeight}
                    />
                  ))}
                </div>

                {/* Mid-Page Advantage Banner */}
                {displayedProducts.length > 0 && <CategoryMidBanner />}

                {/* Remaining Cards */}
                {secondHalf.length > 0 && (
                  <div className="grid grid-cols-2 gap-3 sm:gap-5 items-stretch">
                    {secondHalf.map((product) => (
                      <CategoryProductCard
                        key={product.id}
                        product={product}
                        globalWeight={selectedPackageSize || defaultWeight}
                      />
                    ))}
                  </div>
                )}

                {/* Progress & Load More (All viewports) */}
                <div className="mt-6 text-center">
                  <p className="text-[10.5px] sm:text-xs text-[#5C635A] mb-2">
                    Showing{" "}
                    <strong className="font-bold text-[#122911]">
                      {displayedProducts.length}
                    </strong>{" "}
                    of{" "}
                    <strong className="font-bold text-[#122911]">
                      {filteredProducts.length}
                    </strong>{" "}
                    products
                  </p>
                  <div className="w-36 h-1 mx-auto rounded-full bg-[#E5E1D7] overflow-hidden mb-3.5">
                    <div
                      className="h-full bg-[#122911] rounded-full transition-all duration-300"
                      style={{
                        width: `${Math.min(
                          100,
                          Math.round(
                            (displayedProducts.length /
                              Math.max(1, filteredProducts.length)) *
                              100
                          )
                        )}%`,
                      }}
                    />
                  </div>

                  {displayedProducts.length < filteredProducts.length && (
                    <button
                      type="button"
                      onClick={() => setVisibleLimit((prev) => prev + 8)}
                      className="w-full sm:w-auto sm:min-w-[260px] py-3 px-6 rounded-xl bg-[#F3F2EE] hover:bg-[#EAE8E1] border border-[#E2DDD2] text-[#122911] text-xs font-bold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
                    >
                      <RotateCw className="w-3.5 h-3.5" />
                      <span>Load More Harvest Items</span>
                    </button>
                  )}
                </div>

                {/* Mobile Harvest Pledge Card (< sm) */}
                <div className="block sm:hidden mt-5 rounded-2xl bg-white border border-[#ECE8DF] p-3.5 shadow-2xs">
                  <div className="flex items-start gap-2.5 mb-3">
                    <div className="w-8 h-8 rounded-full bg-[#EEF5EE] text-[#1D4722] flex items-center justify-center shrink-0">
                      <ShieldCheck className="w-4 h-4" />
                    </div>
                    <div className="min-w-0">
                      <h3 className="text-xs font-bold text-[#122911] leading-snug">
                        The Dry Munch Harvest Pledge
                      </h3>
                      <p className="text-[9.5px] text-[#6A6F68] leading-snug mt-0.5">
                        Direct farm sourcing from Chapainawabganj, Rajshahi
                        &amp; Bandarban
                      </p>
                    </div>
                  </div>

                  <div className="grid grid-cols-2 gap-2">
                    {pledgeItems.map((item) => {
                      const IconComponent = item.icon;
                      return (
                        <div
                          key={item.id}
                          className="rounded-xl bg-[#FAF9F5] border border-[#EFECE4] p-2.5 flex items-start gap-2 min-w-0"
                        >
                          <IconComponent className="w-3.5 h-3.5 text-[#8B5E2B] shrink-0 mt-0.5" />
                          <div className="min-w-0 leading-tight">
                            <p className="text-[10px] font-bold text-[#122911] truncate">
                              {item.title}
                            </p>
                            <p className="text-[8.5px] text-[#7A7E78] truncate mt-0.5">
                              {item.sub}
                            </p>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>
              </>
            )}
          </div>
        </div>
      </div>

      {/* Right-to-Left Smooth Slide Drawer (< lg) */}
      {drawerMounted && (
        <div
          className="fixed inset-0 z-[80] lg:hidden flex justify-end"
          role="dialog"
          aria-modal="true"
          aria-label="Filter Harvest Products"
        >
          {/* Backdrop */}
          <div
            onClick={closeDrawer}
            className={`fixed inset-0 bg-black/50 transition-opacity duration-300 ease-out ${
              mobileFilterOpen ? "opacity-100" : "opacity-0"
            }`}
          />

          {/* Drawer Panel Sliding from Right to Left */}
          <div
            className={`relative z-10 w-[86%] max-w-sm bg-[#FAF9F5] h-full overflow-y-auto p-3.5 shadow-2xl border-l border-[#E6E2D8] transform transition-transform duration-300 ease-out ${
              mobileFilterOpen ? "translate-x-0" : "translate-x-full"
            }`}
          >
            <div className="flex items-center justify-between mb-3 pb-2 border-b border-[#E6E2D8]">
              <span className="text-xs font-bold text-[#122911]">
                Filter &amp; Refine
              </span>
              <button
                type="button"
                onClick={closeDrawer}
                aria-label="Close filter drawer"
                className="w-7 h-7 rounded-full bg-white border border-[#E2DDD2] flex items-center justify-center text-[#122911] cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <CategoryFilterSidebar
              selectedPackageSize={selectedPackageSize}
              onSelectPackageSize={setSelectedPackageSize}
              selectedFocus={selectedFocus}
              onToggleFocus={handleToggleFocus}
              maxPrice={maxPrice}
              maxCatalogPrice={maxCatalogPrice}
              onChangeMaxPrice={setCustomMaxPrice}
              selectedRegions={selectedRegions}
              onToggleRegion={handleToggleRegion}
              onResetAll={handleResetAll}
            />

            <button
              type="button"
              onClick={closeDrawer}
              className="w-full mt-3 py-2.5 rounded-xl bg-[#122911] text-white text-xs font-bold cursor-pointer"
            >
              Show {filteredProducts.length} Results
            </button>
          </div>
        </div>
      )}

      <div className="mt-8 sm:mt-12">
        <FaqSection />
      </div>
    </section>
  );
}

export default function CategoryPage() {
  return (
    <Suspense fallback={<div className="min-h-[60vh] bg-[#FAF9F5]" />}>
      <CategoryPageInner />
    </Suspense>
  );
}
