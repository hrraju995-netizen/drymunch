"use client";

import React from "react";
import { microNutrientData } from "./../data/microNutrientData";
import { useSiteConfig } from "../context/SiteConfigContext";

const getSunDriedTextStyle = (tone) => {
  if (tone === "danger") {
    return "text-[#C62828] font-medium";
  }
  if (tone === "normal") {
    return "text-[#5C635A] font-normal";
  }
  return "text-[#7A7E78] font-normal";
};

const renderMultilineText = (text = "") => {
  const lines = text.split("\n");
  return lines.map((line, index) => (
    <React.Fragment key={index}>
      {line}
      {index < lines.length - 1 && <br />}
    </React.Fragment>
  ));
};

const MicroNutrientDensity = ({ data = microNutrientData }) => {
  const { config, loaded } = useSiteConfig();
  const sec = config?.sections?.home?.micronutrient || {};
  const sc = config?.theme?.section_colors || {};

  if (loaded && sec.enabled === false) return null;

  const isCustomHeading = loaded && Boolean(sec.heading);
  const isCustomDesc = loaded && Boolean(sec.description);
  const calloutTitle = loaded && sec.callout_title ? sec.callout_title : data.moistureCallout.title;
  const calloutDesc = loaded && sec.callout ? sec.callout : data.moistureCallout.description;
  const colNutrient = loaded && sec.col_nutrient ? sec.col_nutrient : data.columns.nutrient;
  const colRaw = loaded && sec.col_raw ? sec.col_raw : data.columns.raw;
  const colSun = loaded && sec.col_sun ? sec.col_sun : data.columns.sunDried;
  const colFreeze = loaded && sec.col_freeze ? sec.col_freeze : data.columns.freezeDried;
  const resolvedRows = loaded && Array.isArray(sec.rows) && sec.rows.length > 0
    ? sec.rows.map((row, idx) => ({ ...row, id: row.id || `row-${idx}` }))
    : data.rows;
  const bgOverride = sc.micronutrient_bg && sc.micronutrient_bg.toUpperCase() !== "#FAF9F5" ? sc.micronutrient_bg : undefined;

  return (
    <section
      className="w-full bg-[#FAF9F5] font-jakarta py-8 sm:py-14 lg:py-16 border-b border-[#EFECE6]"
      style={{ backgroundColor: bgOverride }}
    >
      <div className="container px-3.5 sm:px-6 lg:px-8">
        {/* Outer Soft Card Container */}
        <div className="bg-white rounded-3xl sm:rounded-[28px] border border-[#ECE8DF] p-4 sm:p-8 lg:p-11 shadow-2xs">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 lg:gap-10 items-center">
            {/* Left Column: Heading, Copy & Moisture Card */}
            <div className="lg:col-span-5 flex flex-col items-start">
              <p className="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-2 sm:mb-3">
                {loaded && sec.eyebrow ? sec.eyebrow : data.eyebrow}
              </p>

              <h2 className="font-playfair text-[26px] sm:text-4xl xl:text-[42px] font-bold text-[#122911] leading-[1.15] tracking-tight mb-3 sm:mb-4">
                {isCustomHeading ? (
                  sec.heading
                ) : (
                  <>
                    {data.headingLine1}
                    <br />
                    {data.headingLine2}
                  </>
                )}
              </h2>

              <p className="text-xs sm:text-[13.5px] text-[#5C635A] leading-[1.65] mb-4 sm:mb-6">
                {isCustomDesc ? (
                  sec.description
                ) : (
                  <>
                    {data.descriptionPrefix}{" "}
                    <strong className="font-bold text-[#122911]">
                      {data.descriptionHighlight}
                    </strong>
                  </>
                )}
              </p>

              {/* Residual Moisture Info Box */}
              <div className="w-full rounded-2xl bg-[#FAF8F3] border border-[#F0ECE2] p-3.5 sm:p-4 flex items-center gap-3 sm:gap-3.5">
                <div className="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#F6E9CE] flex items-center justify-center shrink-0 text-[#B67A28]">
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="w-4 h-4 sm:w-5 sm:h-5"
                    aria-hidden="true"
                  >
                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                  </svg>
                </div>

                <div className="flex flex-col leading-snug min-w-0">
                  <span className="text-xs sm:text-[13px] font-bold text-[#122911]">
                    {calloutTitle}
                  </span>
                  <span className="text-[10.5px] sm:text-[11px] text-[#6A6F68] mt-0.5 leading-relaxed">
                    {calloutDesc}
                  </span>
                </div>
              </div>
            </div>

            {/* Right Column: Dynamic Comparison Table */}
            <div className="lg:col-span-7 w-full min-w-0">
              <div className="flex sm:hidden items-center justify-between text-[10px] font-medium text-[#7A7E78] mb-2 px-1">
                <span>Nutrient Comparison</span>
                <span>Swipe horizontally →</span>
              </div>

              <div className="w-full overflow-x-auto rounded-2xl bg-[#F8F7F3] p-1.5 sm:p-3 border border-[#E6E2D8]">
                <table className="w-full min-w-[460px] sm:min-w-[540px] border-collapse text-left">
                  <thead>
                    <tr className="border-b border-[#E6E2D8]">
                      <th className="py-2.5 sm:py-3 px-2.5 sm:px-3.5 text-[9px] sm:text-[10px] font-bold uppercase tracking-[0.07em] sm:tracking-[0.08em] text-[#6E736C] bg-[#EFECE5] rounded-tl-xl">
                        {colNutrient}
                      </th>
                      <th className="py-2.5 sm:py-3 px-2.5 sm:px-3.5 text-[9px] sm:text-[10px] font-bold uppercase tracking-[0.07em] sm:tracking-[0.08em] text-[#6E736C] bg-[#EFECE5]">
                        {renderMultilineText(colRaw)}
                      </th>
                      <th className="py-2.5 sm:py-3 px-2.5 sm:px-3.5 text-[9px] sm:text-[10px] font-bold uppercase tracking-[0.07em] sm:tracking-[0.08em] text-[#7A7E78] bg-[#F4F2EC]">
                        {renderMultilineText(colSun)}
                      </th>
                      <th className="py-2.5 sm:py-3 px-3 sm:px-4 text-[9px] sm:text-[10px] font-bold uppercase tracking-[0.07em] sm:tracking-[0.08em] text-white bg-[#122911] rounded-tr-xl">
                        {renderMultilineText(colFreeze)}
                      </th>
                    </tr>
                  </thead>

                  <tbody className="divide-y divide-[#EAE6DC] text-[11px] sm:text-[13px]">
                    {resolvedRows.map((row) => (
                      <tr
                        key={row.id}
                        className="hover:bg-white/60 transition-colors duration-150"
                      >
                        <td className="py-3 sm:py-3.5 px-2.5 sm:px-3.5 font-bold text-[#122911] align-middle">
                          {renderMultilineText(row.nutrient)}
                        </td>
                        <td className="py-3 sm:py-3.5 px-2.5 sm:px-3.5 text-[#5C635A] font-medium align-middle">
                          {renderMultilineText(row.rawValue)}
                        </td>
                        <td
                          className={`py-3 sm:py-3.5 px-2.5 sm:px-3.5 align-middle ${getSunDriedTextStyle(
                            row.sunDriedTone
                          )}`}
                        >
                          {renderMultilineText(row.sunDriedValue)}
                        </td>
                        <td className="py-3 sm:py-3.5 px-3 sm:px-4 font-bold text-[#122911] bg-[#E8EDE7]/80 align-middle">
                          {renderMultilineText(row.freezeDriedValue)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};

export default MicroNutrientDensity;