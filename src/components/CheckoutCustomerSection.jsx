"use client";

import React, { useEffect, useRef, useState } from "react";
import { toast } from "react-toastify";
import { apiFetch } from "@/lib/api";
import { useSiteConfig } from "@/context/SiteConfigContext";

export const normalizeBdPhone = (raw) => {
  const digits = String(raw || "").trim().replace(/\D+/g, "");
  if (!digits) return "";
  if (digits.startsWith("8801") && digits.length === 13) return `+${digits}`;
  if (digits.startsWith("01") && digits.length === 11) return `+88${digits}`;
  if (digits.startsWith("1") && digits.length === 10) return `+880${digits}`;
  return `+${digits}`;
};

export const isValidBdMobile = (normalized) =>
  /^\+8801[3-9]\d{8}$/.test(normalized);

const formatLocalPhone = (raw) =>
  String(raw || "")
    .trim()
    .replace(/\D+/g, "")
    .replace(/^(?:880|0)/, "");

const CheckoutCustomerSection = ({
  customer,
  onChangeCustomer,
  onOtpVerified,
  isOtpVerified = false,
  otpErrorHighlight = false,
}) => {
  const { config } = useSiteConfig();
  const checkoutCfg = config?.pages?.checkout || {};
  const smsCfg = config?.sms || {};
  const smsOtpEnabled = smsCfg.otp_enabled !== false;
  const whatsappOtpEnabled = Boolean(smsCfg.whatsapp_enabled);
  const availableChannels = [
    smsOtpEnabled ? "SMS" : null,
    whatsappOtpEnabled ? "WhatsApp" : null,
  ].filter(Boolean);
  const isOtpEnabled = availableChannels.length > 0;
  const activeChannels = availableChannels;

  const [channel, setChannel] = useState("SMS");
  const effectiveChannel = activeChannels.includes(channel)
    ? channel
    : activeChannels[0] || "SMS";
  const isVerified = Boolean(isOtpVerified);
  const [otpDigits, setOtpDigits] = useState(["", "", "", "", "", ""]);
  const [mobileOtp, setMobileOtp] = useState("");
  const [otpSent, setOtpSent] = useState(false);
  const [isSendingOtp, setIsSendingOtp] = useState(false);
  const [isVerifyingOtp, setIsVerifyingOtp] = useState(false);
  const [resendCooldown, setResendCooldown] = useState(0);
  const otpInputRefs = useRef([]);

  useEffect(() => {
    if (resendCooldown <= 0) return undefined;
    const timer = setInterval(() => {
      setResendCooldown((prev) => (prev <= 1 ? 0 : prev - 1));
    }, 1000);
    return () => clearInterval(timer);
  }, [resendCooldown]);

  const handleFieldChange = (field, value) => {
    onChangeCustomer({ ...customer, [field]: value });
    if (field === "phone") {
      setOtpSent(false);
      setResendCooldown(0);
      setOtpDigits(["", "", "", "", "", ""]);
      setMobileOtp("");
      onOtpVerified?.(null);
    }
  };

  const handleOtpChange = (index, val) => {
    const digitsOnly = val.replace(/\D/g, "");
    if (!digitsOnly) {
      const next = [...otpDigits];
      next[index] = "";
      setOtpDigits(next);
      return;
    }

    const next = [...otpDigits];
    if (digitsOnly.length > 1) {
      // Handle autofill or multi-character input into a single box
      const chars = digitsOnly.slice(0, 6 - index).split("");
      chars.forEach((ch, offset) => {
        next[index + offset] = ch;
      });
      setOtpDigits(next);
      const focusIdx = Math.min(5, index + chars.length);
      otpInputRefs.current[focusIdx]?.focus();
      return;
    }

    next[index] = digitsOnly;
    setOtpDigits(next);
    if (index < 5) {
      const nextInput = otpInputRefs.current[index + 1];
      if (nextInput) {
        nextInput.focus();
        nextInput.select?.();
      }
    }
  };

  const handleOtpKeyDown = (index, e) => {
    if (e.key === "Backspace") {
      if (!otpDigits[index] && index > 0) {
        e.preventDefault();
        const next = [...otpDigits];
        next[index - 1] = "";
        setOtpDigits(next);
        otpInputRefs.current[index - 1]?.focus();
      }
      return;
    }
    if (e.key === "ArrowLeft" && index > 0) {
      e.preventDefault();
      otpInputRefs.current[index - 1]?.focus();
      return;
    }
    if (e.key === "ArrowRight" && index < 5) {
      e.preventDefault();
      otpInputRefs.current[index + 1]?.focus();
      return;
    }
    if (e.key === "Enter") {
      e.preventDefault();
      handleVerifyOtp();
    }
  };

  const handleOtpPaste = (index, e) => {
    const pasted = (e.clipboardData?.getData("text") || "").replace(/\D/g, "");
    if (!pasted) return;
    e.preventDefault();
    const chars = pasted.slice(0, 6).split("");
    const startIdx = pasted.length >= 6 ? 0 : index;
    const next = [...otpDigits];
    chars.forEach((ch, offset) => {
      if (startIdx + offset < 6) {
        next[startIdx + offset] = ch;
      }
    });
    setOtpDigits(next);
    const focusIdx = Math.min(5, startIdx + chars.length - 1);
    otpInputRefs.current[focusIdx]?.focus();
  };

  const handleSendOtp = async (overrideChannel = null) => {
    if (!isOtpEnabled) return;
    const normalizedPhone = normalizeBdPhone(customer.phone);
    if (!isValidBdMobile(normalizedPhone)) {
      toast.error(
        "Please enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678)."
      );
      return;
    }
    const activeChannel = overrideChannel || effectiveChannel;
    setIsSendingOtp(true);
    try {
      const res = await apiFetch("/otp/send", {
        method: "POST",
        body: {
          phone: customer.phone.trim(),
          channel: activeChannel.toLowerCase(),
        },
      });
      setOtpSent(true);
      onOtpVerified?.(null);
      setResendCooldown(30);
      setOtpDigits(["", "", "", "", "", ""]);
      setMobileOtp("");
      const devHint = res?.dev_otp ? ` (Code: ${res.dev_otp})` : "";
      toast.success(`${res?.message || "OTP sent!"}${devHint}`);
      setTimeout(() => {
        otpInputRefs.current[0]?.focus();
      }, 40);
    } catch (err) {
      toast.error(err?.message || "Could not send OTP.");
    } finally {
      setIsSendingOtp(false);
    }
  };

  const handleVerifyOtp = async () => {
    if (!isOtpEnabled) return;
    const code = (mobileOtp.trim() || otpDigits.join("")).trim();
    if (code.length < 4) {
      toast.error("Please enter the 6-digit verification code.");
      return;
    }
    setIsVerifyingOtp(true);
    try {
      const res = await apiFetch("/otp/verify", {
        method: "POST",
        body: {
          phone: customer.phone.trim(),
          code,
        },
      });
      if (res?.verified && res?.verification_token) {
        setOtpSent(false);
        setOtpDigits(["", "", "", "", "", ""]);
        setMobileOtp("");
        onOtpVerified?.({
          token: res.verification_token,
          phone: normalizeBdPhone(customer.phone),
          channel: effectiveChannel.toLowerCase(),
        });
        toast.success(res?.message || "Mobile number verified!");
      }
    } catch (err) {
      toast.error(err?.message || "Invalid verification code.");
    } finally {
      setIsVerifyingOtp(false);
    }
  };

  return (
    <div className="bg-white rounded-[20px] border border-[#ECE8DF] p-4 sm:p-6 shadow-2xs font-jakarta">
      {/* Section Header */}
      <div className="flex items-start justify-between gap-3 mb-4 sm:mb-5">
        <div className="flex items-center lg:items-start gap-2.5 sm:gap-3">
          <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#0D3314] lg:bg-[#EEF5EE] text-white lg:text-[#1D4722] flex items-center justify-center text-xs font-extrabold shrink-0 lg:mt-0.5">
            <span className="lg:hidden">1</span>
            <span className="hidden lg:inline">👤</span>
          </div>
          <div>
            <h2 className="font-playfair text-lg sm:text-xl font-bold text-[#122911] leading-snug">
              <span className="hidden lg:inline">1. </span>{checkoutCfg.contact_title || "Customer Contact"}
            </h2>
            <p className="hidden lg:block text-[11px] text-[#6A6F68]">
              {checkoutCfg.contact_subtitle || "Rider phone verification & order confirmation receipt."}
            </p>
          </div>
        </div>

        <span className="hidden lg:inline-block px-2.5 py-0.5 rounded-md bg-[#EEF5EE] text-[#1D4722] text-[9.5px] font-bold shrink-0">
          Required
        </span>
      </div>

      {/* First Name & Last Name */}
      <div className="grid grid-cols-2 gap-3 sm:gap-3.5 mb-4">
        <div>
          <label
            htmlFor="checkout-first-name"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            First Name{" "}
            <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
            <span className="hidden lg:inline text-[#B91C1C]">*</span>
          </label>
          <input
            id="checkout-first-name"
            type="text"
            value={customer.firstName}
            onChange={(e) => handleFieldChange("firstName", e.target.value)}
            placeholder="Tanvir"
            className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
            required
          />
        </div>

        <div>
          <label
            htmlFor="checkout-last-name"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            Last Name{" "}
            <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
            <span className="hidden lg:inline text-[#B91C1C]">*</span>
          </label>
          <input
            id="checkout-last-name"
            type="text"
            value={customer.lastName}
            onChange={(e) => handleFieldChange("lastName", e.target.value)}
            placeholder="Ahmed"
            className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
            required
          />
        </div>
      </div>

      {/* Mobile Number (plain when OTP disabled) OR Phone Notification & OTP Box */}
      {isOtpEnabled ? (
        <div
          id="checkout-otp-section"
          className={`rounded-2xl border p-3.5 sm:p-4 mb-4 transition-colors ${
            otpErrorHighlight && !isVerified
              ? "border-[#DC2626] ring-2 ring-[#FEE2E2] bg-[#FFFDFD]"
              : "bg-[#FAF9F5] border-[#ECE8DF]"
          }`}
        >
        <div className="flex items-start lg:items-center justify-between gap-2 mb-3">
          <div className="flex items-start lg:items-center gap-2">
            <span className="text-[#1D4722] lg:text-[#8B5E2B] text-xs mt-0.5 lg:mt-0">
              📱
            </span>
            <div>
              <p className="text-[11px] font-bold text-[#122911]">
                {checkoutCfg.otp_box_title || "Phone Verification (Rider Call & OTP)"}
              </p>
              <p className="hidden lg:block text-[9.5px] text-[#6A6F68]">
                {checkoutCfg.otp_box_subtitle || "Our dispatch rider contacts this number right before arrival."}
              </p>
            </div>
          </div>

          {isVerified ? (
            <span className="px-2.5 py-0.5 rounded-full bg-[#EEF5EE] border border-[#86C78A] text-[#1D4722] text-[10px] font-extrabold shrink-0">
              ✓ Verified
            </span>
          ) : (
            <span className="px-2 py-0.5 rounded-md bg-[#FDF2D6] text-[#8A5A14] text-[9px] font-bold shrink-0">
              Required to Place Order
            </span>
          )}
        </div>

        {/* Mobile Number Input + Send Code / Send OTP / Verified Badge */}
        <div className="mb-3">
          <label
            htmlFor="checkout-phone"
            className="block text-[10px] font-bold text-[#1A1D19] mb-1"
          >
            Mobile Number <span className="text-[#B91C1C]">*</span>
          </label>
          <div className="flex items-center gap-2">
            <div className="flex-1 flex items-center bg-white border border-[#E2DDD2] rounded-xl px-3 h-10 min-w-0">
              <span className="text-[11px] font-bold text-[#122911] pr-2 mr-2 border-r border-[#EAE6DC] shrink-0">
                <span className="hidden lg:inline">🇧🇩 </span>+880
              </span>
              <input
                id="checkout-phone"
                type="tel"
                value={customer.phone}
                onChange={(e) => handleFieldChange("phone", e.target.value)}
                placeholder="1712345678"
                className="w-full text-xs font-medium text-[#122911] placeholder-[#9BA098] focus:outline-none"
                required
              />
            </div>

            {isVerified ? (
              <span className="h-10 px-3.5 sm:px-4 rounded-xl bg-[#EEF5EE] border border-[#86C78A] text-[#1D4722] text-[11px] font-extrabold shrink-0 inline-flex items-center gap-1.5">
                ✓ Verified
              </span>
            ) : (
              <button
                type="button"
                onClick={() => handleSendOtp()}
                disabled={isSendingOtp || resendCooldown > 0}
                className="h-10 px-3.5 sm:px-4 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:opacity-60 text-white text-[10.5px] sm:text-[11px] font-bold shrink-0 transition-colors cursor-pointer disabled:cursor-not-allowed inline-flex items-center gap-1.5"
              >
                <span className="lg:hidden">✉</span>
                <span className="lg:hidden">
                  {isSendingOtp
                    ? "Sending..."
                    : resendCooldown > 0
                    ? `Wait ${resendCooldown}s`
                    : "Send Code"}
                </span>
                <span className="hidden lg:inline">
                  {isSendingOtp
                    ? "Sending..."
                    : resendCooldown > 0
                    ? `Resend (${resendCooldown}s)`
                    : "Send OTP"}
                </span>
              </button>
            )}
          </div>
        </div>

        {isVerified ? (
          <div className="rounded-xl bg-[#EEF5EE] border border-[#BFE0C1] px-3.5 py-2.5 flex items-center justify-between gap-2">
            <div className="flex items-center gap-2 text-xs font-bold text-[#16401B]">
              <span className="w-5 h-5 rounded-full bg-[#1D4722] text-white inline-flex items-center justify-center text-[10px] shrink-0">
                ✓
              </span>
              <span>
                Verified — +880 {formatLocalPhone(customer.phone)} confirmed for delivery
              </span>
            </div>
            <span className="text-[10px] font-semibold text-[#1D4722] shrink-0">
              Ready to order
            </span>
          </div>
        ) : (
          <>
            {/* Channel Selector + Status */}
            <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
              <div className="flex items-center gap-1.5 sm:gap-2">
                <span className="text-[10px] text-[#6A6F68]">Receive code via:</span>
                {activeChannels.map((mode) => (
                  <button
                    key={mode}
                    type="button"
                    onClick={() => setChannel(mode)}
                    className={`px-2.5 py-1 rounded-md text-[10px] font-bold border transition-colors cursor-pointer ${
                      effectiveChannel === mode
                        ? "bg-[#EEF5EE] lg:bg-[#122911] text-[#1D4722] lg:text-white border-[#86C78A] lg:border-[#122911]"
                        : "bg-white text-[#4E544C] border-[#E2DDD2] hover:border-[#C8C2B4]"
                    }`}
                  >
                    {mode === "WhatsApp" ? "💬 WhatsApp" : `✉ ${mode}`}
                  </button>
                ))}
              </div>

              {otpSent ? (
                <span className="text-[9.5px] font-semibold text-[#1D4722]">
                  OTP sent via {effectiveChannel}
                </span>
              ) : null}
            </div>

            {/* MOBILE OTP ROW (< lg) */}
            <div className="lg:hidden flex items-center gap-2.5 mb-2.5">
              <input
                type="text"
                inputMode="numeric"
                maxLength={6}
                value={mobileOtp}
                onChange={(e) => {
                  setMobileOtp(e.target.value.replace(/\D/g, "").slice(0, 6));
                }}
                placeholder="••••••"
                aria-label="6-digit OTP code"
                className="mobile-otp-input flex-1 min-w-0 h-10 px-3.5 rounded-xl bg-white border border-[#DCD7CC] text-center text-xs font-bold tracking-[0.25em] text-[#122911] placeholder-[#9BA098] focus:outline-none focus:border-[#122911]"
              />

              <button
                type="button"
                onClick={handleVerifyOtp}
                disabled={isVerifyingOtp}
                className="h-10 px-4 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:opacity-60 text-white text-xs font-bold shrink-0 cursor-pointer inline-flex items-center justify-center gap-1.5"
              >
                <span>✓</span>
                <span>{isVerifyingOtp ? "Verifying..." : "Verify"}</span>
              </button>
            </div>

            {/* DESKTOP 6-DIGIT OTP INPUT + VERIFY (lg+) */}
            <div className="hidden lg:block pt-3 border-t border-[#EAE6DC]">
              <div className="flex items-center justify-between gap-2 mb-2">
                <label className="text-[10px] font-bold text-[#1A1D19]">
                  Enter 6-digit verification code
                </label>
                {otpSent ? (
                  <span className="text-[9.5px] text-[#7A7E78]">
                    {effectiveChannel} code sent to +880 {formatLocalPhone(customer.phone) || "1712345678"}
                  </span>
                ) : (
                  <span className="text-[9.5px] text-[#7A7E78]">
                    Click Send OTP to receive your 6-digit code
                  </span>
                )}
              </div>

              <div className="flex flex-wrap items-center gap-2">
                <div className="flex items-center gap-1.5">
                  {otpDigits.map((digit, idx) => (
                    <input
                      key={idx}
                      ref={(el) => {
                        otpInputRefs.current[idx] = el;
                      }}
                      type="text"
                      inputMode="numeric"
                      autoComplete={idx === 0 ? "one-time-code" : "off"}
                      maxLength={6}
                      value={digit}
                      onChange={(e) => handleOtpChange(idx, e.target.value)}
                      onKeyDown={(e) => handleOtpKeyDown(idx, e)}
                      onPaste={(e) => handleOtpPaste(idx, e)}
                      aria-label={`OTP digit ${idx + 1}`}
                      className="w-9 h-10 rounded-lg bg-white border border-[#DCD7CC] focus:border-[#122911] text-center text-xs font-extrabold text-[#122911] focus:outline-none"
                    />
                  ))}
                </div>

                <button
                  type="button"
                  onClick={handleVerifyOtp}
                  disabled={isVerifyingOtp}
                  className="h-10 px-4 rounded-xl bg-[#0D3314] hover:bg-[#14471D] disabled:opacity-60 text-white text-[11px] font-bold transition-colors cursor-pointer"
                >
                  {isVerifyingOtp ? "Verifying..." : "✓ Verify"}
                </button>
              </div>
            </div>

            <p className="text-[9.5px] text-[#7A7E78] mt-1.5">
              Didn&apos;t receive code?{" "}
              <button
                type="button"
                onClick={() => handleSendOtp()}
                disabled={isSendingOtp || resendCooldown > 0}
                className="font-bold text-[#8A5A14] lg:text-[#122911] underline underline-offset-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {resendCooldown > 0
                  ? `Resend ${effectiveChannel} (${resendCooldown}s)`
                  : `Resend ${effectiveChannel}`}
              </button>
              {activeChannels.length > 1 && (
                <>
                  {" "}•{" "}
                  <button
                    type="button"
                    onClick={() => {
                      const nextChannel = effectiveChannel === "WhatsApp" ? "SMS" : "WhatsApp";
                      setChannel(nextChannel);
                      if (resendCooldown === 0 && !isSendingOtp) {
                        handleSendOtp(nextChannel);
                      }
                    }}
                    disabled={isSendingOtp || resendCooldown > 0}
                    className="font-bold text-[#1D4722] lg:text-[#5C635A] underline underline-offset-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    Send via {effectiveChannel === "WhatsApp" ? "SMS" : "WhatsApp"}
                  </button>
                </>
              )}
            </p>
          </>
        )}
        </div>
      ) : (
        <div className="mb-4">
          <label
            htmlFor="checkout-phone"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            Mobile Number{" "}
            <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
            <span className="hidden lg:inline text-[#B91C1C]">*</span>
          </label>
          <div className="flex items-center rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus-within:border-[#122911] focus-within:bg-white px-3.5 h-10 transition-colors">
            <span className="text-[11px] font-bold text-[#122911] pr-2.5 mr-2.5 border-r border-[#EAE6DC] shrink-0">
              <span className="hidden lg:inline">🇧🇩 </span>+880
            </span>
            <input
              id="checkout-phone"
              type="tel"
              value={customer.phone}
              onChange={(e) => handleFieldChange("phone", e.target.value)}
              placeholder="1712345678"
              className="w-full text-xs font-medium text-[#122911] placeholder-[#9BA098] bg-transparent focus:outline-none"
              required
            />
          </div>
          <p className="text-[9.5px] text-[#7A7E78] mt-1.5">
            {checkoutCfg.otp_box_subtitle || "Our dispatch rider contacts this number right before arrival."}
          </p>
        </div>
      )}

      {/* Email Address */}
      <div>
        <label
          htmlFor="checkout-email"
          className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
        >
          <span className="lg:hidden">
            {checkoutCfg.email_label || "Email Address (For BSTI Tax Invoice)"}
          </span>
          <span className="hidden lg:inline">
            {checkoutCfg.email_label || "Email Address (For Tax Invoice)"}{" "}
            <span className="text-[#B91C1C]">*</span>
          </span>
        </label>
        <input
          id="checkout-email"
          type="email"
          value={customer.email}
          onChange={(e) => handleFieldChange("email", e.target.value)}
          placeholder="tanvir.ahmed@example.com"
          className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
          required
        />
        <p className="hidden lg:block text-[9.5px] text-[#7A7E78] mt-1.5">
          {checkoutCfg.email_help || "Digital BSTI quality certificate & official invoice sent here."}
        </p>
      </div>
    </div>
  );
};

export default CheckoutCustomerSection;