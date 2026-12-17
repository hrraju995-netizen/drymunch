"use client";

import React, { useEffect, useRef, useState } from "react";

const statusIcon = (type) => {
  if (type === "cross") {
    return (
      <span className="inline-flex items-center justify-center w-4 h-4 sm:w-5 sm:h-5 rounded-full border border-[#C62828] text-[#C62828] text-[9px] sm:text-[11px] font-bold shrink-0 mt-0.5 transition-colors duration-300 group-hover:border-[#F5A623] group-hover:text-[#F5A623]">
        ✕
      </span>
    );
  }
  if (type === "check") {
    return (
      <span className="inline-flex items-center justify-center w-4 h-4 sm:w-5 sm:h-5 rounded-full text-[#2E7D32] text-xs sm:text-sm font-bold shrink-0 mt-0.5 transition-colors duration-300 group-hover:text-[#F5A623]">
        ✓
      </span>
    );
  }
  if (type === "dash") {
    return (
      <span className="inline-flex items-center justify-center w-4 h-4 sm:w-5 sm:h-5 text-[#7A6A4F] text-xs sm:text-sm font-bold shrink-0 mt-0.5 transition-colors duration-300 group-hover:text-[#E5B567]">
        —
      </span>
    );
  }
  return (
    <span className="inline-flex items-center justify-center w-4 h-4 sm:w-5 sm:h-5 text-[#F5A623] text-xs sm:text-sm shrink-0 mt-0.5">
      ✦
    </span>
  );
};

const topBadgeIcon = (type) => {
  if (type === "cross-circle") {
    return (
      <span className="inline-flex items-center justify-center w-5 h-5 sm:w-6 sm:h-6 rounded-full border border-[#C62828]/60 text-[#C62828] text-[10px] sm:text-xs font-bold shrink-0 transition-colors duration-300 group-hover:border-[#F5A623]/70 group-hover:text-[#F5A623]">
        ✕
      </span>
    );
  }
  if (type === "minus-circle") {
    return (
      <span className="inline-flex items-center justify-center w-5 h-5 sm:w-6 sm:h-6 rounded-full border border-[#8A6D3B]/60 text-[#8A6D3B] text-[10px] sm:text-xs font-bold shrink-0 transition-colors duration-300 group-hover:border-[#F5A623]/70 group-hover:text-[#F5A623]">
        −
      </span>
    );
  }
  return null;
};

