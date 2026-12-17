"use client";

import React from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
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
        <ul className="flex items-center gap-1.5 sm:gap-2.5 lg:gap-4 shrink-0">
          {dynamicItems.map((item) => {
            const isActive =
              item.href === "/"
                ? pathname === "/"
                : pathname === item.href ||
                  pathname.startsWith(`${item.href}/`);

            return (
              <li key={`${item.label}-${item.href}`} className="shrink-0">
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
