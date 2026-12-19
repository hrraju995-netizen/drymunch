import React from "react";
import { categoryMidBannerData } from "./../data/categoryPageData";

const CategoryMidBanner = ({ data = categoryMidBannerData }) => {
  const pill = data.pill || categoryMidBannerData.pill;
  const heading = data.heading || categoryMidBannerData.heading;
  const description = data.description || categoryMidBannerData.description;
  const highlights =
    Array.isArray(data.highlights) && data.highlights.length > 0
      ? data.highlights
      : categoryMidBannerData.highlights;
  const conc = data.concentrationCard || {
    label: data.conc_label || categoryMidBannerData.concentrationCard.label,
    rawWeight: data.raw_weight || categoryMidBannerData.concentrationCard.rawWeight,
    rawCaption: data.raw_caption || categoryMidBannerData.concentrationCard.rawCaption,
    driedWeight: data.dried_weight || categoryMidBannerData.concentrationCard.driedWeight,
    driedCaption: data.dried_caption || categoryMidBannerData.concentrationCard.driedCaption,
    footerNote: data.footer_note || categoryMidBannerData.concentrationCard.footerNote,
  };

  return (
    <div
      className="my-4 sm:my-6 rounded-2xl sm:rounded-[22px] p-4 sm:p-8 border border-[#1E4422] text-white shadow-sm font-jakarta"
      style={{
        background:
          "linear-gradient(120deg, #08240C 0%, #0E3414 55%, #16411B 100%)",
      }}
    >
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-center">
        {/* Left Content */}
        <div className="lg:col-span-8 min-w-0">
          <div className="inline-flex items-center gap-1.5 px-2.5 py-0.5 sm:py-1 rounded-full bg-white/10 border border-white/15 text-[#F5A623] text-[8.5px] sm:text-[9px] font-bold uppercase tracking-[0.1em] mb-2 sm:mb-3">
            <span>✦</span>
            <span>{pill}</span>
          </div>

          <h3 className="font-playfair text-lg sm:text-2xl lg:text-[26px] font-bold text-white leading-snug mb-1.5 sm:mb-2.5">
            {heading}
          </h3>

          <p className="text-[10.5px] sm:text-[12px] text-[#C8D6CA] leading-[1.55] sm:leading-[1.65] mb-3 sm:mb-4 max-w-[600px]">
            {description}
          </p>

          <div className="flex flex-wrap items-center gap-2.5 sm:gap-4 text-[10px] sm:text-[10.5px] font-semibold text-white">
            {highlights.map((feat, idx) => (
              <span key={idx} className="inline-flex items-center gap-1">
                <span className="text-[#78C257]">✓</span>
                <span>{feat}</span>
              </span>
            ))}
          </div>
        </div>

        {/* Right Mass Concentration Card */}
        <div className="lg:col-span-4 min-w-0">
          <div className="bg-white rounded-xl sm:rounded-2xl p-3.5 sm:p-5 text-[#122911] text-center shadow-md">
            <p className="text-[8px] sm:text-[8.5px] font-bold uppercase tracking-[0.12em] text-[#7A7E78] mb-2 sm:mb-3">
              {conc.label}
            </p>

            <div className="flex items-center justify-center gap-2.5 sm:gap-3 mb-2 sm:mb-3">
              <div>
                <p className="font-playfair text-base sm:text-xl font-bold text-[#122911]">
                  {conc.rawWeight}
                </p>
                <p className="text-[9px] sm:text-[9.5px] text-[#6A6F68]">
                  {conc.rawCaption}
                </p>
              </div>

              <span className="text-[#8B5E2B] font-bold text-xs sm:text-sm">
                →
              </span>

              <div>
                <p className="font-playfair text-base sm:text-xl font-bold text-[#122911]">
                  {conc.driedWeight}
                </p>
                <p className="text-[9px] sm:text-[9.5px] text-[#2E7D32] font-semibold">
                  {conc.driedCaption}
                </p>
              </div>
            </div>

            <div className="pt-2 border-t border-[#EFECE4] text-[9.5px] sm:text-[10px] font-bold text-[#8B5E2B]">
              {conc.footerNote}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default CategoryMidBanner;