"use client";

import React from "react";
import { Search, SlidersHorizontal } from "lucide-react";
import { categorySortOptions } from "./../data/categoryPageData";

const CategoryToolbar = ({
  visibleCount,
  totalCount,
  defaultWeight,
  onChangeDefaultWeight,
  sortBy,
  onChangeSortBy,
  searchTerm,
  onChangeSearchTerm,
  inStockOnly,
  onToggleInStock,
  noSugarOnly,
  onToggleNoSugar,
  onOpenFilters,
  activeFilterCount = 0,
}) => {
  return (
    <div className="bg-white rounded-xl sm:rounded-2xl border border-[#ECE8DF] px-3 sm:px-4 py-2.5 sm:py-3 mb-3.5 sm:mb-5 flex flex-col gap-2.5 shadow-2xs font-jakarta">
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-3">
        {/* Left: Count + Quick Size Switcher */}
        <div className="flex items-center justify-between sm:justify-start flex-wrap gap-2 text-[10.5px] sm:text-[11px]">
          <span className="text-[#5C635A] font-medium">
            Showing{" "}
            <strong className="font-bold text-[#122911]">{visibleCount}</strong>{" "}
            of{" "}
            <strong className="font-bold text-[#122911]">{totalCount}</strong>{" "}
            <span className="hidden xs:inline sm:inline">Harvest Items</span>
          </span>

          <div className="flex items-center gap-1.5">
            <span className="hidden sm:inline text-[#D8D3C8]">|</span>

            <button
              type="button"
              onClick={() => onChangeDefaultWeight("250g")}
              className={`px-2 py-1 rounded-full sm:rounded-md text-[10px] sm:text-[10.5px] font-semibold transition-colors cursor-pointer ${
                defaultWeight === "250g"
                  ? "bg-[#122911] text-white"
                  : "bg-[#F5F3EE] text-[#4E544C] hover:bg-[#ECE9E0]"
              }`}
            >
              250g
            </button>

            <button
              type="button"
              onClick={() => onChangeDefaultWeight("500g")}
              className={`px-2 py-1 rounded-full sm:rounded-md text-[10px] sm:text-[10.5px] font-semibold transition-colors cursor-pointer ${
                defaultWeight === "500g"
                  ? "bg-[#122911] text-white"
                  : "bg-[#F5F3EE] text-[#4E544C] hover:bg-[#ECE9E0]"
              }`}
            >
              500g
            </button>
          </div>
        </div>

        {/* Right: Search + Sort By + Tablet Filter Trigger */}
        <div className="flex flex-wrap items-center justify-between sm:justify-end gap-2">
          <div className="relative flex-1 sm:flex-initial min-w-[180px]">
            <Search className="w-3.5 h-3.5 text-[#7A7E78] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              aria-label="Search harvest products"
              value={searchTerm}
              onChange={(e) => onChangeSearchTerm?.(e.target.value)}
              placeholder="Search fruits..."
              className="w-full sm:w-48 bg-[#FAF9F5] border border-[#E5E1D7] rounded-lg pl-8 pr-2.5 py-1.5 text-[11px] text-[#122911] placeholder-[#8A8F87] focus:outline-none focus:border-[#122911]"
            />
          </div>

          <button
            type="button"
            onClick={() => onToggleInStock?.()}
            className={`px-2.5 py-1.5 rounded-lg text-[10.5px] font-bold border transition-colors cursor-pointer ${
              inStockOnly
                ? "bg-[#EEF5EE] border-[#B9DEC0] text-[#1D4722]"
                : "bg-[#FAF9F5] border-[#E5E1D7] text-[#5C635A]"
            }`}
          >
            In Stock
          </button>

          <button
            type="button"
            onClick={() => onToggleNoSugar?.()}
            className={`px-2.5 py-1.5 rounded-lg text-[10.5px] font-bold border transition-colors cursor-pointer ${
              noSugarOnly
                ? "bg-[#EEF5EE] border-[#B9DEC0] text-[#1D4722]"
                : "bg-[#FAF9F5] border-[#E5E1D7] text-[#5C635A]"
            }`}
          >
            0% Sugar
          </button>

          <div className="flex items-center gap-1.5">
            <label
              htmlFor="category-sort"
              className="text-[10.5px] font-medium text-[#7A7E78]"
            >
              Sort:
            </label>
            <select
              id="category-sort"
              value={sortBy}
              onChange={(e) => onChangeSortBy(e.target.value)}
              className="bg-[#FAF9F5] border border-[#E5E1D7] rounded-lg px-2.5 py-1.5 text-[11px] font-bold text-[#122911] focus:outline-none focus:border-[#122911] cursor-pointer"
            >
              {categorySortOptions.map((opt) => (
                <option key={opt.value} value={opt.value}>
                  {opt.label}
                </option>
              ))}
            </select>
          </div>

          <button
            type="button"
            onClick={onOpenFilters}
            className="lg:hidden inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#122911] text-white text-[11px] font-bold cursor-pointer"
          >
            <SlidersHorizontal className="w-3.5 h-3.5" />
            <span>Filters{activeFilterCount > 0 ? ` (${activeFilterCount})` : ""}</span>
          </button>
        </div>
      </div>
    </div>
  );
};

export default CategoryToolbar;
