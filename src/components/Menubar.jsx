"use client";

import React, { Suspense, useEffect, useRef, useState } from "react";
import Link from "next/link";
import { usePathname, useSearchParams } from "next/navigation";
import { BadgeCheck, ChevronDown } from "lucide-react";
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
  if (!raw || raw === "#") return false;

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

function isExternalHref(href) {
  return /^https?:\/\//i.test(String(href || "").trim());
}

function MenubarLinks({ dynamicItems, pathname, searchParams }) {
  const navRef = useRef(null);
  const routeKey = `${pathname}?${searchParams?.toString() || ""}`;
  const [openState, setOpenState] = useState({ routeKey: "", idx: null });
  const openIdx = openState.routeKey === routeKey ? openState.idx : null;

  useEffect(() => {
    if (openIdx === null) return;
    const onKeyDown = (e) => {
      if (e.key === "Escape") {
        setOpenState({ routeKey: "", idx: null });
      }
    };
    const onMouseDown = (e) => {
      if (navRef.current && !navRef.current.contains(e.target)) {
        setOpenState({ routeKey: "", idx: null });
      }
    };
    window.addEventListener("keydown", onKeyDown);
    document.addEventListener("mousedown", onMouseDown);
    return () => {
      window.removeEventListener("keydown", onKeyDown);
      document.removeEventListener("mousedown", onMouseDown);
    };
  }, [openIdx]);

  return (
    <ul
      ref={navRef}
      className="flex items-center flex-wrap gap-1.5 sm:gap-2 lg:gap-3 shrink-0"
    >
      {dynamicItems.map((item, idx) => {
        const children = Array.isArray(item.children)
          ? item.children.filter((c) => c?.label && c?.href)
          : [];
        const hasChildren = children.length > 0;
        const isParentActive =
          isNavItemActive(item.href, pathname, searchParams) ||
          children.some((c) => isNavItemActive(c.href, pathname, searchParams));

        if (!hasChildren) {
          const isExt = isExternalHref(item.href);
          const linkClass = `inline-flex items-center justify-center px-3 lg:px-4 py-2 rounded-xl text-[13px] lg:text-[14px] leading-none whitespace-nowrap transition-all duration-200 ${
            isParentActive
              ? "bg-[#122911] text-white font-semibold shadow-xs"
              : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
          }`;

          return (
            <li key={`${item.label}-${item.href}-${idx}`} className="shrink-0">
              {isExt ? (
                <a
                  href={item.href}
                  target="_blank"
                  rel="noopener noreferrer"
                  className={linkClass}
                >
                  {item.label}
                </a>
              ) : (
                <Link href={item.href} className={linkClass}>
                  {item.label}
                </Link>
              )}
            </li>
          );
        }

        const isOpen = openIdx === idx;
        const isPlaceholderTrigger = String(item.href || "").trim() === "#";

        return (
          <li
            key={`${item.label}-${item.href}-${idx}`}
            className="relative shrink-0"
            onMouseEnter={() => setOpenState({ routeKey, idx })}
            onMouseLeave={() => setOpenState({ routeKey: "", idx: null })}
          >
            {isPlaceholderTrigger ? (
              <button
                type="button"
                aria-expanded={isOpen}
                aria-haspopup="true"
                onClick={() =>
                  setOpenState((prev) =>
                    prev.routeKey === routeKey && prev.idx === idx
                      ? { routeKey: "", idx: null }
                      : { routeKey, idx }
                  )
                }
                className={`inline-flex items-center gap-1.5 px-3 lg:px-4 py-2 rounded-xl text-[13px] lg:text-[14px] leading-none whitespace-nowrap transition-all duration-200 cursor-pointer ${
                  isParentActive
                    ? "bg-[#122911] text-white font-semibold shadow-xs"
                    : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
                }`}
              >
                <span>{item.label}</span>
                <ChevronDown
                  className={`w-3.5 h-3.5 transition-transform duration-200 ${
                    isOpen ? "rotate-180" : ""
                  }`}
                />
              </button>
            ) : (
              <div
                className={`inline-flex items-center rounded-xl transition-all duration-200 ${
                  isParentActive
                    ? "bg-[#122911] text-white font-semibold shadow-xs"
                    : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
                }`}
              >
                <Link
                  href={item.href}
                  onClick={() => setOpenState({ routeKey: "", idx: null })}
                  className="inline-flex items-center pl-3 lg:pl-4 pr-1 py-2 text-[13px] lg:text-[14px] leading-none whitespace-nowrap"
                >
                  {item.label}
                </Link>
                <button
                  type="button"
                  aria-label={`Toggle ${item.label} submenu`}
                  aria-expanded={isOpen}
                  aria-haspopup="true"
                  onClick={(e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    setOpenState((prev) =>
                      prev.routeKey === routeKey && prev.idx === idx
                        ? { routeKey: "", idx: null }
                        : { routeKey, idx }
                    );
                  }}
                  className="inline-flex items-center justify-center pl-1 pr-2.5 lg:pr-3 py-2 cursor-pointer"
                >
                  <ChevronDown
                    className={`w-3.5 h-3.5 transition-transform duration-200 ${
                      isOpen ? "rotate-180" : ""
                    }`}
                  />
                </button>
              </div>
            )}

            {isOpen && (
              <div className="absolute left-0 top-full pt-2 z-50 min-w-[220px]">
                <ul
                  role="menu"
                  className="bg-white rounded-2xl border border-[#E6E2D8] shadow-xl p-1.5 space-y-0.5"
                >
                  {children.map((child, cIdx) => {
                    const isChildActive = isNavItemActive(
                      child.href,
                      pathname,
                      searchParams
                    );
                    const childExt = isExternalHref(child.href);
                    const childClass = `block w-full text-left px-3.5 py-2.5 rounded-xl text-[13px] leading-snug whitespace-nowrap transition-colors ${
                      isChildActive
                        ? "bg-[#122911] text-white font-semibold"
                        : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
                    }`;

                    return (
                      <li key={`${child.label}-${child.href}-${cIdx}`} role="none">
                        {childExt ? (
                          <a
                            role="menuitem"
                            href={child.href}
                            target="_blank"
                            rel="noopener noreferrer"
                            onClick={() =>
                              setOpenState({ routeKey: "", idx: null })
                            }
                            className={childClass}
                          >
                            {child.label}
                          </a>
                        ) : (
                          <Link
                            role="menuitem"
                            href={child.href}
                            onClick={() =>
                              setOpenState({ routeKey: "", idx: null })
                            }
                            className={childClass}
                          >
                            {child.label}
                          </Link>
                        )}
                      </li>
                    );
                  })}
                </ul>
              </div>
            )}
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
      <div className="container px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3 overflow-visible">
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
