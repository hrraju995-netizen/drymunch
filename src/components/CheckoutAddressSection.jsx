"use client";

import React from "react";
import { useSiteConfig } from "@/context/SiteConfigContext";

const districts = [
  "Dhaka (ঢাকা)",
  "Chattogram (চট্টগ্রাম)",
  "Rajshahi (রাজশাহী)",
  "Sylhet (সিলেট)",
  "Khulna (খুলনা)",
  "Rangpur (রংপুর)",
  "Barishal (বরিশাল)",
  "Mymensingh (ময়মনসিংহ)",
  "Bagerhat (বাগেরহাট)",
  "Bandarban (বান্দরবান)",
  "Barguna (বরগুনা)",
  "Bhola (ভোলা)",
  "Bogura (বগুড়া)",
  "Brahmanbaria (ব্রাহ্মণবাড়িয়া)",
  "Chandpur (চাঁদপুর)",
  "Chapainawabganj (চাঁপাইনবাবগঞ্জ)",
  "Chuadanga (চুয়াডাঙ্গা)",
  "Cox's Bazar (কক্সবাজার)",
  "Cumilla (কুমিল্লা)",
  "Dinajpur (দিনাজপুর)",
  "Faridpur (ফরিদপুর)",
  "Feni (ফেনী)",
  "Gaibandha (গাইবান্ধা)",
  "Gazipur (গাজীপুর)",
  "Gopalganj (গোপালগঞ্জ)",
  "Habiganj (হবিগঞ্জ)",
  "Jamalpur (জামালপুর)",
  "Jashore (যশোর)",
  "Jhalokati (ঝালকাঠি)",
  "Jhenaidah (ঝিনাইদহ)",
  "Joypurhat (জয়পুরহাট)",
  "Khagrachhari (খাগড়াছড়ি)",
  "Kishoreganj (কিশোরগঞ্জ)",
  "Kurigram (কুড়িগ্রাম)",
  "Kushtia (কুষ্টিয়া)",
  "Lakshmipur (লক্ষ্মীপুর)",
  "Lalmonirhat (লালমনিরহাট)",
  "Madaripur (মাদারীপুর)",
  "Magura (মাগুরা)",
  "Manikganj (মানিকগঞ্জ)",
  "Meherpur (মেহেরপুর)",
  "Moulvibazar (মৌলভীবাজার)",
  "Munshiganj (মুন্সীগঞ্জ)",
  "Naogaon (নওগাঁ)",
  "Narail (নড়াইল)",
  "Narayanganj (নারায়ণগঞ্জ)",
  "Narsingdi (নরসিংদী)",
  "Natore (নাটোর)",
  "Netrokona (নেত্রকোণা)",
  "Nilphamari (নীলফামারী)",
  "Noakhali (নোয়াখালী)",
  "Pabna (পাবনা)",
  "Panchagarh (পঞ্চগড়)",
  "Patuakhali (পটুয়াখালী)",
  "Pirojpur (পিরোজপুর)",
  "Rajbari (রাজবাড়ী)",
  "Rangamati (রাঙ্গামাটি)",
  "Satkhira (সাতক্ষীরা)",
  "Shariatpur (শরীয়তপুর)",
  "Sherpur (শেরপুর)",
  "Sirajganj (সিরাজগঞ্জ)",
  "Sunamganj (সুনামগঞ্জ)",
  "Tangail (টাঙ্গাইল)",
  "Thakurgaon (ঠাকুরগাঁও)",
];