const AdvancedFreezeCrad = ({ item }) => {
  const targetPercent = Number(item.integrityPercent) || 0;
  const [countValue, setCountValue] = useState(targetPercent);
  const [isHovered, setIsHovered] = useState(false);
  const [isResetting, setIsResetting] = useState(false);

  const frameRef = useRef(null);

  const clearTimers = () => {
    if (frameRef.current) {
      cancelAnimationFrame(frameRef.current);
      frameRef.current = null;
    }
  };

  const startCountAnimation = (duration = 800) => {
    clearTimers();
    setIsResetting(true);
    setCountValue(0);

    frameRef.current = requestAnimationFrame(() => {
      frameRef.current = requestAnimationFrame(() => {
        setIsResetting(false);
        const startTime = performance.now();

        const step = (now) => {
          const elapsed = now - startTime;
          const progress = Math.min(elapsed / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          const current = Math.round(eased * targetPercent);

          setCountValue(current);

          if (progress < 1) {
            frameRef.current = requestAnimationFrame(step);
          } else {
            setCountValue(targetPercent);
          }
        };

        frameRef.current = requestAnimationFrame(step);
      });
    });
  };

  const handleMouseEnter = () => {
    setIsHovered(true);
    startCountAnimation(800);
  };

  const handleMouseLeave = () => {
    setIsHovered(false);
    clearTimers();
    setIsResetting(false);
    setCountValue(targetPercent);
  };

  useEffect(() => {
    return () => clearTimers();
  }, []);

  return (
    <article
      onMouseEnter={handleMouseEnter}
      onMouseLeave={handleMouseLeave}
      className="group relative w-full h-full flex flex-col justify-between rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-7 border border-[#EAE6DC] bg-white text-[#1A1D19] shadow-2xs transition-all duration-300 ease-out hover:-translate-y-1 hover:border-[#1B4A22] hover:bg-gradient-to-br hover:from-[#0C2E11] hover:via-[#08210B] hover:to-[#041406] hover:text-white hover:shadow-xl"
    >
      <div>
        {/* Top Row: Category Label + Badge / Icon */}
        <div className="flex items-start sm:items-center justify-between gap-2 mb-3.5 sm:mb-5">
          <span className="text-[9.5px] sm:text-[11px] font-bold uppercase tracking-[0.07em] sm:tracking-[0.09em] leading-tight text-[#7A7E78] transition-colors duration-300 group-hover:text-[#B8C7BA]">
            {item.tag}
          </span>

          {item.badge ? (
            <span className="inline-flex items-center px-2 sm:px-3 py-0.5 sm:py-1 rounded-full text-[9.5px] sm:text-[11px] font-bold whitespace-nowrap shrink-0 bg-[#F7E5B7] text-[#7D531E] transition-colors duration-300 group-hover:bg-[#E8A825] group-hover:text-[#112412]">
              {item.badge}
            </span>
          ) : (
            topBadgeIcon(item.topIcon)
          )}
        </div>

        {/* Title (Playfair Display) */}
        <h3 className="font-playfair text-lg sm:text-2xl lg:text-[26px] font-bold text-[#122911] leading-snug mb-2 sm:mb-2.5 transition-colors duration-300 group-hover:text-white">
          {item.title}
        </h3>

        {/* Subtitle */}
        <p className="text-[11px] sm:text-[13.5px] text-[#5C635A] leading-relaxed mb-4 sm:mb-6 transition-colors duration-300 group-hover:text-[#C8D4C9]">
          {item.subtitle}
        </p>

        {/* Feature Points */}
        <ul className="space-y-2.5 sm:space-y-3.5 mb-5 sm:mb-7">
          {item.points.map((point, idx) => (
            <li
              key={idx}
              className="flex items-start gap-2 sm:gap-2.5 text-[11px] sm:text-[13.5px] leading-snug"
            >
              {statusIcon(point.icon)}
              <span className="text-[#2B3029] transition-colors duration-300 group-hover:text-[#E6EFE7]">
                {point.boldPrefix && (
                  <strong className="font-semibold text-[#122911] transition-colors duration-300 group-hover:text-[#F7B93E]">
                    {point.boldPrefix}{" "}
                  </strong>
                )}
                {point.text}
              </span>
            </li>
          ))}
        </ul>
      </div>

      {/* Bottom Nutrient Integrity Box */}
      <div className="rounded-xl sm:rounded-2xl bg-[#F6F5F0] p-3 sm:p-4 border border-[#ECE9E0] transition-colors duration-300 group-hover:bg-[#133818]/70 group-hover:border-[#25592C]">
        <div className="flex items-center justify-between text-[10px] sm:text-[11px] font-medium text-[#6A6F68] mb-1.5 sm:mb-2 transition-colors duration-300 group-hover:text-[#B9C9BB]">
          <span>Nutrient Integrity</span>
          <span
            className={`font-jakarta text-[11px] sm:text-xs font-extrabold transition-colors duration-300 ${
              isHovered ? "text-[#F5A623]" : "text-[#1A1D19]"
            }`}
          >
            {countValue}%
          </span>
        </div>

        {/* Progress Bar Fill synced with countValue */}
        <div className="w-full h-1.5 sm:h-2 rounded-full bg-[#E3E0D8] overflow-hidden mb-2 sm:mb-2.5 transition-colors duration-300 group-hover:bg-[#234E29]">
          <div
            className={`h-full rounded-full bg-[#6E736C] group-hover:bg-[#F5A623] ${
              isResetting
                ? "transition-none"
                : "transition-[width] duration-75 ease-linear"
            }`}
            style={{ width: `${countValue}%` }}
          />
        </div>

        {/* Bottom Caption */}
        <p className="text-[11px] sm:text-xs font-bold text-[#1A1D19] leading-snug transition-colors duration-300 group-hover:text-[#F5A623]">
          {item.integrityLabel}
        </p>
      </div>
    </article>
  );
};

export default AdvancedFreezeCrad;