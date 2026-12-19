"use client";

import React from "react";
import Link from "next/link";
import { useSiteConfig } from "@/context/SiteConfigContext";

const CheckoutStepsHeader = ({ activeStep = 2 }) => {
  const { config } = useSiteConfig();
  const checkoutCfg = config?.pages?.checkout || {};

  const steps = [
    {
      id: 1,
      desktopLabel: checkoutCfg.step1_label || "Fruit Cart",
      mobileLabel: checkoutCfg.step1_label || "Fruit Cart",
      desktopIcon: "🛍",
    },
    {
      id: 2,
      desktopLabel: checkoutCfg.step2_label || "Shipping & Billing",
      mobileLabel: "Shipping",
      desktopIcon: "📍",
    },
    {
      id: 3,
      desktopLabel: checkoutCfg.step3_label || "MFS & Gateway",
      mobileLabel: "Payment",
      desktopIcon: "💳",
    },
    {
      id: 4,
      desktopLabel: checkoutCfg.step4_label || "Harvest Receipt",
      mobileLabel: "Receipt",
      desktopIcon: "✓",
    },
  ];

  return (
    <div className="font-jakarta mb-5 sm:mb-7">
      {/* MOBILE STEPPER (< lg) */}
      <div className="lg:hidden bg-white rounded-2xl border border-[#ECE8DF] px-3 py-3.5 mb-4 shadow-2xs">
        <div className="flex items-start justify-between">
          {steps.map((step, idx) => {
            const isCompleted = step.id < activeStep;
            const isCurrent = step.id === activeStep;

            return (
              <React.Fragment key={step.id}>
                {step.id === 1 ? (
                  <Link
                    href="/cart"
                    className="flex flex-col items-center text-center min-w-[54px] hover:opacity-80"
                  >
                    <span
                      className={`w-7 h-7 rounded-full text-[11px] font-extrabold inline-flex items-center justify-center mb-1 ${
                        isCompleted
                          ? "bg-[#122911] text-white"
                          : isCurrent
                          ? "bg-[#A87228] text-white"
                          : "bg-[#EFECE4] text-[#6A6F68]"
                      }`}
                    >
                      {isCompleted ? "✓" : step.id}
                    </span>
                    <span
                      className={`text-[10px] font-bold leading-tight ${
                        isCurrent
                          ? "text-[#A87228]"
                          : isCompleted
                          ? "text-[#122911]"
                          : "text-[#6A6F68]"
                      }`}
                    >
                      {step.mobileLabel}
                    </span>
                  </Link>
                ) : (
                  <div className="flex flex-col items-center text-center min-w-[54px]">
                    <span
                      className={`w-7 h-7 rounded-full text-[11px] font-extrabold inline-flex items-center justify-center mb-1 ${
                        isCompleted
                          ? "bg-[#122911] text-white"
                          : isCurrent
                          ? "bg-[#A87228] text-white"
                          : "bg-[#EFECE4] text-[#6A6F68]"
                      }`}
                    >
                      {isCompleted ? "✓" : step.id}
                    </span>
                    <span
                      className={`text-[10px] font-bold leading-tight ${
                        isCurrent
                          ? "text-[#A87228]"
                          : isCompleted
                          ? "text-[#122911]"
                          : "text-[#6A6F68]"
                      }`}
                    >
                      {step.mobileLabel}
                    </span>
                  </div>
                )}

                {idx < steps.length - 1 && (
                  <div
                    className={`h-[2px] flex-1 mt-3.5 mx-1 ${
                      step.id < activeStep ? "bg-[#122911]" : "bg-[#E2DDD2]"
                    }`}
                  />
                )}
              </React.Fragment>
            );
          })}
        </div>
      </div>

      {/* DESKTOP STEPPER (lg+) */}
      <div className="hidden lg:block bg-white rounded-2xl border border-[#ECE8DF] px-5 py-3 mb-7 shadow-2xs overflow-x-auto">
        <div className="checkout-steps-track flex items-center justify-between gap-3 min-w-[540px]">
          {steps.map((step, idx) => {
            const isCompleted = step.id < activeStep;
            const isCurrent = step.id === activeStep;

            return (
              <React.Fragment key={step.id}>
                {step.id === 1 ? (
                  <Link
                    href="/cart"
                    className="flex items-center gap-2 shrink-0 hover:opacity-80"
                  >
                    <span
                      className={`w-6 h-6 rounded-full text-[10px] font-bold inline-flex items-center justify-center ${
                        isCompleted
                          ? "bg-[#122911] text-white"
                          : isCurrent
                          ? "bg-[#EEF5EE] text-[#122911] border border-[#122911]"
                          : "bg-[#F4F2EC] text-[#8A8F87]"
                      }`}
                    >
                      {isCompleted ? "✓" : step.desktopIcon}
                    </span>
                    <span
                      className={`text-[11px] font-bold ${
                        isCurrent || isCompleted
                          ? "text-[#122911]"
                          : "text-[#8A8F87]"
                      }`}
                    >
                      {step.desktopLabel}
                    </span>
                  </Link>
                ) : (
                  <div className="flex items-center gap-2 shrink-0">
                    <span
                      className={`w-6 h-6 rounded-full text-[10px] font-bold inline-flex items-center justify-center ${
                        isCompleted
                          ? "bg-[#122911] text-white"
                          : isCurrent
                          ? "bg-[#EEF5EE] text-[#122911] border border-[#122911]"
                          : "bg-[#F4F2EC] text-[#8A8F87]"
                      }`}
                    >
                      {isCompleted ? "✓" : step.desktopIcon}
                    </span>
                    <span
                      className={`text-[11px] font-bold ${
                        isCurrent || isCompleted
                          ? "text-[#122911]"
                          : "text-[#8A8F87]"
                      }`}
                    >
                      {step.desktopLabel}
                    </span>
                  </div>
                )}

                {idx < steps.length - 1 && (
                  <div className="h-[1px] flex-1 bg-[#EAE6DC] min-w-[24px]" />
                )}
              </React.Fragment>
            );
          })}
        </div>
      </div>

      {/* MOBILE DISPATCH PILL (< lg) */}
      <div className="lg:hidden mb-2.5">
        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#0D3314] text-white text-[10px] font-bold">
          <span>🚚</span>
          <span>{checkoutCfg.dispatch_pill || "Dispatching within 14 hours • Nitrogen Packed"}</span>
        </span>
      </div>

      {/* Main Title & Hub Dispatch Pill */}
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
          <p className="hidden lg:block text-[9.5px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-1.5">
            {checkoutCfg.eyebrow || "DIRECT FROM ORCHARD LAB"}
          </p>
          <h1 className="font-playfair text-[28px] sm:text-4xl font-bold text-[#122911] leading-tight mb-1.5">
            {checkoutCfg.heading || "Finalize Your Harvest Order"}
          </h1>
          <p className="text-[11px] sm:text-xs text-[#5C635A] leading-relaxed">
            {checkoutCfg.subtitle || "Carefully packaged inside oxygen-barrier metallic foils with natural nitrogen flushing."}
          </p>
        </div>

        <div className="hidden lg:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#FDF8EC] border border-[#EFE3C2] text-[10.5px] text-[#5C635A] shrink-0">
          <span className="text-[#8B5E2B]">🚚</span>
          <span>{checkoutCfg.dispatch_pill || "Dispatching within 14 hours from Tejgaon Hub"}</span>
        </div>
      </div>
    </div>
  );
};

export default CheckoutStepsHeader;