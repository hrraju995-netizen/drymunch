"use client";

import React, { useEffect, useRef, useState } from "react";
import { toast } from "react-toastify";
import { useCart } from "@/context/CartContext";
import { useAuth } from "@/context/AuthContext";
import { useSiteConfig } from "@/context/SiteConfigContext";
import { API_BASE, apiFetch } from "@/lib/api";
import { trackEcommerceEvent } from "@/components/TrackingPixels";
import CheckoutStepsHeader from "@/components/CheckoutStepsHeader";
import CheckoutCustomerSection, {
  isValidBdMobile,
  normalizeBdPhone,
} from "@/components/CheckoutCustomerSection";
import CheckoutAddressSection from "@/components/CheckoutAddressSection";
import CheckoutDeliveryAndPayment from "@/components/CheckoutDeliveryAndPayment";
import CheckoutOrderSummary from "@/components/CheckoutOrderSummary";
import styles from "./CheckoutResponsive.module.css";
import Image from "next/image";
import keyLogo from "../../asset/icon/key.png";

const getEnabledPaymentMethods = (config, deliveryZone) => {
  const paymentsCfg = config?.payments || {};
  const shippingCfg = config?.shipping || {};
  const allowCodOutside = shippingCfg.allow_cod_outside_dhaka !== false;
  return [
    paymentsCfg.cod_enabled !== false &&
    !(deliveryZone === "outside" && !allowCodOutside)
      ? "cod"
      : null,
    paymentsCfg.bkash_enabled !== false ? "bkash" : null,
    paymentsCfg.nagad_enabled !== false ? "nagad" : null,
    paymentsCfg.card_enabled !== false ? "card" : null,
  ].filter(Boolean);
};

