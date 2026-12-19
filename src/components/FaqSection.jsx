
"use client";

import React, { useEffect, useState } from "react";
import { faqData } from "./../data/faqData";
import { apiFetch } from "@/lib/api";

const FaqSection = ({ data = faqData, headingConfig = null }) => {
  const [openId, setOpenId] = useState(null);
  const [faqItems, setFaqItems] = useState(data.items);
  const eyebrow = headingConfig?.eyebrow || data.eyebrow;
  const headingLine1 = headingConfig?.heading_1 || data.headingLine1;
  const headingLine2 = headingConfig?.heading_2 || data.headingLine2;
  const subtitle = headingConfig?.subtitle || data.subtitle;

  useEffect(() => {
    let active = true;
    apiFetch("/faqs")
      .then((res) => {
        if (active && Array.isArray(res?.items) && res.items.length > 0) {
          setFaqItems(res.items);
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, []);

  const handleToggle = (id) => {
    setOpenId((prev) => (prev === id ? null : id));
  };

  return (
    <section className="w-full bg-[#FAF9F5] font-jakarta py-10 sm:py-14 md:py-16 lg:py-16 xl:py-20">
      <div className="container px-3.5 sm:px-5 md:px-6 lg:px-8">
        <div className="max-w-[760px] mx-auto">

          {/* Centered Header */}
          <div className="text-center max-w-[560px] mx-auto mb-7 sm:mb-9 md:mb-10 lg:mb-10 xl:mb-11">
            <p className="text-[9px] sm:text-[9.5px] md:text-[10px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-2">
              {eyebrow}
            </p>

            <h2 className="font-playfair text-[25px] min-[400px]:text-[28px] sm:text-[32px] md:text-[34px] lg:text-[40px] font-bold text-[#122911] leading-[1.15] tracking-tight mb-2.5">
              {headingLine1}
              <br />
              {headingLine2}
            </h2>

            <p className="text-[11px] sm:text-[11.5px] md:text-[12px] lg:text-[12.5px] text-[#6A6F68] leading-[1.6] max-w-[480px] mx-auto">
              {subtitle}
            </p>
          </div>

          {/* Smooth Accordion List */}
          <div className="space-y-2 sm:space-y-2.5">
            {faqItems.map((item) => {
              const isOpen = openId === item.id;

              return (
                <div
                  key={item.id}
                  className={`bg-white rounded-[10px] sm:rounded-[12px] border transition-colors duration-200 shadow-2xs ${
                    isOpen
                      ? "border-[#D6CFC0]"
                      : "border-[#ECE8DF] hover:border-[#DCD5C7]"
                  }`}
                >
                  <button
                    type="button"
                    onClick={() => handleToggle(item.id)}
                    aria-expanded={isOpen}
                    aria-controls={`faq-panel-${item.id}`}
                    className="w-full px-3.5 min-[400px]:px-4 sm:px-5 md:px-6 py-3.5 sm:py-[15px] md:py-[17px] flex items-center justify-between gap-3 sm:gap-4 text-left cursor-pointer"
                  >
                    <span className="font-playfair text-[12.5px] min-[400px]:text-[13px] sm:text-[14px] md:text-[15px] font-bold text-[#122911] leading-[1.4]">
                      {item.question}
                    </span>

                    <svg
                      xmlns="http://www.w3.org/2000/svg"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      strokeWidth="2.2"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      className={`w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#8B5E2B] shrink-0 transition-transform duration-300 ease-out ${
                        isOpen ? "rotate-180" : ""
                      }`}
                      aria-hidden="true"
                    >
                      <polyline points="6 9 12 15 18 9" />
                    </svg>
                  </button>

                  <div
                    id={`faq-panel-${item.id}`}
                    className={`grid transition-[grid-template-rows,opacity] duration-300 ease-out ${
                      isOpen
                        ? "grid-rows-[1fr] opacity-100"
                        : "grid-rows-[0fr] opacity-0"
                    }`}
                  >
                    <div className="overflow-hidden">
                      <div className="px-3.5 min-[400px]:px-4 sm:px-5 md:px-6 pb-3.5 sm:pb-4 md:pb-5 pt-0.5 border-t border-[#F4F1EA]">
                        <p className="pt-3 text-[11px] min-[400px]:text-[11.5px] sm:text-[12px] md:text-[12.5px] text-[#5C635A] leading-[1.7]">
                          {item.answer}
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>

        </div>
      </div>
    </section>
  );
};

export default FaqSection;
