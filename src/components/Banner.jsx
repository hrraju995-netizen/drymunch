
"use client";

import React from "react";
import Link from "next/link";
import Image from "next/image";
import { DEFAULT_SITE_CONFIG, useSiteConfig } from "../context/SiteConfigContext";

// Images & Icons
import bannerImage from "./../asset/image/banner-image.jpg";
import banner1 from "./../asset/icon/banner-1.png";
import banner2 from "./../asset/icon/banner-2.png";
import banner3 from "./../asset/icon/banner-3.png";
import banner4 from "./../asset/icon/banner-4.png";
import banner5 from "./../asset/icon/banner-5.png";
import banner6 from "./../asset/icon/banner-6.png";
import banner7 from "./../asset/icon/banner-7.png";
import banner8 from "./../asset/icon/banner-8.png";

const trustBadges = [
  {
    icon: banner3,
    title: "100% Pure",
    subtitle: "0% Added Sugar",
  },
  {
    icon: banner4,
    title: "BSTI Certified",
    subtitle: "Standard BDS 1157",
  },
  {
    icon: banner5,
    title: "Lab Tested",
    subtitle: "98% Retention",
  },
  {
    icon: banner6,
    title: "৳80 Dhaka",
    subtitle: "Next-Day Swift",
  },
];

