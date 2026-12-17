export const API_BASE =
  process.env.NEXT_PUBLIC_API_URL?.replace(/\/+$/, "") ||
  "http://127.0.0.1:8000/api/v1";

export const TOKEN_STORAGE_KEY = "dry_munch_token_v1";
export const CART_SESSION_KEY = "dry_munch_cart_session_v1";
export const CART_STORAGE_KEY = "dry_munch_cart_v1";

export class ApiError extends Error {
  constructor(message, status = 500, errors = null) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.errors = errors;
  }
}

export function getAuthToken() {
  if (typeof window === "undefined") return null;
  try {
    return (
      window.localStorage.getItem(TOKEN_STORAGE_KEY) ||
      window.sessionStorage.getItem(TOKEN_STORAGE_KEY)
    );
  } catch {
    return null;
  }
}

export function setAuthToken(token, options = {}) {
  if (typeof window === "undefined") return;
  const { remember = true } = options;
  try {
    if (token) {
      if (remember) {
        window.localStorage.setItem(TOKEN_STORAGE_KEY, token);
        window.sessionStorage.removeItem(TOKEN_STORAGE_KEY);
      } else {
        window.sessionStorage.setItem(TOKEN_STORAGE_KEY, token);
        window.localStorage.removeItem(TOKEN_STORAGE_KEY);
      }
    } else {
      window.localStorage.removeItem(TOKEN_STORAGE_KEY);
      window.sessionStorage.removeItem(TOKEN_STORAGE_KEY);
    }
  } catch {
    // ignore storage errors
  }
}

export function getOrCreateCartSession() {
  if (typeof window === "undefined") return "";
  try {
    let session = window.localStorage.getItem(CART_SESSION_KEY);
    if (!session) {
      session =
        typeof crypto !== "undefined" && crypto.randomUUID
          ? crypto.randomUUID()
          : `dm-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
      window.localStorage.setItem(CART_SESSION_KEY, session);
    }
    return session;
  } catch {
    return "";
  }
}

function isSameApiOrigin(url) {
  try {
    const targetOrigin = new URL(url, API_BASE).origin;
    const apiOrigin = new URL(API_BASE).origin;
    return targetOrigin === apiOrigin;
  } catch {
    return false;
  }
}

export async function apiFetch(path, options = {}) {
  const url = path.startsWith("http")
    ? path
    : `${API_BASE}${path.startsWith("/") ? path : `/${path}`}`;

  const sameOrigin = !path.startsWith("http") || isSameApiOrigin(url);
  const token = sameOrigin ? getAuthToken() : null;
  const cartSession = sameOrigin ? getOrCreateCartSession() : "";

  const isFormData =
    typeof FormData !== "undefined" && options.body instanceof FormData;
  const hasBody = options.body !== undefined && options.body !== null;

  const headers = {
    Accept: "application/json",
    ...(hasBody && !isFormData ? { "Content-Type": "application/json" } : {}),
    ...(cartSession ? { "X-Cart-Session": cartSession } : {}),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  };

  const config = {
    ...options,
    headers,
    body:
      hasBody && !isFormData && typeof options.body !== "string"
        ? JSON.stringify(options.body)
        : options.body,
  };

  const response = await fetch(url, config);

  if (sameOrigin) {
    const nextCartSession = response.headers.get("X-Cart-Session");
    if (nextCartSession && typeof window !== "undefined") {
      try {
        window.localStorage.setItem(CART_SESSION_KEY, nextCartSession);
      } catch {
        // ignore
      }
    }
  }

  let data = null;
  try {
    data = await response.json();
  } catch {
    data = null;
  }

  if (!response.ok) {
    const firstFieldError = data?.errors
      ? Object.values(data.errors).flat()[0]
      : null;
    const message =
      firstFieldError || data?.message || `Request failed (${response.status})`;
    throw new ApiError(message, response.status, data?.errors || null);
  }

  return data;
}
