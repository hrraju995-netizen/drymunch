"use client";

import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
} from "react";
import {
  apiFetch,
  CART_SESSION_KEY,
  CART_STORAGE_KEY,
  getAuthToken,
  setAuthToken,
} from "@/lib/api";

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [wishlistSlugs, setWishlistSlugs] = useState([]);

  const refreshUser = useCallback(async () => {
    const token = getAuthToken();
    if (!token) {
      setUser(null);
      setWishlistSlugs([]);
      setIsLoading(false);
      return null;
    }

    try {
      const data = await apiFetch("/auth/me");
      setUser(data?.user || null);
      setWishlistSlugs(data?.user?.wishlist_slugs || []);
      return data?.user || null;
    } catch (err) {
      if (err?.status === 401 || err?.status === 403) {
        setAuthToken(null);
        setUser(null);
        setWishlistSlugs([]);
      }
      return null;
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    let active = true;
    const token = getAuthToken();
    if (!token) {
      Promise.resolve().then(() => {
        if (!active) return;
        setUser(null);
        setWishlistSlugs([]);
        setIsLoading(false);
      });
      return () => {
        active = false;
      };
    }

    apiFetch("/auth/me")
      .then((data) => {
        if (!active) return;
        setUser(data?.user || null);
        setWishlistSlugs(data?.user?.wishlist_slugs || []);
      })
      .catch((err) => {
        if (!active) return;
        if (err?.status === 401 || err?.status === 403) {
          setAuthToken(null);
          setUser(null);
          setWishlistSlugs([]);
        }
      })
      .finally(() => {
        if (active) setIsLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const login = useCallback(async ({ email, password, remember = true }) => {
    const data = await apiFetch("/auth/login", {
      method: "POST",
      body: { email, password },
    });
    if (data?.token) {
      setAuthToken(data.token, { remember });
    }
    setUser(data?.user || null);
    setWishlistSlugs(data?.user?.wishlist_slugs || []);
    return data;
  }, []);

  const register = useCallback(
    async ({ fullName, email, phone, password, confirmPassword }) => {
      const data = await apiFetch("/auth/register", {
        method: "POST",
        body: {
          full_name: fullName,
          email,
          phone: phone || null,
          password,
          password_confirmation: confirmPassword,
        },
      });
      if (data?.token) {
        setAuthToken(data.token, { remember: true });
      }
      setUser(data?.user || null);
      setWishlistSlugs(data?.user?.wishlist_slugs || []);
      return data;
    },
    []
  );

  const logout = useCallback(async () => {
    try {
      await apiFetch("/auth/logout", { method: "POST" });
    } catch {
      // ignore token cleanup errors
    } finally {
      setAuthToken(null);
      setUser(null);
      setWishlistSlugs([]);
      if (typeof window !== "undefined") {
        try {
          window.localStorage.removeItem(CART_STORAGE_KEY);
          window.localStorage.removeItem(CART_SESSION_KEY);
          window.dispatchEvent(new CustomEvent("drymunch:auth-logout"));
        } catch {
          // ignore
        }
      }
    }
  }, []);

  const forgotPassword = useCallback(async (email) => {
    return apiFetch("/auth/forgot-password", {
      method: "POST",
      body: { email },
    });
  }, []);

  const toggleWishlist = useCallback(
    async (productSlug) => {
      if (!user) {
        return { requiresAuth: true, saved: false };
      }
      const data = await apiFetch("/wishlist/toggle", {
        method: "POST",
        body: { product_slug: productSlug },
      });
      setWishlistSlugs((prev) => {
        if (data?.saved) {
          return prev.includes(productSlug) ? prev : [...prev, productSlug];
        }
        return prev.filter((slug) => slug !== productSlug);
      });
      return { requiresAuth: false, saved: Boolean(data?.saved) };
    },
    [user]
  );

  const value = useMemo(
    () => ({
      user,
      isAuthenticated: Boolean(user),
      isLoading,
      wishlistSlugs,
      login,
      register,
      logout,
      refreshUser,
      forgotPassword,
      toggleWishlist,
    }),
    [
      user,
      isLoading,
      wishlistSlugs,
      login,
      register,
      logout,
      refreshUser,
      forgotPassword,
      toggleWishlist,
    ]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = () => {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return ctx;
};