const Banner = () => {
  const { config, loaded } = useSiteConfig();
  const sec = config?.sections?.home?.banner || {};
  const defSec = DEFAULT_SITE_CONFIG.sections.home.banner;
  const sc = config?.theme?.section_colors || {};
  const dhakaFee = Number(config?.shipping?.dhaka_fee ?? 80);

  const adminTrustBadges = Array.isArray(sec.trust_badges) ? sec.trust_badges : [];
  const dynamicTrustBadges = trustBadges.map((b, idx) => {
    const ov = adminTrustBadges[idx];
    return {
      ...b,
      title: ov?.title || (idx === 3 ? `৳${dhakaFee} Dhaka` : b.title),
      subtitle: ov?.subtitle || b.subtitle,
    };
  });

  if (loaded && sec.enabled === false) return null;

  const isCustomHeading = Boolean(sec.heading && sec.heading !== defSec.heading);
  const isCustomDesc = Boolean(sec.description && sec.description !== defSec.description);
  const heroSrc = sec.hero_image_url || bannerImage;
  const imagePill = sec.image_pill || "0% Added Sugar • Raw Pulp";
  const stat1Value = sec.stat1_value || "+340%";
  const stat1Label = sec.stat1_label || "Bioactive Vitamin C vs Air Drying";
  const stat2Title = sec.stat2_title || "Zero Chemical Sulfites";
  const stat2Subtitle = sec.stat2_subtitle || "100% toddler & senior safe daily crunch";
  const bannerBg = sc.banner_bg && sc.banner_bg.toUpperCase() !== "#FAF9F5" ? sc.banner_bg : undefined;
  const bannerText = sc.banner_text && sc.banner_text.toUpperCase() !== "#122911" ? sc.banner_text : undefined;

  return (
    <section
      className="relative w-full overflow-hidden bg-[#FAF9F5] font-jakarta border-b border-[#EFECE6]"
      style={{ backgroundColor: bannerBg, color: bannerText }}
    >

      <div className="w-full max-w-[1632px] mx-auto px-4 sm:px-6 lg:px-8">

        <div className="grid grid-cols-1 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] gap-7 lg:gap-8 xl:gap-10 items-center">

          {/* LEFT CONTENT */}
          <div className="flex flex-col items-start justify-center min-w-0 py-9 sm:py-12 lg:py-16 xl:py-20">

            {/* Top Badge */}
            <div className="inline-flex items-center gap-2 bg-[#F0EDE6] border border-[#E8E1D5] px-3.5 sm:px-4 py-2 rounded-full mb-5 lg:mb-6">

              <Image
                src={banner1}
                alt="Badge"
                width={16}
                height={16}
                className="w-4 h-4 object-contain shrink-0"
              />

              <span className="text-[9px] sm:text-[10px] lg:text-[11px] font-bold uppercase tracking-[0.04em] text-[#94600A]">
                {loaded && sec.badge ? sec.badge : "Revolutionizing Healthy Snacking in Bangladesh"}
              </span>

            </div>

            {/* Main Heading */}
            <h1 className="font-playfair text-[36px] sm:text-[46px] md:text-[52px] lg:text-[50px] xl:text-[60px] 2xl:text-[66px] font-bold text-[#102D14] leading-[1.05] tracking-[-0.035em] mb-5">
              {isCustomHeading ? (
                sec.heading
              ) : (
                <>
                  Nature’s Purest Crunch,
                  <br />
                  <span className="italic font-normal text-[#94600A]">
                    Freeze-Dried to Perfection.
                  </span>
                </>
              )}
            </h1>

            {/* Description */}
            <p className="text-[#50574F] text-[14px] sm:text-[15px] lg:text-[16px] xl:text-[17px] leading-[1.7] max-w-[590px] mb-6 lg:mb-7">
              {isCustomDesc ? (
                sec.description
              ) : (
                <>
                  Advanced Sub-Zero Freeze Drying locks in{" "}
                  <strong className="font-bold text-[#102D14]">
                    98%+ bioactive vitamins
                  </strong>
                  , crisp airy cellular texture, and authentic natural aroma with
                  zero added cane sugar. Featuring handpicked local mangoes,
                  jackfruits, strawberries, and pineapples direct from certified
                  regional groves.
                </>
              )}
            </p>

            {/* CTA Buttons */}
            <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 sm:gap-3.5 mb-7 lg:mb-8 w-full sm:w-auto">

              <Link
                href={sec.primary_cta_href || "/category"}
                className="inline-flex items-center justify-center gap-2.5 bg-[#092B10] hover:bg-[#17421D] text-white text-[13px] sm:text-[14px] font-semibold px-5 sm:px-6 py-3.5 sm:py-4 rounded-xl transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-0.5"
              >

                <span>
                  {sec.primary_cta_label || "Explore Freeze-Dried Fruits (250g / 500g)"}
                </span>

                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  className="w-4 h-4 shrink-0"
                >
                  <path d="M5 12h14" />
                  <path d="m12 5 7 7-7 7" />
                </svg>

              </Link>

              <Link
                href={sec.secondary_cta_href || "/freeze-dry-tech"}
                className="inline-flex items-center justify-center gap-2.5 bg-white hover:bg-[#F3F0E9] text-[#102D14] border border-[#E8E2D8] text-[13px] sm:text-[14px] font-semibold px-5 sm:px-6 py-3.5 sm:py-4 rounded-xl transition-all duration-300"
              >

                <Image
                  src={banner2}
                  alt="Freeze Dry Tech"
                  width={18}
                  height={18}
                  className="w-[18px] h-[18px] object-contain shrink-0"
                />

                <span>{sec.secondary_cta_label || "How Freeze Drying Works"}</span>

              </Link>

            </div>

            {/* Trust Badges */}
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-2.5 w-full">

              {dynamicTrustBadges.map((badge, index) => (

                <div
                  key={index}
                  className="flex items-center gap-2 sm:gap-2.5 bg-white border border-[#ECE9E1] rounded-xl px-2.5 sm:px-3 py-3 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md min-w-0"
                >

                  <Image
                    src={badge.icon}
                    alt={badge.title}
                    width={24}
                    height={24}
                    className="w-5 sm:w-6 h-5 sm:h-6 object-contain shrink-0"
                  />

                  <div className="flex flex-col leading-tight min-w-0">

                    <span className="text-[10px] sm:text-[11px] lg:text-[10px] xl:text-[11px] font-bold text-[#1A1D19] truncate">
                      {badge.title}
                    </span>

                    <span className="text-[9px] sm:text-[10px] lg:text-[9px] xl:text-[10px] text-[#747970] mt-0.5 truncate">
                      {badge.subtitle}
                    </span>

                  </div>

                </div>

              ))}

            </div>

          </div>


          {/* RIGHT IMAGE SECTION */}
          <div className="relative min-w-0 w-full pb-8 sm:pb-9 lg:pb-0">

            {/* Main Image */}
            <div className="relative w-full h-[370px] sm:h-[470px] md:h-[530px] lg:h-[570px] xl:h-[620px] 2xl:h-[660px] rounded-[18px] sm:rounded-[22px] lg:rounded-[26px] overflow-hidden shadow-lg">

              <Image
                src={heroSrc}
                alt="Freeze dried mango and strawberry fruits"
                fill
                priority
                unoptimized={typeof heroSrc === "string"}
                sizes="(max-width: 1023px) 100vw, 42vw"
                className="object-cover object-center transition-transform duration-700 hover:scale-[1.03]"
              />

              {/* Image Gradient Overlay */}
              <div className="absolute inset-0 bg-gradient-to-t from-[#092B16]/85 via-[#092B16]/10 to-black/10 pointer-events-none" />

              {/* Top Image Badge */}
              <div className="absolute top-4 left-4 sm:top-5 sm:left-5 z-10">

                <div className="inline-flex items-center gap-2 bg-[#103B1C] text-white rounded-full px-3.5 py-2 shadow-lg">

                  <Image
                    src={banner1}
                    alt="Pure fruit"
                    width={15}
                    height={15}
                    className="w-4 h-4 object-contain brightness-0 invert"
                  />

                  <span className="text-[9px] sm:text-[10px] font-bold uppercase tracking-wide">
                    {imagePill}
                  </span>

                </div>

              </div>

              {/* Image Bottom Content */}
              <div className="absolute bottom-5 sm:bottom-7 left-5 sm:left-7 right-20 z-10">

                <p className="text-[#F7D99F] text-[10px] sm:text-[12px] font-bold tracking-[0.12em] uppercase mb-2">
                  {loaded && sec.batch_badge ? sec.batch_badge : "Heritage Batch #084"}
                </p>

                <h2 className="font-playfair text-white text-[23px] sm:text-[30px] lg:text-[28px] xl:text-[34px] font-bold leading-[1.1]">
                  {loaded && sec.batch_title ? sec.batch_title : "Sun-Kissed Bengal Superfoods"}
                </h2>

              </div>

              {/* Scroll Button */}
              <button
                type="button"
                aria-label="Explore products"
                onClick={() => {
                  document.getElementById("products")?.scrollIntoView({
                    behavior: "smooth",
                  });
                }}
                className="absolute bottom-5 sm:bottom-7 right-5 sm:right-7 z-20 w-11 h-11 sm:w-14 sm:h-14 rounded-full bg-[#FFB323] hover:bg-[#F5A40B] text-[#102D14] flex items-center justify-center shadow-lg transition-all duration-300 hover:scale-110"
              >

                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  className="w-5 h-5 sm:w-6 sm:h-6"
                >
                  <path d="M12 5v14" />
                  <path d="m19 12-7 7-7-7" />
                </svg>

              </button>

            </div>


            {/* Mobile Stacked Cards (< sm, prevents overlap) */}
            <div className="grid grid-cols-2 gap-2.5 mt-3 sm:hidden">
              <div className="bg-white border border-[#ECE9E1] rounded-2xl px-3 py-2.5 shadow-sm flex items-center gap-2.5">
                <div className="w-9 h-9 rounded-xl bg-[#153B1D] flex items-center justify-center shrink-0">
                  <Image src={banner7} alt="Bioactive Vitamin C" width={20} height={20} className="w-5 h-5 object-contain" />
                </div>
                <div className="min-w-0 leading-tight">
                  <span className="font-playfair text-base font-bold text-[#102D14] block">{stat1Value}</span>
                  <span className="text-[9px] font-medium text-[#62695F] block">{stat1Label}</span>
                </div>
              </div>
              <div className="bg-white border border-[#ECE9E1] rounded-2xl px-3 py-2.5 shadow-sm flex items-center gap-2.5">
                <div className="w-9 h-9 rounded-full bg-[#FFF0D8] flex items-center justify-center shrink-0">
                  <Image src={banner8} alt={stat2Title} width={18} height={18} className="w-4 h-4 object-contain" />
                </div>
                <div className="min-w-0 leading-tight">
                  <span className="text-[10px] font-bold text-[#1A1D19] block">{stat2Title}</span>
                  <span className="text-[9px] text-[#777D74] block">{stat2Subtitle}</span>
                </div>
              </div>
            </div>

            {/* FLOATING CARD 1 (sm+) */}
            <div className="hidden sm:flex absolute -bottom-3 lg:bottom-5 left-5 lg:-left-5 z-20 bg-white border border-[#ECE9E1] rounded-2xl px-4 py-3.5 shadow-xl items-center gap-3 animate-float-slow max-w-[245px]">

              <div className="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-[#153B1D] flex items-center justify-center shrink-0">

                <Image
                  src={banner7}
                  alt="Bioactive Vitamin C"
                  width={24}
                  height={24}
                  className="w-6 h-6 object-contain"
                />

              </div>

              <div className="flex flex-col leading-tight min-w-0">

                <span className="font-playfair text-[19px] sm:text-[22px] font-bold text-[#102D14]">
                  {stat1Value}
                </span>

                <span className="text-[9px] sm:text-[10px] font-medium text-[#62695F] whitespace-nowrap">
                  {stat1Label}
                </span>

              </div>

            </div>


            {/* FLOATING CARD 2 (sm+) */}
            <div className="hidden sm:flex absolute -bottom-6 lg:-bottom-3 -right-2 z-30 bg-white border border-[#ECE9E1] rounded-2xl px-4 py-3.5 shadow-xl items-center gap-3 animate-float-reverse max-w-[245px]">

              <div className="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#FFF0D8] flex items-center justify-center shrink-0">

                <Image
                  src={banner8}
                  alt={stat2Title}
                  width={20}
                  height={20}
                  className="w-5 h-5 object-contain"
                />

              </div>

              <div className="flex flex-col leading-tight min-w-0">

                <div className="flex items-center gap-1.5">

                  <span className="text-[10px] sm:text-[11px] font-bold text-[#1A1D19] whitespace-nowrap">
                    {stat2Title}
                  </span>

                </div>

                <span className="text-[9px] sm:text-[10px] text-[#777D74] mt-1 leading-snug">
                  {stat2Subtitle}
                </span>

              </div>

            </div>

          </div>

        </div>

      </div>

      {/* Floating Animations */}
      <style jsx>{`
        @keyframes floatSlow {
          0%, 100% {
            transform: translateY(0);
          }
          50% {
            transform: translateY(-7px);
          }
        }

        @keyframes floatReverse {
          0%, 100% {
            transform: translateY(0);
          }
          50% {
            transform: translateY(6px);
          }
        }

        .animate-float-slow {
          animation: floatSlow 4s ease-in-out infinite;
        }

        .animate-float-reverse {
          animation: floatReverse 4.5s ease-in-out infinite;
        }

        @media (prefers-reduced-motion: reduce) {
          .animate-float-slow,
          .animate-float-reverse {
            animation: none;
          }
        }
      `}</style>

    </section>
  );
};

export default Banner;
