"use client";

import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import { toast } from "react-toastify";
import { apiFetch, CART_STORAGE_KEY } from "@/lib/api";
import { useAuth } from "@/context/AuthContext";
import { useSiteConfig } from "@/context/SiteConfigContext";

const CartContext = createContext(null);

const normalizeImageSrc = (img) => {
  if (!img) return "";
  if (typeof img === "string") return img;
  if (typeof img === "object" && img.src) return img.src;
  return "";
};

export const CartProvider = ({ children }) => {
  const { isAuthenticated } = useAuth();
  const { config } = useSiteConfig();
  const [items, setItems] = useState([]);
  const [isHydrated, setIsHydrated] = useState(false);
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);
  const [deliveryZone, setDeliveryZoneState] = useState("dhaka");
  const [voucherCode, setVoucherCode] = useState("");
  const [serverTotals, setServerTotals] = useState(null);
  const itemsRef = useRef([]);

  useEffect(() => {
    itemsRef.current = items;
  }, [items]);

  const applyServerCart = useCallback((cartData) => {
    if (!cartData) return;
    if (Array.isArray(cartData.items)) {
      setItems(cartData.items);
    }
    if (cartData.delivery_zone) {
      setDeliveryZoneState(cartData.delivery_zone);
    }
    setVoucherCode(cartData.voucher_code || "");
    setServerTotals({
      subtotal: Number(cartData.subtotal ?? 0),
      discountAmount: Number(cartData.discount_amount ?? 0),
      netSubtotal: Number(cartData.net_subtotal ?? 0),
      vatPercent: Number(cartData.vat_percent ?? 0),
      taxAmount: Number(cartData.tax_amount ?? 0),
      deliveryFee: Number(cartData.shipping_fee ?? 0),
      freeDeliveryThreshold: Number(cartData.free_delivery_threshold ?? 1500),
      grandTotal: Number(cartData.grand_total ?? 0),
    });
  }, []);

  const syncCartFromServer = useCallback(async () => {
    try {
      const data = await apiFetch("/cart");
      if (data?.cart) {
        applyServerCart(data.cart);
      }
    } catch {
      // Offline / server unavailable: keep localStorage cart state
    }
  }, [applyServerCart]);

  useEffect(() => {
    let active = true;
    Promise.resolve().then(() => {
      if (!active) return;
      try {
        const raw = window.localStorage.getItem(CART_STORAGE_KEY);
        if (raw) {
          const parsed = JSON.parse(raw);
          if (Array.isArray(parsed)) {
            setItems(parsed);
          }
        }
      } catch {
        // Ignore storage read errors
      } finally {
        setIsHydrated(true);
      }
    });

    return () => {
      active = false;
    };
  }, []);

  useEffect(() => {
    const handleLogout = () => {
      setItems([]);
      setVoucherCode("");
      setServerTotals(null);
      setDeliveryZoneState("dhaka");
      setIsDrawerOpen(false);
    };
    window.addEventListener("drymunch:auth-logout", handleLogout);
    return () => window.removeEventListener("drymunch:auth-logout", handleLogout);
  }, []);

  useEffect(() => {
    if (!isHydrated) return;
    let active = true;
    apiFetch("/cart")
      .then((data) => {
        if (active && data?.cart) {
          applyServerCart(data.cart);
        }
      })
      .catch(() => {
        // keep localStorage cart when offline
      });
    return () => {
      active = false;
    };
  }, [isHydrated, isAuthenticated, applyServerCart]);

  useEffect(() => {
    if (!isHydrated) return;
    try {
      window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
    } catch {
      // Ignore storage write errors
    }
  }, [items, isHydrated]);

  const addItem = useCallback(
    async (rawItem, options = {}) => {
      const { openDrawer = false } = options;
      if (!rawItem?.id || !rawItem?.title) return { ok: false };

      const weight = rawItem.weight || "250g";
      const quantity = Math.min(50, Math.max(1, Number(rawItem.quantity) || 1));
      const unitPrice = Number(rawItem.unitPrice ?? rawItem.price ?? 0);
      const imageSrc = normalizeImageSrc(rawItem.image);
      const slug = rawItem.slug || rawItem.id;
      const lineKey = `${slug}__${weight}`;
      const previousItems = itemsRef.current;

      setServerTotals(null);
      setItems((prev) => {
        const existingIndex = prev.findIndex((entry) => entry.lineKey === lineKey);
        if (existingIndex > -1) {
          const updated = [...prev];
          updated[existingIndex] = {
            ...updated[existingIndex],
            quantity: Math.min(50, updated[existingIndex].quantity + quantity),
            unitPrice: unitPrice || updated[existingIndex].unitPrice,
            image: imageSrc || updated[existingIndex].image,
          };
          return updated;
        }

        return [
          ...prev,
          {
            lineKey,
            id: slug,
            title: rawItem.title,
            weight,
            unitPrice,
            quantity,
            image: imageSrc,
            locationPill: rawItem.locationPill || "",
          },
        ];
      });

      if (openDrawer) {
        setIsDrawerOpen(true);
      }

      try {
        const data = await apiFetch("/cart/items", {
          method: "POST",
          body: {
            product_slug: slug,
            weight,
            quantity,
          },
        });
        if (data?.cart) applyServerCart(data.cart);
        return { ok: true, cart: data?.cart || null };
      } catch (err) {
        if (err?.status === 409 || err?.status === 404 || err?.status === 422) {
          setItems(previousItems);
          toast.error(err.message || "Unable to add item to cart.");
          return { ok: false, error: err.message };
        }
        // keep optimistic local cart only on network/5xx outage
        return { ok: true, offline: true };
      }
    },
    [applyServerCart]
  );

  const updateQuantity = useCallback(
    async (lineKey, nextQty) => {
      const target = itemsRef.current.find((item) => item.lineKey === lineKey);
      const maxCap = target?.stock_qty > 0 ? Math.min(50, target.stock_qty) : 50;
      const qty = Math.min(maxCap, Math.max(0, Number(nextQty) || 0));
      const previousItems = itemsRef.current;

      setServerTotals(null);
      if (qty <= 0) {
        setItems((prev) => prev.filter((item) => item.lineKey !== lineKey));
      } else {
        setItems((prev) =>
          prev.map((item) =>
            item.lineKey === lineKey ? { ...item, quantity: qty } : item
          )
        );
      }

      if (target?.cart_item_id) {
        try {
          const data = await apiFetch(`/cart/items/${target.cart_item_id}`, {
            method: "PATCH",
            body: { quantity: qty },
          });
          if (data?.cart) applyServerCart(data.cart);
        } catch (err) {
          if (err?.status === 409 || err?.status === 404 || err?.status === 422) {
            setItems(previousItems);
            toast.error(err.message || "Could not update quantity.");
          }
        }
      }
    },
    [applyServerCart]
  );

  const removeItem = useCallback(
    async (lineKey) => {
      const target = itemsRef.current.find((item) => item.lineKey === lineKey);
      setServerTotals(null);
      setItems((prev) => prev.filter((item) => item.lineKey !== lineKey));

      if (target?.cart_item_id) {
        try {
          const data = await apiFetch(`/cart/items/${target.cart_item_id}`, {
            method: "DELETE",
          });
          if (data?.cart) applyServerCart(data.cart);
        } catch {
          // ignore network error
        }
      }
    },
    [applyServerCart]
  );

  const clearCart = useCallback(() => {
    setItems([]);
    setVoucherCode("");
    setServerTotals(null);
    apiFetch("/cart", { method: "DELETE" }).catch(() => {});
  }, []);

  const setDeliveryZone = useCallback(
    (zone) => {
      const normalized = zone === "outside" ? "outside" : "dhaka";
      setDeliveryZoneState(normalized);
      setServerTotals(null);
      apiFetch("/cart/delivery-zone", {
        method: "PATCH",
        body: { delivery_zone: normalized },
      })
        .then((data) => {
          if (data?.cart) applyServerCart(data.cart);
        })
        .catch(() => {});
    },
    [applyServerCart]
  );

  const applyVoucher = useCallback(
    async (code) => {
      const normalized = String(code || "").trim().toUpperCase();
      const data = await apiFetch("/cart/voucher", {
        method: "POST",
        body: { code: normalized },
      });
      if (data?.cart) {
        applyServerCart(data.cart);
      }
      return data;
    },
    [applyServerCart]
  );

  const removeVoucher = useCallback(async () => {
    try {
      const data = await apiFetch("/cart/voucher", { method: "DELETE" });
      if (data?.cart) applyServerCart(data.cart);
    } catch {
      setVoucherCode("");
      setServerTotals(null);
    }
  }, [applyServerCart]);

  const shippingCfg = config?.shipping || {};
  const cfgDhakaFee = Number(shippingCfg.dhaka_fee ?? 80);
  const cfgOutsideFee = Number(shippingCfg.outside_fee ?? 120);
  const cfgThreshold = Number(shippingCfg.free_delivery_threshold ?? 1500);
  const cfgVatPercent = Math.max(0, Number(shippingCfg.vat_percent ?? 0));

  const totalCount = useMemo(
    () => items.reduce((sum, item) => sum + item.quantity, 0),
    [items]
  );

  const localSubtotal = useMemo(
    () =>
      items.reduce(
        (sum, item) => sum + Number(item.unitPrice || 0) * item.quantity,
        0
      ),
    [items]
  );

  const subtotal = serverTotals ? serverTotals.subtotal : localSubtotal;
  const discountAmount = serverTotals ? serverTotals.discountAmount : 0;
  const netSubtotal = Math.max(0, subtotal - discountAmount);
  const freeDeliveryThreshold =
    serverTotals?.freeDeliveryThreshold ?? cfgThreshold;
  const baseDeliveryFee =
    deliveryZone === "dhaka" ? cfgDhakaFee : cfgOutsideFee;
  const deliveryFee = serverTotals
    ? serverTotals.deliveryFee
    : items.length === 0
      ? 0
      : netSubtotal >= freeDeliveryThreshold
        ? 0
        : baseDeliveryFee;
  const vatPercent = serverTotals ? serverTotals.vatPercent : cfgVatPercent;
  const taxAmount = serverTotals
    ? serverTotals.taxAmount
    : items.length > 0 && vatPercent > 0
      ? Math.round((netSubtotal * vatPercent) / 100)
      : 0;
  const grandTotal = serverTotals
    ? serverTotals.grandTotal
    : netSubtotal + deliveryFee + taxAmount;

  const value = useMemo(
    () => ({
      items,
      isHydrated,
      isDrawerOpen,
      setIsDrawerOpen,
      openDrawer: () => setIsDrawerOpen(true),
      closeDrawer: () => setIsDrawerOpen(false),
      deliveryZone,
      setDeliveryZone,
      voucherCode,
      discountAmount,
      netSubtotal,
      vatPercent,
      taxAmount,
      applyVoucher,
      removeVoucher,
      syncCartFromServer,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
      totalCount,
      subtotal,
      deliveryFee,
      freeDeliveryThreshold,
      grandTotal,
    }),
    [
      items,
      isHydrated,
      isDrawerOpen,
      deliveryZone,
      setDeliveryZone,
      voucherCode,
      discountAmount,
      netSubtotal,
      vatPercent,
      taxAmount,
      applyVoucher,
      removeVoucher,
      syncCartFromServer,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
      totalCount,
      subtotal,
      deliveryFee,
      freeDeliveryThreshold,
      grandTotal,
    ]
  );

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
};

export const useCart = () => {
  const ctx = useContext(CartContext);
  if (!ctx) {
    throw new Error("useCart must be used within a CartProvider");
  }
  return ctx;
};
