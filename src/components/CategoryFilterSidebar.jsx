"use client";

import React from "react";
import { categoryFilterOptions } from "./../data/categoryPageData";

const CategoryFilterSidebar = ({
  sidebarConfig = null,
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
  const sb = sidebarConfig || {};
  const packageEnabled = sb.package_enabled !== false;
  const focusEnabled = sb.focus_enabled !== false;
  const priceEnabled = sb.price_enabled !== false;
  const regionsEnabled = sb.regions_enabled !== false;
  const labEnabled = sb.lab_enabled !== false;

  const packageSizes =
    Array.isArray(sb.package_sizes) && sb.package_sizes.length > 0
      ? sb.package_sizes
      : categoryFilterOptions.packageSizes;
  const healthFocus =
    Array.isArray(sb.health_focus) && sb.health_focus.length > 0
      ? sb.health_focus
      : categoryFilterOptions.healthFocus;
  const regions =
    Array.isArray(sb.regions) && sb.regions.length > 0
      ? sb.regions
      : categoryFilterOptions.regions;

  const priceMin = Number.isFinite(Number(sb.price_min))
    ? Number(sb.price_min)
    : categoryFilterOptions.priceRange.min;
  const priceStep = Number.isFinite(Number(sb.price_step)) && Number(sb.price_step) > 0
    ? Number(sb.price_step)
    : categoryFilterOptions.priceRange.step;
  const sliderMax = Math.max(categoryFilterOptions.priceRange.max, maxCatalogPrice, priceMin + priceStep);

  const labTitle = sb.lab_title || categoryFilterOptions.labBox.title;
  const labDescription = sb.lab_description || categoryFilterOptions.labBox.description;

  return (
    <aside className="h-fit lg:sticky lg:top-36 z-20 bg-white rounded-2xl border border-[#E6E2D8] p-4 sm:p-5 shadow-2xs font-jakarta">
      {/* Header + Reset All */}
      <div className="flex items-center justify-between pb-3.5 mb-4 border-b border-[#EFECE4]">
        <div className="flex items-center gap-2 min-w-0">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2.1"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="w-4 h-4 text-[#122911] shrink-0"
            aria-hidden="true"
          >
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
          </svg>
          <h2 className="text-[13.5px] font-bold text-[#122911] truncate">
            {sb.title || "Refine Harvest"}
          </h2>
        </div>

        <button
          type="button"
          onClick={onResetAll}
          className="text-xs font-semibold text-[#646B61] hover:text-[#122911] underline underline-offset-2 cursor-pointer shrink-0"
        >
          {sb.reset_label || "Reset All"}
        </button>
      </div>

      {/* Package Size */}
      {packageEnabled && packageSizes.length > 0 && (
        <div className="mb-5">
          <p className="text-xs font-bold uppercase tracking-[0.05em] text-[#122911] mb-2.5">
            {sb.package_title || "Package Size"}
          </p>
          <div className="space-y-2">
            {packageSizes.map((pkg) => {
              const active = selectedPackageSize === pkg.id;
              return (
                <button
                  key={pkg.id}
                  type="button"
                  onClick={() => onSelectPackageSize(active ? null : pkg.id)}
                  className={`w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-left transition-all cursor-pointer ${
                    active
                      ? "bg-[#F3F8F3] border-[#122911] text-[#122911]"
                      : "bg-[#FAF9F5] border-[#ECE8DF] text-[#2F352E] hover:border-[#C8C2B4]"
                  }`}
                >
                  <span className="flex items-center gap-2.5 text-xs font-semibold min-w-0">
                    <span
                      className={`w-4 h-4 rounded-[5px] flex items-center justify-center text-[10px] font-bold shrink-0 ${
                        active
                          ? "bg-[#122911] text-white"
                          : "border border-[#B8B2A6] bg-white"
                      }`}
                    >
                      {active ? "✓" : ""}
                    </span>
                    <span className="truncate">{pkg.label}</span>
                  </span>
                  {pkg.badge && (
                    <span className="text-[11px] font-bold px-2 py-0.5 rounded-md bg-white border border-[#E2DDD2] text-[#4E544C] shrink-0">
                      {pkg.badge}
                    </span>
                  )}
                </button>
              );
            })}
          </div>
        </div>
      )}

      {/* Health & Bioactive Focus */}
      {focusEnabled && healthFocus.length > 0 && (
        <div className="mb-5 pt-4 border-t border-[#EFECE4]">
          <p className="text-xs font-bold uppercase tracking-[0.05em] text-[#122911] mb-3">
            {sb.focus_title || "Health & Bioactive Focus"}
          </p>
          <div className="space-y-3">
            {healthFocus.map((item) => {
              const checked = selectedFocus.includes(item.id);
              return (
                <label
                  key={item.id}
                  className="flex items-start gap-2.5 cursor-pointer group"
                >
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => onToggleFocus(item.id)}
                    className="mt-0.5 w-4 h-4 rounded accent-[#122911] cursor-pointer shrink-0"
                  />
                  <span className="flex flex-col leading-snug min-w-0">
                    <span className="text-[12.5px] font-semibold text-[#1A1D19] group-hover:text-[#122911] leading-snug">
                      {item.label}
                    </span>
                    {item.sub && (
                      <span className="text-[11px] text-[#646B61] mt-0.5 leading-snug">
                        {item.sub}
                      </span>
                    )}
                  </span>
                </label>
              );
            })}
          </div>
        </div>
      )}

      {/* Price Range */}
      {priceEnabled && (
        <div className="mb-5 pt-4 border-t border-[#EFECE4]">
          <div className="flex items-center justify-between gap-2 text-xs mb-2">
            <span className="font-bold uppercase tracking-[0.05em] text-[#122911]">
              {sb.price_title || "Price Range"}
            </span>
            <span className="font-bold text-[#8B5E2B] shrink-0">
              ৳{priceMin} – ৳{maxPrice}
            </span>
          </div>

          <input
            type="range"
            aria-label="Maximum price filter"
            min={priceMin}
            max={sliderMax}
            step={priceStep}
            value={Math.max(priceMin, Math.min(maxPrice, sliderMax))}
            onChange={(e) => onChangeMaxPrice(Number(e.target.value))}
            className="w-full accent-[#122911] h-1.5 bg-[#EAE6DC] rounded-lg cursor-pointer"
          />

          <div className="flex items-center justify-between text-[11px] font-medium text-[#646B61] mt-1.5">
            <span>৳{priceMin}</span>
            <span>৳{sliderMax}</span>
          </div>
        </div>
      )}

      {/* Orchard Harvest Region */}
      {regionsEnabled && regions.length > 0 && (
        <div className="mb-5 pt-4 border-t border-[#EFECE4]">
          <p className="text-xs font-bold uppercase tracking-[0.05em] text-[#122911] mb-3">
            {sb.regions_title || "Orchard Harvest Region"}
          </p>
          <div className="space-y-3">
            {regions.map((region) => {
              const checked = selectedRegions.includes(region.id);
              return (
                <label
                  key={region.id}
                  className="flex items-start gap-2.5 cursor-pointer group"
                >
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => onToggleRegion(region.id)}
                    className="mt-0.5 w-4 h-4 rounded accent-[#122911] cursor-pointer shrink-0"
                  />
                  <span className="flex flex-col leading-snug min-w-0">
                    <span className="text-[12.5px] font-semibold text-[#1A1D19] group-hover:text-[#122911] leading-snug">
                      {region.label}
                    </span>
                    {region.sub && (
                      <span className="text-[11px] text-[#646B61] mt-0.5 leading-snug">
                        {region.sub}
                      </span>
                    )}
                  </span>
                </label>
              );
            })}
          </div>
        </div>
      )}

      {/* Lab-Tested Purity Dark Card */}
      {labEnabled && (
        <div
          className="rounded-xl p-4 text-white border border-[#1E4422]"
          style={{
            background: "linear-gradient(135deg, #09260D 0%, #103816 100%)",
          }}
        >
          <div className="flex items-center gap-2 text-[#F5A623] text-xs font-bold mb-1.5">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2.2"
              strokeLinecap="round"
              strokeLinejoin="round"
              className="w-4 h-4 shrink-0"
              aria-hidden="true"
            >
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
              <path d="m9 12 2 2 4-4" />
            </svg>
            <span>{labTitle}</span>
          </div>
          <p className="text-[11.5px] text-[#D7E6D8] leading-[1.55]">
            {labDescription}
          </p>
        </div>
      )}
    </aside>
  );
};

export default CategoryFilterSidebar;