const CheckoutAddressSection = ({ address, onChangeAddress }) => {
  const { config } = useSiteConfig();
  const checkoutCfg = config?.pages?.checkout || {};
  const handleChange = (field, value) => {
    onChangeAddress({ ...address, [field]: value });
  };

  return (
    <div className="bg-white rounded-[20px] border border-[#ECE8DF] p-4 sm:p-6 shadow-2xs font-jakarta">
      {/* Header */}
      <div className="flex items-center lg:items-start gap-2.5 sm:gap-3 mb-4 sm:mb-5">
        <div className="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#0D3314] lg:bg-[#EEF5EE] text-white lg:text-[#1D4722] flex items-center justify-center text-xs font-extrabold shrink-0 lg:mt-0.5">
          <span className="lg:hidden">2</span>
          <span className="hidden lg:inline">📍</span>
        </div>
        <div>
          <h2 className="font-playfair text-lg sm:text-xl font-bold text-[#122911] leading-snug">
            <span className="lg:hidden">{checkoutCfg.address_title || "Shipping Address (বাংলাদেশ)"}</span>
            <span className="hidden lg:inline">
              2. {checkoutCfg.address_title || "Bangladeshi Shipping Address"}
            </span>
          </h2>
          <p className="hidden lg:block text-[11px] text-[#6A6F68]">
            {checkoutCfg.address_subtitle || "Exact premises and street landmark for swift delivery."}
          </p>
        </div>
      </div>

      {/* Detailed Street Address */}
      <div className="mb-4">
        <label
          htmlFor="checkout-street"
          className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
        >
          {checkoutCfg.street_label || "Detailed Street Address"}{" "}
          <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
          <span className="hidden lg:inline text-[#B91C1C]">*</span>
        </label>
        <textarea
          id="checkout-street"
          rows={2}
          value={address.street}
          onChange={(e) => handleChange("street", e.target.value)}
          placeholder={checkoutCfg.street_placeholder || "Apt 4B, House 12, Road 7, Block C, Banani, Dhaka (Flat No, House, Road, Area)"}
          className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors resize-none"
          required
        />
        <p className="hidden lg:block text-[9.5px] text-[#7A7E78] mt-1">
          {checkoutCfg.street_help || "Example: Flat No, House/Road, Area/Sector (e.g. Apt 4B, House 13, Road 7, Block C, Banani)."}
        </p>
      </div>

      {/* District & Police Station */}
      <div className="grid grid-cols-2 gap-3 sm:gap-3.5 mb-4">
        <div>
          <label
            htmlFor="checkout-district"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            {checkoutCfg.district_label || "District (জেলা)"}{" "}
            <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
            <span className="hidden lg:inline text-[#B91C1C]">*</span>
          </label>
          <select
            id="checkout-district"
            value={address.district}
            onChange={(e) => handleChange("district", e.target.value)}
            className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3 sm:px-3.5 py-2.5 text-xs font-medium text-[#122911] focus:outline-none transition-colors cursor-pointer"
          >
            {districts.map((dist) => (
              <option key={dist} value={dist}>
                {dist}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label
            htmlFor="checkout-thana"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            {checkoutCfg.thana_label || "Police Station / Thana (থানা)"}{" "}
            <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
            <span className="hidden lg:inline text-[#B91C1C]">*</span>
          </label>
          <input
            id="checkout-thana"
            type="text"
            value={address.thana}
            onChange={(e) => handleChange("thana", e.target.value)}
            placeholder="Banani PS"
            className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
            required
          />
        </div>
      </div>

      {/* Post Office & Post Code */}
      <div className="grid grid-cols-2 gap-3 sm:gap-3.5">
        <div>
          <label
            htmlFor="checkout-post-office"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            {checkoutCfg.post_office_label || "Post Office (ডাকঘর)"}
          </label>
          <input
            id="checkout-post-office"
            type="text"
            value={address.postOffice}
            onChange={(e) => handleChange("postOffice", e.target.value)}
            placeholder="Banani TSO"
            className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
          />
        </div>

        <div>
          <label
            htmlFor="checkout-post-code"
            className="block text-[10.5px] font-bold text-[#1A1D19] mb-1.5"
          >
            {checkoutCfg.post_code_label || "Post Code"}{" "}
            <span className="lg:hidden text-[#6A6F68] font-normal">*</span>
            <span className="hidden lg:inline text-[#B91C1C]">*</span>
          </label>
          <input
            id="checkout-post-code"
            type="text"
            value={address.postCode}
            onChange={(e) => handleChange("postCode", e.target.value)}
            placeholder="1213"
            className="w-full rounded-xl bg-[#FAF9F5] border border-[#EAE6DC] focus:border-[#122911] focus:bg-white px-3.5 py-2.5 text-xs text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
            required
          />
        </div>
      </div>
    </div>
  );
};

export default CheckoutAddressSection;