const CheckoutPage = () => {
  const { user } = useAuth();
  const { config, refreshConfig } = useSiteConfig();
  const checkoutCfg = config?.pages?.checkout || {};
  const smsCfg = config?.sms || {};
  const smsOtpEnabled = smsCfg.otp_enabled !== false;
  const whatsappOtpEnabled = Boolean(smsCfg.whatsapp_enabled);
  const isOtpRequired = smsOtpEnabled || whatsappOtpEnabled;
  const requiredChannelLabel =
    smsOtpEnabled && whatsappOtpEnabled
      ? "SMS or WhatsApp"
      : smsOtpEnabled
      ? "SMS"
      : "WhatsApp";
  const {
    items,
    removeItem,
    deliveryZone,
    setDeliveryZone,
    clearCart,
    voucherCode,
    discountAmount,
    applyVoucher,
    removeVoucher,
    deliveryFee,
    taxAmount,
    vatPercent,
    grandTotal,
  } = useCart();

  const [customer, setCustomer] = useState({
    firstName: "",
    lastName: "",
    phone: "",
    email: "",
  });

  const [address, setAddress] = useState({
    street: "",
    district: "Dhaka (ঢাকা)",
    thana: "",
    postOffice: "",
    postCode: "",
  });

  const [otpVerification, setOtpVerification] = useState(null);
  const [otpErrorHighlight, setOtpErrorHighlight] = useState(false);
  const [paymentMethod, setPaymentMethod] = useState("cod");
  const [riderNote, setRiderNote] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [placedOrder, setPlacedOrder] = useState(null);
  const [syncedUserKey, setSyncedUserKey] = useState(null);
  const trackedBeginRef = useRef(false);

  const userKey = user
    ? `${user.id || ""}|${user.full_name || ""}|${user.phone || ""}|${user.email || ""}`
    : null;

  if (user && userKey !== syncedUserKey) {
    setSyncedUserKey(userKey);
    const parts = (user.full_name || "").trim().split(/\s+/);
    const first = parts[0] || "";
    const last = parts.slice(1).join(" ");
    setCustomer((prev) => ({
      firstName: prev.firstName || first,
      lastName: prev.lastName || last,
      phone: prev.phone || (user.phone ? user.phone.replace(/^(?:\+?880|0)/, "") : ""),
      email: prev.email || user.email || "",
    }));

    if (user.default_address) {
      setAddress((prev) => ({
        street: prev.street || user.default_address.street || "",
        district: user.default_address.district || prev.district,
        thana: prev.thana || user.default_address.thana || "",
        postOffice: prev.postOffice || user.default_address.post_office || "",
        postCode: prev.postCode || user.default_address.post_code || "",
      }));
    }
  }

  const enabledPayments = getEnabledPaymentMethods(config, deliveryZone);
  const effectivePaymentMethod = enabledPayments.includes(paymentMethod)
    ? paymentMethod
    : enabledPayments[0] || "cod";

  const normalizedCustomerPhone = normalizeBdPhone(customer.phone);
  const activeOtpToken =
    otpVerification?.token && otpVerification.phone === normalizedCustomerPhone
      ? otpVerification.token
      : null;
  const isOtpVerified = Boolean(activeOtpToken);

  const hasItems = Array.isArray(items) && items.length > 0;

  const itemsSubtotal = hasItems
    ? items.reduce(
        (sum, item) =>
          sum + Number(item.unitPrice || 0) * Number(item.quantity || 1),
        0
      )
    : 0;

  const shippingCost = !hasItems ? 0 : Number(deliveryFee || 0);
  const resolvedTax = !hasItems ? 0 : Number(taxAmount || 0);
  const totalPayable = !hasItems
    ? 0
    : grandTotal ||
      Math.max(0, itemsSubtotal - Number(discountAmount || 0)) + resolvedTax + shippingCost;

  useEffect(() => {
    refreshConfig?.();
  }, [refreshConfig]);

  useEffect(() => {
    if (!hasItems || trackedBeginRef.current) return;
    trackedBeginRef.current = true;
    trackEcommerceEvent("begin_checkout", {
      currency: "BDT",
      value: totalPayable,
      items: items.map((i) => ({
        item_id: i.slug || i.id,
        item_name: i.title,
        price: Number(i.unitPrice || 0),
        quantity: Number(i.quantity || 1),
      })),
    });
  }, [hasItems, items, totalPayable]);

  const handleAddressChange = (nextAddress) => {
    setAddress(nextAddress);
    if (nextAddress.district !== address.district) {
      const nextZone = nextAddress.district?.startsWith("Dhaka") ? "dhaka" : "outside";
      setDeliveryZone(nextZone);
    }
  };

  const handlePlaceOrder = async () => {
    if (!hasItems) {
      toast.error("Your cart is empty.");
      return;
    }

    if (!customer.firstName.trim() || !customer.lastName.trim()) {
      toast.error("Please enter both your first and last name.");
      return;
    }

    if (!isValidBdMobile(normalizedCustomerPhone)) {
      toast.error("Please enter a valid 11-digit Bangladesh mobile number (e.g. 01712345678).");
      return;
    }

    if (isOtpRequired && !activeOtpToken) {
      setOtpErrorHighlight(true);
      toast.error(`Please verify your mobile number via ${requiredChannelLabel} OTP before placing your order.`);
      if (typeof document !== "undefined") {
        document.getElementById("checkout-otp-section")?.scrollIntoView({
          behavior: "smooth",
          block: "center",
        });
      }
      return;
    }

    if (customer.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(customer.email.trim())) {
      toast.error("Please enter a valid email address.");
      return;
    }

    if (!address.street.trim() || !address.thana.trim() || !address.postCode.trim()) {
      toast.error("Please complete your shipping street, thana, and post code.");
      return;
    }

    if (!enabledPayments.length) {
      toast.error("No payment methods are currently enabled for this delivery zone.");
      return;
    }

    setIsSubmitting(true);

    try {
      const idempotencyKey =
        typeof crypto !== "undefined" && crypto.randomUUID
          ? crypto.randomUUID()
          : `dm-order-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;

      const data = await apiFetch("/orders", {
        method: "POST",
        headers: {
          "Idempotency-Key": idempotencyKey,
        },
        body: {
          customer: {
            first_name: customer.firstName.trim(),
            last_name: customer.lastName.trim(),
            phone: customer.phone.trim(),
            email: customer.email.trim() || null,
          },
          address: {
            street: address.street.trim(),
            district: address.district,
            thana: address.thana.trim(),
            post_office: address.postOffice.trim() || null,
            post_code: address.postCode.trim(),
          },
          delivery_zone: deliveryZone,
          payment_method: effectivePaymentMethod,
          rider_note: riderNote.trim() || null,
          voucher_code: voucherCode || null,
          ...(isOtpRequired && activeOtpToken
            ? { otp_verification_token: activeOtpToken }
            : {}),
          items: items.map((item) => ({
            product_slug: item.slug || item.id,
            weight: item.weight || "250g",
            quantity: Number(item.quantity || 1),
          })),
        },
      });

      let orderResult = data?.order;

      if (
        data?.payment?.sandbox_mode === true &&
        data?.payment?.requires_action &&
        data?.payment?.sandbox_confirm_endpoint
      ) {
        try {
          const confirmData = await apiFetch(
            data.payment.sandbox_confirm_endpoint.replace(/^\/api\/v1/, ""),
            {
              method: "POST",
              body: {
                order_ref: orderResult.order_ref,
                gateway_payment_id: data.payment.gateway_payment_id,
                amount_bdt: orderResult.total_payable_bdt,
                status: "success",
                callback_token: data.payment.callback_token,
              },
            }
          );
          if (confirmData?.order_status) {
            orderResult = {
              ...orderResult,
              order_status: confirmData.order_status,
              payment_status: confirmData.payment_status,
            };
          }
        } catch {
          // keep created order even if sandbox callback step is deferred
        }
      }

      setPlacedOrder({
        orderRef: orderResult.order_ref,
        totalPayable: orderResult.total_payable_bdt,
        paymentMethod: orderResult.payment_method,
        orderStatus: orderResult.order_status || "confirmed",
        paymentStatus: orderResult.payment_status || "unpaid",
        redirectUrl: data?.payment?.redirect_url || null,
        customer,
        address,
      });

      trackEcommerceEvent("purchase", {
        transaction_id: orderResult.order_ref,
        currency: "BDT",
        value: Number(orderResult.total_payable_bdt || 0),
      });

      setOtpVerification(null);
      setOtpErrorHighlight(false);
      clearCart();
      toast.success(`Order ${orderResult.order_ref} confirmed!`);
    } catch (err) {
      if (err?.errors?.voucher_code) {
        await removeVoucher?.();
      }
      if (err?.errors?.otp_verification_token) {
        setOtpVerification(null);
        setOtpErrorHighlight(true);
        if (typeof document !== "undefined") {
          document.getElementById("checkout-otp-section")?.scrollIntoView({
            behavior: "smooth",
            block: "center",
          });
        }
      }
      toast.error(err?.message || "Failed to place order. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  };

  if (placedOrder) {
    const isPaid = placedOrder.paymentStatus === "paid";
    return (
      <section className="w-full bg-[#FAF9F5] font-jakarta py-10 sm:py-14 border-b border-[#EFECE6]">
        <div className="container px-4 sm:px-6 lg:px-8 max-w-2xl mx-auto">
          <CheckoutStepsHeader activeStep={4} />
          <div className="bg-white rounded-[24px] border border-[#ECE8DF] p-7 sm:p-9 text-center shadow-2xs">
            <span className="inline-flex items-center px-3 py-1 rounded-full bg-[#EEF5EE] text-[#1D4722] text-xs font-bold mb-4">
              {isPaid
                ? (checkoutCfg.thank_you_badge_paid || "✓ Payment & Harvest Receipt Confirmed")
                : (checkoutCfg.thank_you_badge_unpaid || "✓ Harvest Order Recorded")}
            </span>

            <h1 className="font-playfair text-3xl font-bold text-[#122911] mb-2">
              {checkoutCfg.thank_you_heading_prefix || "Thank You"}, {placedOrder.customer.firstName}!
            </h1>

            <p className="text-xs text-[#5C635A] mb-3">
              Order ID:{" "}
              <strong className="text-[#122911]">
                {placedOrder.orderRef}
              </strong>{" "}
              • Total Payable:{" "}
              <strong className="text-[#122911]">
                ৳{Number(placedOrder.totalPayable || 0).toLocaleString()} BDT
              </strong>
            </p>

            <div className="flex flex-wrap items-center justify-center gap-2 mb-6 text-[11px] font-bold">
              <span className="px-3 py-1 rounded-full bg-[#EEF5EE] text-[#1D4722] capitalize">
                Order: {placedOrder.orderStatus}
              </span>
              <span className="px-3 py-1 rounded-full bg-[#FDF2D6] text-[#8A5A14] capitalize">
                Payment: {placedOrder.paymentStatus} ({String(placedOrder.paymentMethod || "").toUpperCase()})
              </span>
            </div>

            {placedOrder.redirectUrl && placedOrder.paymentStatus === "pending" && (
              <div className="mb-5">
                <a
                  href={placedOrder.redirectUrl}
                  className="inline-flex items-center justify-center px-6 py-2.5 rounded-xl bg-[#0D3314] hover:bg-[#14471D] text-white text-xs font-bold"
                >
                  Complete Gateway Payment →
                </a>
              </div>
            )}

            <div className="flex flex-wrap items-center justify-center gap-3">
              <a
                href={`${API_BASE}/orders/${encodeURIComponent(placedOrder.orderRef)}/invoice?phone=${encodeURIComponent(placedOrder.customer.phone)}&download=1`}
                className="px-5 py-2.5 rounded-xl bg-[#F5A623] hover:bg-[#e59819] text-[#122911] text-xs font-bold"
              >
                ⬇ Download Invoice
              </a>
              <a
                href={`${API_BASE}/orders/${encodeURIComponent(placedOrder.orderRef)}/invoice?phone=${encodeURIComponent(placedOrder.customer.phone)}&print=1`}
                target="_blank"
                rel="noreferrer"
                className="px-5 py-2.5 rounded-xl border border-[#DCD7CC] bg-[#FAF9F5] hover:bg-[#F2EFE7] text-[#122911] text-xs font-bold"
              >
                🖨 Print Invoice
              </a>
              <button
                type="button"
                onClick={() => setPlacedOrder(null)}
                className="px-6 py-2.5 rounded-xl bg-[#122911] hover:bg-[#1B3B19] text-white text-xs font-bold cursor-pointer"
              >
                Back to Checkout
              </button>
            </div>
          </div>
        </div>
      </section>
    );
  }

 return (
    <section
      className={`${styles.page} w-full bg-[#FAF9F5] font-jakarta pt-6 pb-10 sm:py-12 border-b border-[#EFECE6]`}
    >
      <div className="container px-3 sm:px-6 lg:px-8 mx-auto">
        <CheckoutStepsHeader activeStep={2} />

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7 items-start">
          {/* Order Summary: Mobile-এ সবার উপরে */}
          <div className={`${styles.summary} lg:col-span-5 lg:col-start-8`}>
            <CheckoutOrderSummary
              items={items}
              onRemoveItem={removeItem}
              deliveryZone={deliveryZone}
              deliveryFee={shippingCost}
              discountAmount={discountAmount}
              voucherCode={voucherCode}
              onApplyVoucher={async (code) => {
                try {
                  const res = await applyVoucher(code);
                  toast.success(res?.message || `Voucher ${code} applied!`);
                  return true;
                } catch (err) {
                  toast.error(err?.message || "Invalid voucher code.");
                  return false;
                }
              }}
              onRemoveVoucher={async () => {
                await removeVoucher();
                toast.info("Voucher removed.");
              }}
              taxAmount={resolvedTax}
              vatPercent={vatPercent}
              totalPayable={totalPayable}
              onPlaceOrder={handlePlaceOrder}
              isSubmitting={isSubmitting}
              isOtpVerified={isOtpVerified}
              isOtpRequired={isOtpRequired}
            />
          </div>

          {/* Checkout Forms */}
          <div
            className={`${styles.forms} lg:col-span-7 lg:col-start-1 lg:row-start-1 space-y-4 sm:space-y-6`}
          >
            <CheckoutCustomerSection
              customer={customer}
              onChangeCustomer={setCustomer}
              isOtpVerified={isOtpVerified}
              otpErrorHighlight={otpErrorHighlight}
              onOtpVerified={(val) => {
                setOtpVerification(val);
                if (val?.token) setOtpErrorHighlight(false);
              }}
            />

            <CheckoutAddressSection
              address={address}
              onChangeAddress={handleAddressChange}
            />

            <CheckoutDeliveryAndPayment
              deliveryZone={deliveryZone}
              onChangeZone={setDeliveryZone}
              paymentMethod={effectivePaymentMethod}
              onChangePayment={setPaymentMethod}
              riderNote={riderNote}
              onChangeRiderNote={setRiderNote}
              totalPayable={totalPayable}
            />
          </div>
        </div>
      </div>

      {/* Mobile Sticky Order Bar — Above Bottom Nav */}
      <div
        className={`${styles.mobileOrderBar} lg:hidden bg-[#FAF9F5] border-t border-[#E6E2D8] px-3.5 py-2 shadow-md`}
      >
        <div
          className={`flex items-start gap-2 text-[10px] font-semibold mb-1.5 leading-snug ${
            hasItems && isOtpRequired
              ? isOtpVerified
                ? "text-[#1D4722]"
                : "text-[#8A5A14]"
              : "text-[#5C635A]"
          }`}
        >
          <span className="text-xs shrink-0 mt-0.5">
            {hasItems && isOtpRequired ? (isOtpVerified ? "✓" : "🔒") : "✺"}
          </span>
          <span>
            {hasItems && isOtpRequired
              ? isOtpVerified
                ? "Mobile number verified via OTP — ready to place order"
                : `Verify mobile number via ${requiredChannelLabel} OTP above to place order`
              : "100% Money-Back Freshness Guarantee if moisture seal is breached"}
          </span>
        </div>

        <div
          className={`${styles.mobileOrderInner} flex items-center justify-between gap-3`}
        >
          <div className="min-w-0 shrink-0">
            <p className="text-[10px] font-medium text-[#5C635A] leading-tight">
              Total Payable
            </p>
            <p className="text-xl font-extrabold text-[#122911] leading-tight">
              ৳{totalPayable.toLocaleString()}
            </p>
          </div>

          <button
            type="button"
            onClick={handlePlaceOrder}
            disabled={!hasItems || isSubmitting}
            className="flex-1 max-w-[240px] h-10 px-4 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer shrink-0"
          >
            <span><Image src={keyLogo} height={12} width={12} alt="logo"/></span>
            <span className="truncate">
              {isSubmitting ? "Processing..." : (checkoutCfg.place_order_label || "Confirm & Place Order")}
            </span>
            <span>→</span>
          </button>
        </div>
      </div>
    </section>
  );
};

export default CheckoutPage;