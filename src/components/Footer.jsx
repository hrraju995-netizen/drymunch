"use client";

import React from "react";
import Link from "next/link";
import Image from "next/image";
import { footerData } from "./../data/footerData";
import { useSiteConfig } from "../context/SiteConfigContext";

// Replace path below with your actual logo file in src/asset if needed
import logoImage from "./../../public/mainLogo.png";

const Footer = ({ data = footerData }) => {
  const { config, loaded } = useSiteConfig();
  const f = loaded ? config?.footer || {} : {};
  const sc = config?.theme?.section_colors || {};
  const logoSrc = config?.header?.navbar?.logo_url || logoImage;

  const merged = {
    ...data,
    brandDescription: f.brand_description || data.brandDescription,
    badges:
      Array.isArray(f.badges) && f.badges.length > 0
        ? f.badges.map((lbl, i) => ({
            id: `badge-${i}`,
            label: lbl,
            tone: i === 0 ? "amber" : "green",
          }))
        : data.badges,
    fruitsHeading: f.col2_heading || data.fruitsHeading,
    fruits:
      Array.isArray(f.quick_links) && f.quick_links.length > 0
        ? f.quick_links
        : data.fruits,
    dispatchHeading: f.dispatch_heading || data.dispatchHeading,
    dispatchNote: f.dispatch_note || data.dispatchNote,
    officeHeading: f.office_heading || data.officeHeading,
    paymentLabel: f.payment_heading || data.paymentLabel,
    dispatchCards:
      f.dispatch_dhaka_title || f.dispatch_outside_title
        ? [
            {
              id: "dhaka",
              accent: "green",
              title: f.dispatch_dhaka_title || data.dispatchCards[0]?.title,
              subtitle: f.dispatch_dhaka_text || data.dispatchCards[0]?.subtitle,
            },
            {
              id: "outside",
              accent: "amber",
              title: f.dispatch_outside_title || data.dispatchCards[1]?.title,
              subtitle: f.dispatch_outside_text || data.dispatchCards[1]?.subtitle,
            },
          ]
        : data.dispatchCards,
    office: {
      company: f.office_name || data.office.company,
      addressLine1: f.address_line_1 || data.office.addressLine1,
      addressLine2: f.address_line_2 || data.office.addressLine2,
      email: f.email || data.office.email,
      phone: f.phone || data.office.phone,
    },
    paymentMethods:
      Array.isArray(f.payment_methods) && f.payment_methods.length > 0
        ? f.payment_methods.map((lbl, i) => ({
            id: `pm-${i}`,
            label: lbl,
            highlight: i === 0,
          }))
        : data.paymentMethods,
    copyright: f.copyright || data.copyright,
    legalLinks:
      Array.isArray(f.legal_links) && f.legal_links.length > 0
        ? f.legal_links
        : data.legalLinks,
  };

  const footerBg =
    sc.footer_bg && sc.footer_bg.toUpperCase() !== "#FAF9F5" && sc.footer_bg.toUpperCase() !== "#0F2212"
      ? sc.footer_bg
      : undefined;
  const footerText =
    sc.footer_text && sc.footer_text.toUpperCase() !== "#4E544C" && sc.footer_text.toUpperCase() !== "#FFFFFF"
      ? sc.footer_text
      : undefined;

  return (
    <footer
      className="w-full bg-[#FAF9F5] font-jakarta border-t border-[#E8E4DA] text-[#4E544C]"
      style={{ backgroundColor: footerBg, color: footerText }}
    >
      <div className="container px-4 sm:px-6 lg:px-8 pt-12 sm:pt-14 pb-7">
        {/* Top 4-Column Grid */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-9 mb-9">
          {/* Column 1: Brand Logo, Description & Certification Pills */}
          <div className="lg:col-span-4 flex flex-col items-start">
            <Link href="/" className="inline-flex items-center mb-4">
              <Image
                src={logoSrc}
                alt="Dry Munch"
                width={108}
                height={42}
                unoptimized={typeof logoSrc === "string"}
                className="h-10 w-auto object-contain"
              />
            </Link>

            <p className="text-[11.5px] sm:text-[12px] text-[#5D635B] leading-[1.68] mb-5 max-w-[360px]">
              {merged.brandDescription}
            </p>

            {/* BSTI & Halal Badges */}
            <div className="flex flex-wrap items-center gap-2.5">
              {merged.badges.map((badge) => (
                <span
                  key={badge.id}
                  className="inline-flex items-center gap-1.5 bg-white border border-[#E5E1D7] rounded-lg px-3 py-1.5 text-[10.5px] font-bold text-[#1A1D19] shadow-2xs"
                >
                  {badge.tone === "amber" ? (
                    <svg
                      xmlns="http://www.w3.org/2000/svg"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      strokeWidth="2.2"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      className="w-3.5 h-3.5 text-[#B67A28] shrink-0"
                      aria-hidden="true"
                    >
                      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                      <path d="m9 12 2 2 4-4" />
                    </svg>
                  ) : (
                    <svg
                      xmlns="http://www.w3.org/2000/svg"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      strokeWidth="2.2"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      className="w-3.5 h-3.5 text-[#2E7D32] shrink-0"
                      aria-hidden="true"
                    >
                      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                      <path d="M12 8v8" />
                      <path d="M8 12h8" />
                    </svg>
                  )}
                  <span>{badge.label}</span>
                </span>
              ))}
            </div>
          </div>

          {/* Column 2: 8 Signature Fruits */}
          <div className="lg:col-span-3">
            <h3 className="font-playfair text-[17px] sm:text-[18px] font-bold text-[#122911] mb-4">
              {merged.fruitsHeading}
            </h3>
            <ul className="space-y-2 text-[11.5px] text-[#5D635B]">
              {merged.fruits.map((fruit, index) => (
                <li key={index}>
                  <Link
                    href={fruit.href || "/category"}
                    className="hover:text-[#122911] transition-colors duration-150"
                  >
                    {fruit.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 3: Dispatch & Delivery */}
          <div className="lg:col-span-3">
            <h3 className="font-playfair text-[17px] sm:text-[18px] font-bold text-[#122911] mb-4">
              {merged.dispatchHeading}
            </h3>

            <div className="space-y-2.5 mb-3.5">
              {merged.dispatchCards.map((card) => (
                <div
                  key={card.id}
                  className={`rounded-xl bg-white border p-3 shadow-2xs ${
                    card.accent === "green"
                      ? "border-l-[3px] border-l-[#2E7D32] border-[#ECE8DF]"
                      : "border-l-[3px] border-l-[#F5A623] border-[#ECE8DF]"
                  }`}
                >
                  <p className="text-[11.5px] font-bold text-[#122911] leading-snug">
                    {card.title}
                  </p>
                  <p className="text-[10.5px] text-[#6A6F68] mt-0.5 leading-snug">
                    {card.subtitle}
                  </p>
                </div>
              ))}
            </div>

            <p className="text-[10.5px] text-[#6A6F68] leading-[1.55]">
              {merged.dispatchNote}
            </p>
          </div>

          {/* Column 4: Corporate Office */}
          <div className="lg:col-span-2">
            <h3 className="font-playfair text-[17px] sm:text-[18px] font-bold text-[#122911] mb-4">
              {merged.officeHeading}
            </h3>

            <div className="space-y-2.5 text-[11.5px] text-[#5D635B] leading-[1.6]">
              <div>
                <p className="font-bold text-[#122911]">
                  {merged.office.company}
                </p>
                <p>{merged.office.addressLine1}</p>
                <p>{merged.office.addressLine2}</p>
              </div>

              <div className="pt-0.5 space-y-1">
                <p className="text-[11px] text-[#5D635B]">
                  Email:{" "}
                  <a
                    href={`mailto:${merged.office.email}`}
                    className="font-medium text-[#3E443C] hover:text-[#122911] transition-colors"
                  >
                    {merged.office.email}
                  </a>
                </p>
                <p className="text-[11px] text-[#5D635B]">
                  Direct Helpline:{" "}
                  <a
                    href={`tel:${merged.office.phone.replace(/\s+/g, "")}`}
                    className="font-medium text-[#3E443C] hover:text-[#122911] transition-colors"
                  >
                    {merged.office.phone}
                  </a>
                </p>
              </div>
            </div>
          </div>
        </div>

        {/* Payment Methods Strip */}
        <div className="bg-white border border-[#ECE8DF] rounded-2xl px-4 py-3.5 sm:px-6 mb-7 flex flex-col md:flex-row md:items-center justify-between gap-3.5 shadow-2xs">
          <div className="flex items-center gap-2.5">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
              strokeLinecap="round"
              strokeLinejoin="round"
              className="w-4 h-4 text-[#8B5E2B] shrink-0"
              aria-hidden="true"
            >
              <rect width="20" height="14" x="2" y="5" rx="2" />
              <line x1="2" x2="22" y1="10" y2="10" />
            </svg>
            <span className="text-[11.5px] sm:text-[12px] font-bold text-[#122911]">
              {merged.paymentLabel}
            </span>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            {merged.paymentMethods.map((method) => (
              <span
                key={method.id}
                className={`inline-flex items-center px-3 py-1 rounded-md text-[10.5px] font-semibold transition-colors ${
                  method.highlight
                    ? "bg-[#FDF2D6] text-[#8A5A14] border border-[#F5DFA4] font-bold"
                    : "bg-[#F4F3EE] text-[#3B4039] border border-[#EAE6DC]"
                }`}
              >
                {method.label}
              </span>
            ))}
          </div>
        </div>

        {/* Bottom Copyright & Legal Links */}
        <div className="pt-4 border-t border-[#ECE8DF] flex flex-col sm:flex-row items-center justify-between gap-3 text-[10.5px] text-[#7A7E78]">
          <p className="text-center sm:text-left">{merged.copyright}</p>

          <div className="flex flex-wrap items-center gap-5">
            {merged.legalLinks.map((item, idx) => (
              <Link
                key={idx}
                href={item.href}
                className="hover:text-[#122911] transition-colors"
              >
                {item.label}
              </Link>
            ))}
          </div>
        </div>
      </div>
    </footer>
  );
};

export default Footer;