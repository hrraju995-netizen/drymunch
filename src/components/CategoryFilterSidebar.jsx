"use client";

import React from "react";
import { categoryFilterOptions } from "./../data/categoryPageData";

const CategoryFilterSidebar = ({
  selectedPackageSize,
  onSelectPackageSize,
  selectedFocus,
  onToggleFocus,
  maxPrice,
  maxCatalogPrice = 1500,
  onChangeMaxPrice,
  selectedRegions,
  onToggleRegion,
  onResetAll,
}) => {
  const { packageSizes, healthFocus, priceRange, regions, labBox } =
    categoryFilterOptions;
  const sliderMax = Math.max(priceRange.max, maxCatalogPrice);

  return (
    <aside className="h-fit lg:sticky lg:top-24 z-20 bg-white rounded-[18px] border border-[#E8E4DA] p-3.5 sm:p-4 shadow-2xs font-jakarta">
      {/* Header + Reset All */}
      <div className="flex items-center justify-between pb-3 mb-3.5 border-b border-[#EFECE4]">
        <div className="flex items-center gap-1.5">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="w-3.5 h-3.5 text-[#122911]"
            aria-hidden="true"
          >
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
          </svg>
          <h2 className="text-[11.5px] font-bold text-[#122911]">
            Refine Harvest
          </h2>
        </div>

        <button
          type="button"
          onClick={onResetAll}
          className="text-[10px] font-semibold text-[#6A6F68] hover:text-[#122911] underline underline-offset-2 cursor-pointer"
        >
          Reset All
        </button>
      </div>

      {/* Package Size */}
      <div className="mb-4">
        <p className="text-[10px] font-bold text-[#1A1D19] mb-2">
          Package Size
        </p>
        <div className="space-y-1.5">
          {packageSizes.map((pkg) => {
            const active = selectedPackageSize === pkg.id;
            return (
              <button
                key={pkg.id}
                type="button"
                onClick={() => onSelectPackageSize(active ? null : pkg.id)}
                className={`w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-left transition-all cursor-pointer ${
                  active
                    ? "bg-[#F3F8F3] border-[#122911] text-[#122911]"
                    : "bg-[#FAF9F5] border-[#ECE8DF] text-[#3B4039] hover:border-[#D5CFC2]"
                }`}
              >
                <span className="flex items-center gap-2 text-[10.5px] font-semibold min-w-0 truncate">
                  <span
                    className={`w-3.5 h-3.5 rounded-[4px] flex items-center justify-center text-[9px] font-bold shrink-0 ${
                      active
                        ? "bg-[#122911] text-white"
                        : "border border-[#C4BFB4] bg-white"
                    }`}
                  >
                    {active ? "✓" : ""}
                  </span>
                  <span className="truncate">{pkg.label}</span>
                </span>
                <span className="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-white border border-[#E6E2D8] text-[#5C635A] shrink-0">
                  {pkg.badge}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      {/* Health & Bioactive Focus */}
      <div className="mb-4 pt-3.5 border-t border-[#EFECE4]">
        <p className="text-[10px] font-bold text-[#1A1D19] mb-2">
          Health &amp; Bioactive Focus
        </p>
        <div className="space-y-2">
          {healthFocus.map((item) => {
            const checked = selectedFocus.includes(item.id);
            return (
              <label
                key={item.id}
                className="flex items-start gap-2 cursor-pointer group"
              >
                <input
                  type="checkbox"
                  checked={checked}
                  onChange={() => onToggleFocus(item.id)}
                  className="mt-0.5 w-3.5 h-3.5 rounded accent-[#122911] cursor-pointer shrink-0"
                />
                <span className="flex flex-col leading-tight min-w-0">
                  <span className="text-[10.5px] font-semibold text-[#1A1D19] group-hover:text-[#122911]">
                    {item.label}
                  </span>
                  <span className="text-[9px] text-[#7A7E78] mt-0.5">
                    {item.sub}
                  </span>
                </span>
              </label>
            );
          })}
        </div>
      </div>

      {/* Price Range */}
      <div className="mb-4 pt-3.5 border-t border-[#EFECE4]">
        <div className="flex items-center justify-between text-[10px] mb-1.5">
          <span className="font-bold text-[#1A1D19]">Price Range</span>
          <span className="font-bold text-[#8B5E2B]">
            ৳{priceRange.min} – ৳{maxPrice}
          </span>
        </div>

        <input
          type="range"
          aria-label="Maximum price filter"
          min={priceRange.min}
          max={sliderMax}
          step={priceRange.step}
          value={Math.min(maxPrice, sliderMax)}
          onChange={(e) => onChangeMaxPrice(Number(e.target.value))}
          className="w-full accent-[#122911] h-1.5 bg-[#EAE6DC] rounded-lg cursor-pointer"
        />

        <div className="flex items-center justify-between text-[9px] text-[#858A82] mt-1">
          <span>৳{priceRange.min}</span>
          <span>৳{sliderMax}</span>
        </div>
      </div>

      {/* Orchard Harvest Region */}
      <div className="mb-4 pt-3.5 border-t border-[#EFECE4]">
        <p className="text-[10px] font-bold text-[#1A1D19] mb-2">
          Orchard Harvest Region
        </p>
        <div className="space-y-2">
          {regions.map((region) => {
            const checked = selectedRegions.includes(region.id);
            return (
              <label
                key={region.id}
                className="flex items-start justify-between gap-2 cursor-pointer group"
              >
                <span className="flex items-start gap-2 min-w-0">
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => onToggleRegion(region.id)}
                    className="mt-0.5 w-3.5 h-3.5 rounded accent-[#122911] cursor-pointer shrink-0"
                  />
                  <span className="text-[10px] font-medium text-[#2B3029] leading-snug">
                    {region.label}
                  </span>
                </span>
                <span className="text-[8.5px] text-[#8A8F87] text-right shrink-0">
                  {region.sub}
                </span>
              </label>
            );
          })}
        </div>
      </div>

      {/* Lab-Tested Purity Dark Card */}
      <div
        className="rounded-xl p-3.5 text-white border border-[#1E4422]"
        style={{
          background: "linear-gradient(135deg, #09260D 0%, #103816 100%)",
        }}
      >
        <div className="flex items-center gap-1.5 text-[#F5A623] text-[10.5px] font-bold mb-1">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2.2"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="w-3.5 h-3.5 shrink-0"
            aria-hidden="true"
          >
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
            <path d="m9 12 2 2 4-4" />
          </svg>
          <span>{labBox.title}</span>
        </div>
        <p className="text-[9.5px] text-[#C8D6CA] leading-[1.5]">
          {labBox.description}
        </p>
      </div>
    </aside>
  );
};

export default CategoryFilterSidebar;