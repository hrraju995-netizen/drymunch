"use client";

import React from "react";
import Link from "next/link";
import Image from "next/image";
import { usePathname } from "next/navigation";
import { useCart } from "@/context/CartContext";
import { useSiteConfig } from "@/context/SiteConfigContext";

import navIcon1 from "./../asset/icon/bottom-nav-1.png";
import navIcon2 from "./../asset/icon/bottom-nav-2.png";
import navIcon3 from "./../asset/icon/bottom-nav-3.png";
import navIcon4 from "./../asset/icon/bottom-nav-4.png";
import navIcon5 from "./../asset/icon/bottom-nav-5.png";

const bottomNavItems = [
  {
    id: "home",
    label: "Home",
    href: "/",
    icon: navIcon1,
  },
  {
    id: "products",
    label: "Products",
    href: "/category",
    icon: navIcon2,
  },
  {
    id: "nutrition",
    label: "Nutrition",
    href: "/nutrition-science",
    icon: navIcon3,
  },
  {
    id: "cart",
    label: "Cart",
    href: "/cart",
    icon: navIcon4,
    showBadge: true,
  },
  {
    id: "orders",
    label: "Orders",
    href: "/help-orders",
    icon: navIcon5,
  },
];

const BottomNav = () => {
  const pathname = usePathname();
  const { totalCount } = useCart();
  const { config } = useSiteConfig();
  const dynamicItems = Array.isArray(config?.header?.navbar?.bottom_nav)
    ? config.header.navbar.bottom_nav
    : [];
  const itemsToRender = bottomNavItems.map((base, idx) => {
    const ov = dynamicItems[idx];
    if (!ov) return base;
    return {
      ...base,
      label: ov.label || base.label,
      href: ov.href || base.href,
    };
  });

  return (
    <nav
      aria-label="Mobile Bottom Navigation"
      className="fixed bottom-0 inset-x-0 z-50 md:hidden bg-[#FAF9F5]/95 backdrop-blur-xs border-t border-[#E6E2D8] font-jakarta shadow-[0_-4px_16px_rgba(18,41,17,0.06)] pb-[env(safe-area-inset-bottom)]"
    >
      <div className="grid grid-cols-5 items-center h-16 px-1">
        {itemsToRender.map((item) => {
          const isActive =
            item.href === "/"
              ? pathname === "/"
              : pathname === item.href || pathname.startsWith(`${item.href}/`);

          return (
            <Link
              key={item.id}
              href={item.href}
              className="flex flex-col items-center justify-center gap-1 py-1.5 px-1 rounded-xl transition-colors"
            >
              <div className="relative flex items-center justify-center w-6 h-6">
                <Image
                  src={item.icon}
                  alt={item.label}
                  width={22}
                  height={22}
                  className={`w-5 h-5 object-contain transition-all duration-200 ${
                    isActive
                      ? "opacity-100 scale-105"
                      : "opacity-75 hover:opacity-100"
                  }`}
                />

                {item.showBadge && totalCount > 0 && (
                  <span className="absolute -top-1.5 -right-2.5 min-w-[16px] h-4 px-1 rounded-full bg-[#F5A623] text-white text-[9px] font-extrabold flex items-center justify-center leading-none shadow-2xs">
                    {totalCount}
                  </span>
                )}
              </div>

              <span
                className={`text-[10.5px] leading-none tracking-tight transition-colors ${
                  isActive
                    ? "font-bold text-[#122911]"
                    : "font-semibold text-[#3B4039]"
                }`}
              >
                {item.label}
              </span>
            </Link>
          );
        })}
      </div>
    </nav>
  );
};

export default BottomNav;