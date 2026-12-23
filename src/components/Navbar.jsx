"use client";

import React, { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import {
  Search,
  Headphones,
  ShoppingBag,
  User,
  Menu,
  X,
  HelpCircle,
  LogOut,
  Package,
  ChevronDown,
} from "lucide-react";
import mainLogo from "./../../public/mainLogo.png";
import { useCart } from "@/context/CartContext";
import { useAuth } from "@/context/AuthContext";
import { useSiteConfig } from "@/context/SiteConfigContext";
import Menubar, { isNavItemActive, navItems } from "@/components/Menubar";
import TopCartDrawer from "@/components/TopCartDrawer";
import NavbarSearch from "@/components/NavbarSearch";

function MobileDrawerNavLinks({ dynamicNavItems, pathname, searchParams, onNavigate }) {
  const [expandedMap, setExpandedMap] = useState({});

  const toggleGroup = (idx, currentlyExpanded) => {
    setExpandedMap((prev) => ({ ...prev, [idx]: !currentlyExpanded }));
  };

  return (
    <ul className="space-y-1.5">
      {dynamicNavItems.map((item, idx) => {
        const children = Array.isArray(item.children)
          ? item.children.filter((c) => c?.label && c?.href)
          : [];
        const hasChildren = children.length > 0;
        const hasActiveChild = children.some((c) =>
          isNavItemActive(c.href, pathname, searchParams)
        );
        const isActive =
          isNavItemActive(item.href, pathname, searchParams) || hasActiveChild;

        if (!hasChildren) {
          return (
            <li key={`${item.href}-${idx}`}>
              <Link
                href={item.href}
                onClick={onNavigate}
                className={`block px-4 py-2.5 rounded-xl text-sm transition-colors ${
                  isActive
                    ? "bg-[#122911] text-white font-semibold"
                    : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
                }`}
              >
                {item.label}
              </Link>
            </li>
          );
        }

        const isExpanded =
          Object.prototype.hasOwnProperty.call(expandedMap, idx)
            ? expandedMap[idx]
            : hasActiveChild;
        const isPlaceholder = String(item.href || "").trim() === "#";

        return (
          <li key={`${item.href}-${idx}`}>
            <div
              className={`flex items-center justify-between rounded-xl transition-colors ${
                isActive
                  ? "bg-[#122911] text-white font-semibold"
                  : "text-[#1E221D] hover:bg-[#F3F2EE] font-medium"
              }`}
            >
              {isPlaceholder ? (
                <button
                  type="button"
                  onClick={() => toggleGroup(idx, isExpanded)}
                  aria-expanded={isExpanded}
                  className="flex-1 text-left px-4 py-2.5 text-sm cursor-pointer"
                >
                  {item.label}
                </button>
              ) : (
                <Link
                  href={item.href}
                  onClick={onNavigate}
                  className="flex-1 px-4 py-2.5 text-sm"
                >
                  {item.label}
                </Link>
              )}
              <button
                type="button"
                aria-label={`Toggle ${item.label} submenu`}
                aria-expanded={isExpanded}
                onClick={() => toggleGroup(idx, isExpanded)}
                className="px-3 py-2.5 cursor-pointer shrink-0"
              >
                <ChevronDown
                  className={`w-4 h-4 transition-transform duration-200 ${
                    isExpanded ? "rotate-180" : ""
                  }`}
                />
              </button>
            </div>

            {isExpanded && (
              <ul className="ml-3 pl-3 mt-1 space-y-1 border-l-2 border-[#E5A93D]/60">
                {children.map((child, cIdx) => {
                  const childActive = isNavItemActive(
                    child.href,
                    pathname,
                    searchParams
                  );
                  return (
                    <li key={`${child.href}-${cIdx}`}>
                      <Link
                        href={child.href}
                        onClick={onNavigate}
                        className={`block px-3 py-2 rounded-lg text-[13px] transition-colors ${
                          childActive
                            ? "bg-[#122911] text-white font-semibold"
                            : "text-[#3B4039] hover:bg-[#F3F2EE] font-medium"
                        }`}
                      >
                        {child.label}
                      </Link>
                    </li>
                  );
                })}
              </ul>
            )}
          </li>
        );
      })}
    </ul>
  );
}

function MobileDrawerNavLinksWithSearchParams({ dynamicNavItems, pathname, onNavigate }) {
  const searchParams = useSearchParams();
  return (
    <MobileDrawerNavLinks
      dynamicNavItems={dynamicNavItems}
      pathname={pathname}
      searchParams={searchParams}
      onNavigate={onNavigate}
    />
  );
}

const Navbar = () => {
  const pathname = usePathname();
  const router = useRouter();
  const { totalCount, subtotal, isDrawerOpen, openDrawer, closeDrawer } = useCart();
  const { user, isAuthenticated, logout } = useAuth();
  const { config } = useSiteConfig();
  const navbarCfg = config?.header?.navbar || {};
  const sc = config?.theme?.section_colors || {};
  const dynamicNavItems =
    Array.isArray(navbarCfg.nav_items) && navbarCfg.nav_items.length > 0
      ? navbarCfg.nav_items
      : navItems;
  const searchPlaceholder =
    navbarCfg.search_placeholder ||
    "Search pure dried mango, strawberry, pineapple...";
  const helpOrdersLabel = navbarCfg.help_orders_label || "Help & Orders";
  const helpOrdersHours = navbarCfg.help_orders_hours || "9 AM - 10 PM";
  const cartLabel = navbarCfg.cart_label || "Cart";
  const logoSrc = navbarCfg.logo_url || mainLogo;
  const navBgOverride = sc.navbar_bg && sc.navbar_bg.toUpperCase() !== "#FAF9F5" ? sc.navbar_bg : undefined;
  const navTextOverride = sc.navbar_text && sc.navbar_text.toUpperCase() !== "#122911" ? sc.navbar_text : undefined;

  const [searchQuery, setSearchQuery] = useState("");
  const [openMenuPath, setOpenMenuPath] = useState(null);
  const [mobileSearchOpen, setMobileSearchOpen] = useState(false);
  const [accountMenuPath, setAccountMenuPath] = useState(null);

  const mobileMenuOpen = openMenuPath === pathname;
  const accountMenuOpen = accountMenuPath === pathname;

  useEffect(() => {
    if (!mobileMenuOpen && !accountMenuOpen) return;
    const onKeyDown = (e) => {
      if (e.key === "Escape") {
        setOpenMenuPath(null);
        setAccountMenuPath(null);
      }
    };
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, [mobileMenuOpen, accountMenuOpen]);

  const handleLogout = async () => {
    setAccountMenuPath(null);
    setOpenMenuPath(null);
    await logout();
    router.push("/");
  };

  return (
    <>
      <div
        className="w-full bg-[#FAF9F5] border-b border-[#EFECE6] font-jakarta shadow-2xs"
        style={{ backgroundColor: navBgOverride, color: navTextOverride }}
      >
        <nav className="container px-3.5 sm:px-6 py-2.5 sm:py-3.5 md:py-4">
          {/* Mobile Bar (< md) */}
          <div className="flex md:hidden items-center justify-between gap-2">
            {/* Left: Hamburger + Logo */}
            <div className="flex items-center gap-2 min-w-0">
              <button
                type="button"
                onClick={() => {
                  setMobileSearchOpen(false);
                  setOpenMenuPath(pathname);
                }}
                aria-label="Open navigation menu"
                className="w-8 h-8 rounded-lg hover:bg-[#EFECE4] active:scale-95 flex items-center justify-center text-[#122911] transition-all cursor-pointer shrink-0"
              >
                <Menu className="w-5 h-5 stroke-[2.2]" />
              </button>

              <Link href="/" className="flex items-center min-w-0">
                <Image
                  src={logoSrc}
                  height={36}
                  width={180}
                  alt="Dry Munch Logo"
                  priority
                  unoptimized={typeof logoSrc === "string"}
                  className="h-7 w-auto object-contain"
                />
              </Link>
            </div>

            {/* Right: Search, Help, Cart Badge, User */}
            <div className="flex items-center gap-1.5 shrink-0">
              <button
                type="button"
                onClick={() => setMobileSearchOpen((prev) => !prev)}
                aria-label="Toggle search"
                className="w-8 h-8 rounded-full hover:bg-[#EFECE4] flex items-center justify-center text-[#122911] cursor-pointer"
              >
                {mobileSearchOpen ? (
                  <X className="w-4 h-4" />
                ) : (
                  <Search className="w-4 h-4 stroke-[2.1]" />
                )}
              </button>

              <Link
                href="/help-orders"
                aria-label="Help and Orders"
                className="w-8 h-8 rounded-full hover:bg-[#EFECE4] flex items-center justify-center text-[#5C635A]"
              >
                <HelpCircle className="w-4 h-4 stroke-[2]" />
              </Link>

              <Link
                href="/cart"
                aria-label="Go to shopping cart"
                className="relative w-8 h-8 rounded-full hover:bg-[#EFECE4] flex items-center justify-center text-[#122911]"
              >
                <ShoppingBag className="w-4 h-4 stroke-[2.1]" />
                <span className="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#F5A623] text-white text-[9px] font-extrabold flex items-center justify-center">
                  {totalCount}
                </span>
              </Link>

              {isAuthenticated ? (
                <button
                  type="button"
                  onClick={() => {
                    setMobileSearchOpen(false);
                    setAccountMenuPath(accountMenuOpen ? null : pathname);
                  }}
                  aria-label="Account Menu"
                  className="w-8 h-8 rounded-full bg-[#1E3F20] text-white text-[11px] font-extrabold flex items-center justify-center cursor-pointer"
                >
                  {(user?.full_name || "U").slice(0, 1).toUpperCase()}
                </button>
              ) : (
                <Link
                  href="/login"
                  aria-label="User Account"
                  className="w-8 h-8 rounded-full bg-[#122911] hover:bg-[#1B3B19] text-white flex items-center justify-center"
                >
                  <User className="w-4 h-4 stroke-[2.1]" />
                </Link>
              )}
            </div>
          </div>

          {/* Mobile Expandable Search Input */}
          {mobileSearchOpen && (
            <div className="mt-2.5 md:hidden">
              <NavbarSearch
                variant="mobile"
                autoFocus
                query={searchQuery}
                onQueryChange={setSearchQuery}
                placeholder={searchPlaceholder}
                onNavigate={() => setMobileSearchOpen(false)}
              />
            </div>
          )}

          {/* Tablet & Desktop Bar (>= md) */}
          <div className="hidden md:flex items-center justify-between gap-4 lg:gap-8">
            {/* Left: Logo */}
            <Link href="/" className="flex items-center shrink-0 group">
              <Image
                src={logoSrc}
                height={43}
                width={243}
                alt="Dry Munch Logo"
                priority
                unoptimized={typeof logoSrc === "string"}
                className="h-10 lg:h-11 w-auto object-contain group-hover:scale-105 transition-transform duration-200"
              />
            </Link>

            {/* Center: Search Bar */}
            <NavbarSearch
              variant="desktop"
              query={searchQuery}
              onQueryChange={setSearchQuery}
              placeholder={searchPlaceholder}
              className="flex-1 max-w-[580px] mx-auto"
            />

            {/* Right: Action Pills (Help & Orders, Top Cart Drawer Trigger, Profile) */}
            <div className="flex items-center gap-3 lg:gap-3.5 shrink-0 relative">
              <Link
                href="/help-orders"
                className="hidden xl:flex items-center gap-3 bg-[#F3F2EE] hover:bg-[#EAE8E1] px-5 py-2.5 rounded-full transition-colors"
              >
                <div className="text-[#8B5E2B] flex items-center justify-center">
                  <Headphones className="w-5 h-5 stroke-[2.2]" />
                </div>
                <div className="flex flex-col text-left leading-tight">
                  <span className="text-[13.5px] font-bold text-[#1A1D19]">
                    {helpOrdersLabel}
                  </span>
                  <span className="text-[11px] font-medium text-[#7A7E78] mt-0.5">
                    {helpOrdersHours}
                  </span>
                </div>
              </Link>

              <button
                type="button"
                onClick={openDrawer}
                aria-label="Open top shopping cart drawer"
                className="flex items-center gap-3 bg-[#F3F2EE] hover:bg-[#EAE8E1] px-5 py-2.5 rounded-2xl transition-colors cursor-pointer"
              >
                <div className="relative flex items-center justify-center text-[#122911]">
                  <ShoppingBag className="w-[22px] h-[22px] stroke-[2]" />
                  <span className="absolute -top-2 -right-2 bg-[#F59E0B] text-white text-[10px] font-bold min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center shadow-xs">
                    {totalCount}
                  </span>
                </div>
                <div className="flex flex-col text-left leading-tight">
                  <span className="text-[11px] font-medium text-[#666B64]">
                    {cartLabel}
                  </span>
                  <span className="text-[14px] sm:text-[15px] font-extrabold text-[#122911]">
                    ৳{subtotal.toLocaleString()}
                  </span>
                </div>
              </button>

              {isAuthenticated ? (
                <div className="relative">
                  <button
                    type="button"
                    onClick={() =>
                      setAccountMenuPath(accountMenuOpen ? null : pathname)
                    }
                    aria-label="User Account Menu"
                    className="flex items-center gap-2 bg-[#122911] hover:bg-[#1B3B19] text-white px-5 py-3 rounded-full transition-colors shadow-xs cursor-pointer"
                  >
                    <User className="w-4 h-4 stroke-[2]" />
                    <span className="text-xs font-bold max-w-[96px] truncate">
                      {(user?.full_name || "Account").split(" ")[0]}
                    </span>
                  </button>

                  {accountMenuOpen && (
                    <div className="absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-[#E5E0D5] shadow-xl p-2 z-50 text-left">
                      <div className="px-3 py-2 border-b border-[#F1EDE4]">
                        <p className="text-xs font-bold text-[#122911] truncate">
                          {user?.full_name}
                        </p>
                        <p className="text-[11px] text-[#6A6F68] truncate">
                          {user?.email}
                        </p>
                      </div>
                      <Link
                        href="/help-orders"
                        onClick={() => setAccountMenuPath(null)}
                        className="mt-1 flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-[#122911] hover:bg-[#F3F2EE]"
                      >
                        <Package className="w-3.5 h-3.5 text-[#8B5E2B]" />
                        <span>My Orders &amp; Tracking</span>
                      </Link>
                      <button
                        type="button"
                        onClick={handleLogout}
                        className="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold text-[#B91C1C] hover:bg-[#FEF2F2] cursor-pointer"
                      >
                        <LogOut className="w-3.5 h-3.5" />
                        <span>Sign Out</span>
                      </button>
                    </div>
                  )}
                </div>
              ) : (
                <Link
                  href="/login"
                  aria-label="User Account"
                  className="flex items-center justify-center bg-[#122911] hover:bg-[#1B3B19] text-white px-6 lg:px-7 py-3 lg:py-3.5 rounded-full transition-colors shadow-xs"
                >
                  <User className="w-5 h-5 stroke-[2]" />
                </Link>
              )}
            </div>
          </div>

          {/* Mobile Account Dropdown */}
          {isAuthenticated && accountMenuOpen && (
            <div className="mt-2.5 md:hidden rounded-2xl bg-white border border-[#E5E0D5] shadow-md p-2.5 space-y-1">
              <div className="px-2 py-1 border-b border-[#F1EDE4]">
                <p className="text-xs font-bold text-[#122911]">{user?.full_name}</p>
                <p className="text-[10.5px] text-[#6A6F68]">{user?.email}</p>
              </div>
              <Link
                href="/help-orders"
                onClick={() => setAccountMenuPath(null)}
                className="flex items-center gap-2 px-2.5 py-2 rounded-xl text-xs font-semibold text-[#122911] hover:bg-[#F3F2EE]"
              >
                <Package className="w-3.5 h-3.5 text-[#8B5E2B]" />
                <span>My Orders &amp; Tracking</span>
              </Link>
              <button
                type="button"
                onClick={handleLogout}
                className="w-full flex items-center gap-2 px-2.5 py-2 rounded-xl text-xs font-semibold text-[#B91C1C] hover:bg-[#FEF2F2] cursor-pointer"
              >
                <LogOut className="w-3.5 h-3.5" />
                <span>Sign Out</span>
              </button>
            </div>
          )}
        </nav>

        {/* Desktop Menubar */}
        <div className="hidden md:block">
          <Menubar />
        </div>
      </div>

      {/* Desktop/Tablet Top Slide-Down Cart Drawer */}
      <TopCartDrawer open={isDrawerOpen} onClose={closeDrawer} />

      {/* Mobile Left Navigation Drawer */}
      {mobileMenuOpen && (
        <div
          className="fixed inset-0 z-[70] md:hidden flex"
          role="dialog"
          aria-modal="true"
          aria-label="Mobile Navigation Menu"
        >
          <div
            onClick={() => setOpenMenuPath(null)}
            className="fixed inset-0 bg-black/50"
          />

          <aside className="relative z-10 w-[80%] max-w-xs bg-[#FAF9F5] h-full border-r border-[#E6E2D8] shadow-2xl p-5 flex flex-col justify-between gap-4">
            <div className="flex flex-col flex-1 min-h-0">
              <div className="flex items-center justify-between pb-4 mb-4 border-b border-[#ECE8DF] shrink-0">
                <Link href="/" onClick={() => setOpenMenuPath(null)}>
                  <Image
                    src={logoSrc}
                    height={34}
                    width={160}
                    alt="Dry Munch Logo"
                    unoptimized={typeof logoSrc === "string"}
                    className="h-7 w-auto object-contain"
                  />
                </Link>

                <button
                  type="button"
                  onClick={() => setOpenMenuPath(null)}
                  aria-label="Close menu"
                  className="w-8 h-8 rounded-full bg-white border border-[#E2DDD2] text-[#122911] flex items-center justify-center cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>

              <div className="flex-1 overflow-y-auto pr-1">
                <Suspense
                  fallback={
                    <MobileDrawerNavLinks
                      dynamicNavItems={dynamicNavItems}
                      pathname={pathname}
                      searchParams={null}
                      onNavigate={() => setOpenMenuPath(null)}
                    />
                  }
                >
                  <MobileDrawerNavLinksWithSearchParams
                    dynamicNavItems={dynamicNavItems}
                    pathname={pathname}
                    onNavigate={() => setOpenMenuPath(null)}
                  />
                </Suspense>
              </div>
            </div>

            <div className="pt-4 border-t border-[#ECE8DF] space-y-2.5 text-xs">
              <Link
                href="/cart"
                onClick={() => setOpenMenuPath(null)}
                className="w-full py-2.5 px-4 rounded-xl bg-white border border-[#E2DDD2] flex items-center justify-between font-bold text-[#122911]"
              >
                <span>Cart ({totalCount} items)</span>
                <span>৳{subtotal.toLocaleString()}</span>
              </Link>
              <Link
                href="/help-orders"
                onClick={() => setOpenMenuPath(null)}
                className="w-full py-2.5 px-4 rounded-xl bg-[#EEF5EE] text-[#1D4722] font-bold flex items-center gap-2"
              >
                <Headphones className="w-4 h-4" />
                <span>{helpOrdersLabel} ({helpOrdersHours})</span>
              </Link>
            </div>
          </aside>
        </div>
      )}
    </>
  );
};

export default Navbar;
