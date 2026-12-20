"use client";

import React, { Suspense } from "react";
import Link from "next/link";
import { usePathname, useSearchParams } from "next/navigation";
import { BadgeCheck } from "lucide-react";
import { useSiteConfig } from "../context/SiteConfigContext";

export const navItems = [
  { label: "Home", href: "/" },
  { label: "All Fruits / Category", href: "/category" },
  { label: "Nutrition Science", href: "/nutrition-science" },
  { label: "Freeze-Dry Tech", href: "/freeze-dry-tech" },
  { label: "Our Story", href: "/our-story" },
  { label: "Contact", href: "/contact" },
];

export function isNavItemActive(itemHref, pathname, searchParams) {
  const raw = String(itemHref || "").trim();
  if (!raw) return false;

  const qIdx = raw.indexOf("?");
  const itemPath = qIdx >= 0 ? raw.slice(0, qIdx) : raw;
  const itemQuery = qIdx >= 0 ? raw.slice(qIdx + 1) : "";

  if (itemQuery) {
    if (pathname !== itemPath || !searchParams) return false;
    const expected = new URLSearchParams(itemQuery);
    for (const [key, val] of expected.entries()) {
      if (key === "cat" || key === "category") {
        const actualCat =
          searchParams.get("cat") || searchParams.get("category") || "";
        const actualSub =
          searchParams.get("sub") || searchParams.get("subcategory") || "";
        if (actualCat !== val || actualSub) return false;
      } else if (key === "sub" || key === "subcategory") {
        const actualSub =
          searchParams.get("sub") || searchParams.get("subcategory") || "";
        if (actualSub !== val) return false;
      } else if (searchParams.get(key) !== val) {
        return false;
      }
    }
    return true;
  }

  if (itemPath === "/") {
    return pathname === "/";
  }

  if (itemPath === "/category") {
    const activeCat =
      searchParams?.get("cat") || searchParams?.get("category") || "";
    const activeSub =
      searchParams?.get("sub") || searchParams?.get("subcategory") || "";
    return (
      (pathname === "/category" && !activeCat && !activeSub) ||
      pathname.startsWith("/category/")
    );
  }

  return pathname === itemPath || pathname.startsWith(`${itemPath}/`);
}

function MenubarLinks({ dynamicItems, pathname, searchParams }) {
  return (
    <ul className="flex items-center gap-1.5 sm:gap-2.5 lg:gap-4 shrink-0">
      {dynamicItems.map((item, idx) => {
        const isActive = isNavItemActive(item.href, pathname, searchParams);

        return (
          <li key={`${item.label}-${item.href}-${idx}`} className="shrink-0">
            <Link
              href={item.href}
              className={`inline-flex items-center justify-center px-3 lg:px-4 py-2 rounded-xl text-[13px] lg:text-[14px] leading-none whitespace-nowrap transition-all duration-200 ${
                isActive
                  ? "bg-[#122911] text-white font-semibold shadow-xs"
                  : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
              }`}
            >
              {item.label}
            </Link>
          </li>
        );
      })}
    </ul>
  );
}

function MenubarLinksWithSearchParams({ dynamicItems, pathname }) {
  const searchParams = useSearchParams();
  return (
    <MenubarLinks
      dynamicItems={dynamicItems}
      pathname={pathname}
      searchParams={searchParams}
    />
  );
}

const Menubar = () => {
  const pathname = usePathname();
  const { config } = useSiteConfig();
  const navbarCfg = config?.header?.navbar || {};
  const dynamicItems =
    Array.isArray(navbarCfg.nav_items) && navbarCfg.nav_items.length > 0
      ? navbarCfg.nav_items
      : navItems;
  const guaranteeBadge =
    navbarCfg.guarantee_badge || "100% Preservative Free Guarantee";

  return (
    <div className="w-full bg-white border-b border-[#EFECE6] font-jakarta">
      <div className="container px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3 overflow-x-auto no-scrollbar">
        {/* Left: Navigation Links */}
        <Suspense
          fallback={
            <MenubarLinks
              dynamicItems={dynamicItems}
              pathname={pathname}
              searchParams={null}
            />
          }
        >
          <MenubarLinksWithSearchParams
            dynamicItems={dynamicItems}
            pathname={pathname}
          />
        </Suspense>

        {/* Right: Guarantee Badge */}
        <div className="hidden xl:flex items-center gap-2 shrink-0 text-[#8A5A1E] text-[14px] font-medium">
          <BadgeCheck className="w-5 h-5 stroke-[2] shrink-0" />
          <span>{guaranteeBadge}</span>
        </div>
      </div>
    </div>
  );
};

export default Menubar;
