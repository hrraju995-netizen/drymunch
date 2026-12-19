"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { PackageSearch, Truck, CheckCircle2, PhoneCall } from "lucide-react";
import { API_BASE, apiFetch } from "../../lib/api";
import { useAuth } from "@/context/AuthContext";
import { useSiteConfig } from "@/context/SiteConfigContext";

export default function HelpOrdersPage() {
  const { user, isHydrated: authHydrated } = useAuth();
  const { config } = useSiteConfig();
  const otherCfg = config?.pages?.other || {};
  const hotlinePhone = config?.header?.topbar?.hotline_phone || "+880 1711-254867";
  const [orderRef, setOrderRef] = useState("");
  const [phone, setPhone] = useState("");
  const [trackedPhone, setTrackedPhone] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");
  const [order, setOrder] = useState(null);
  const [myOrders, setMyOrders] = useState([]);

  useEffect(() => {
    if (!authHydrated || !user) return;
    let active = true;
    apiFetch("/orders", { auth: true })
      .then((data) => {
        if (!active) return;
        const list = Array.isArray(data?.orders) ? data.orders : [];
        setMyOrders(list);
      })
      .catch(() => {
        // Ignore if session expired
      });
    return () => {
      active = false;
    };
  }, [authHydrated, user]);

  const handleTrack = async (e) => {
    e.preventDefault();
    setError("");
    setOrder(null);
    const trimmedRef = orderRef.trim();
    const trimmedPhone = phone.trim();
    if (!trimmedRef || !trimmedPhone) {
      setError("Please enter both your Order Reference (e.g. DM-823197) and phone number.");
      return;
    }

    setLoading(true);
    try {
      const params = new URLSearchParams({
        order_ref: trimmedRef,
        phone: trimmedPhone,
      });
      const data = await apiFetch(`/orders/track?${params.toString()}`);
      setOrder(data?.tracking || data?.order || null);
      setTrackedPhone(trimmedPhone);
    } catch (err) {
      setError(err?.message || "Order not found. Please check your reference and phone number.");
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="min-h-[70vh] bg-[#FAF9F5] py-12 px-4 sm:px-6 font-jakarta">
      <div className="max-w-3xl mx-auto">
        <div className="text-center mb-8">
          <span className="inline-flex items-center gap-2 rounded-full bg-[#EFE7D8] border border-[#E2D6C1] px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B]">
            <PackageSearch className="w-3.5 h-3.5" />
            {otherCfg.track_eyebrow || "Live Order Tracking & Concierge"}
          </span>
          <h1 className="font-playfair text-3xl sm:text-4xl font-bold text-[#122911] mt-3">
            {otherCfg.track_heading || "Track Your Dry Munch Order"}
          </h1>
          <p className="text-sm text-[#546254] mt-2">
            {otherCfg.track_subtitle || "Enter your Order ID (e.g. DM-823197) and checkout mobile number to see live dispatch & courier tracking."}
          </p>
        </div>

        <form
          onSubmit={handleTrack}
          className="bg-white rounded-2xl border border-[#E6E2D8] p-6 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-4 items-end"
        >
          <div>
            <label className="block text-xs font-bold text-[#122911] mb-1.5">{otherCfg.order_ref_label || "Order Reference"}</label>
            <input
              type="text"
              value={orderRef}
              onChange={(e) => setOrderRef(e.target.value)}
              placeholder={otherCfg.order_ref_placeholder || "DM-XXXXXX"}
              className="w-full h-11 rounded-xl border border-[#DCD7CC] bg-[#FAF9F5] px-3.5 text-sm text-[#122911] focus:outline-none focus:border-[#1E3F20]"
            />
          </div>
          <div>
            <label className="block text-xs font-bold text-[#122911] mb-1.5">{otherCfg.phone_label || "Mobile Number"}</label>
            <input
              type="text"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              placeholder={otherCfg.phone_placeholder || "017XXXXXXXX"}
              className="w-full h-11 rounded-xl border border-[#DCD7CC] bg-[#FAF9F5] px-3.5 text-sm text-[#122911] focus:outline-none focus:border-[#1E3F20]"
            />
          </div>
          <button
            type="submit"
            disabled={loading}
            className="h-11 rounded-xl bg-[#1E3F20] hover:bg-[#152D17] text-white text-sm font-bold transition-colors cursor-pointer disabled:opacity-60"
          >
            {loading ? "Checking..." : (otherCfg.track_btn_label || "Track Order")}
          </button>
        </form>

        {user && myOrders.length > 0 && (
          <div className="mt-6 bg-white rounded-2xl border border-[#E6E2D8] p-6 shadow-sm">
            <h2 className="font-playfair text-xl font-bold text-[#122911] mb-3">
              {otherCfg.recent_orders_heading || "Your Recent Orders"}
            </h2>
            <div className="divide-y divide-[#F2EFE7]">
              {myOrders.map((ord) => (
                <div
                  key={ord.order_ref}
                  className="py-3 flex flex-wrap items-center justify-between gap-3 text-sm"
                >
                  <div>
                    <p className="font-bold text-[#122911]">
                      {ord.order_ref}{" "}
                      <span className="ml-2 text-xs font-semibold px-2 py-0.5 rounded-full bg-[#EEF5EE] text-[#1D4722] capitalize">
                        {ord.order_status}
                      </span>
                    </p>
                    <p className="text-xs text-[#6A6F68]">
                      ৳{Number(ord.total_payable_bdt || 0).toLocaleString()} •{" "}
                      {(ord.payment_method || "cod").toUpperCase()} ({ord.payment_status})
                    </p>
                  </div>
                  <button
                    type="button"
                    onClick={() => {
                      setOrder(ord);
                      setOrderRef(ord.order_ref || "");
                      setTrackedPhone(ord.phone || user.phone || "");
                    }}
                    className="rounded-full border border-[#DCD7CC] bg-[#FAF9F5] hover:border-[#122911] px-3.5 py-1.5 text-xs font-bold text-[#122911] cursor-pointer"
                  >
                    View Details
                  </button>
                </div>
              ))}
            </div>
          </div>
        )}

        {error && (
          <div className="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {error}
          </div>
        )}

        {order && (
          <div className="mt-6 bg-white rounded-2xl border border-[#E6E2D8] p-6 shadow-sm space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#EFECE3]">
              <div>
                <p className="text-xs font-bold uppercase tracking-wider text-[#8B5E2B]">Order Reference</p>
                <h2 className="font-playfair text-2xl font-bold text-[#122911]">{order.order_ref}</h2>
              </div>
              <div className="flex flex-wrap gap-2">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#E8F2E8] text-[#1E3F20] px-3 py-1 text-xs font-bold capitalize">
                  <CheckCircle2 className="w-3.5 h-3.5" />
                  Order: {order.order_status}
                </span>
                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#FDF2D6] text-[#8B5E2B] px-3 py-1 text-xs font-bold capitalize">
                  Payment: {order.payment_status} ({order.payment_method})
                </span>
              </div>
            </div>

            {order.tracking_code && (
              <div className="rounded-xl bg-[#F4F8F4] border border-[#CFE0CF] p-4 flex items-center justify-between flex-wrap gap-2">
                <div className="flex items-center gap-2.5 text-[#1E3F20]">
                  <Truck className="w-5 h-5" />
                  <div>
                    <div className="text-xs font-bold uppercase">Courier Dispatched</div>
                    <div className="text-sm font-semibold">
                      {(order.courier_provider || "Courier").toUpperCase()} — Tracking:{" "}
                      <span className="font-mono font-bold">{order.tracking_code}</span>
                    </div>
                  </div>
                </div>
              </div>
            )}

            <div>
              <h3 className="text-sm font-bold text-[#122911] mb-2">Items Ordered</h3>
              <ul className="divide-y divide-[#F2EFE7] text-sm">
                {(order.items || []).map((item, idx) => (
                  <li key={idx} className="py-2 flex justify-between">
                    <span>
                      <strong>{item.title}</strong> ({item.weight}) × {item.quantity}
                    </span>
                    <span className="font-semibold">৳{Number(item.line_total_bdt || 0).toLocaleString()}</span>
                  </li>
                ))}
              </ul>
              <div className="pt-3 mt-2 border-t border-[#EFECE3] flex flex-wrap items-center justify-between gap-3">
                <div className="font-bold text-[#122911]">
                  Total Payable: <span>৳{Number(order.total_payable_bdt || 0).toLocaleString()}</span>
                </div>
                {(trackedPhone || order.phone) && (
                  <div className="flex flex-wrap gap-2">
                    <a
                      href={`${API_BASE}/orders/${encodeURIComponent(order.order_ref)}/invoice?phone=${encodeURIComponent(trackedPhone || order.phone || "")}&download=1`}
                      className="inline-flex items-center rounded-full bg-[#F5A623] text-[#122911] px-4 py-1.5 text-xs font-bold"
                    >
                      ⬇ Download Invoice
                    </a>
                    <a
                      href={`${API_BASE}/orders/${encodeURIComponent(order.order_ref)}/invoice?phone=${encodeURIComponent(trackedPhone || order.phone || "")}&print=1`}
                      target="_blank"
                      rel="noreferrer"
                      className="inline-flex items-center rounded-full border border-[#DCD7CC] bg-[#FAF9F5] text-[#122911] px-4 py-1.5 text-xs font-bold"
                    >
                      🖨 Print Invoice
                    </a>
                  </div>
                )}
              </div>
            </div>
          </div>
        )}

        <div className="mt-8 rounded-2xl bg-[#1E3F20] text-white p-6 flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <PhoneCall className="w-5 h-5 text-[#F6C86E]" />
            <div>
              <div className="text-sm font-bold">{otherCfg.help_banner_title || "Need Instant Delivery Assistance?"}</div>
              <div className="text-xs text-[#DCE6DC]">{otherCfg.help_banner_sub || "Call or WhatsApp Dry Munch Dhaka Hotline:"} {hotlinePhone}</div>
            </div>
          </div>
          <Link href="/category" className="rounded-full bg-[#F6C86E] text-[#122911] px-4 py-2 text-xs font-bold">
            {otherCfg.continue_shopping_label || "Continue Shopping →"}
          </Link>
        </div>
      </div>
    </section>
  );
}
