"use client";

import React, { useEffect, useState } from "react";
import CustomerReviewCard from "./CustomerReviewCard";
import { customerReviewsData } from "./../data/customerReviewsData";
import { apiFetch } from "@/lib/api";
import { useSiteConfig } from "../context/SiteConfigContext";

const CustomerReview = ({ data = customerReviewsData }) => {
  const [reviews, setReviews] = useState(data.reviews);
  const { config, loaded } = useSiteConfig();
  const sec = config?.sections?.home?.reviews || {};
  const sc = config?.theme?.section_colors || {};

  useEffect(() => {
    let active = true;
    apiFetch("/reviews/featured")
      .then((res) => {
        if (active && Array.isArray(res?.reviews) && res.reviews.length > 0) {
          setReviews(res.reviews);
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, []);

  if (loaded && sec.enabled === false) return null;

  const maxItems = Math.max(1, Number(sec.max_items) || 6);
  const visibleReviews = reviews.slice(0, maxItems);
  const bgOverride = sc.reviews_bg && sc.reviews_bg.toUpperCase() !== "#FAF9F5" ? sc.reviews_bg : undefined;

  return (
    <section
      className="w-full bg-[#FAF9F5] font-jakarta py-10 sm:py-16 lg:py-20"
      style={{ backgroundColor: bgOverride }}
    >
      <div className="container px-3.5 sm:px-6 lg:px-8">
        {/* Centered Section Header */}
        <div className="text-center max-w-[680px] mx-auto mb-8 sm:mb-12">
          <p className="text-[10px] sm:text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-2 sm:mb-2.5">
            {loaded && sec.eyebrow ? sec.eyebrow : data.eyebrow}
          </p>

          <h2 className="font-playfair text-[26px] sm:text-4xl lg:text-[42px] font-bold text-[#122911] leading-tight tracking-tight mb-2.5 sm:mb-3">
            {loaded && sec.heading ? sec.heading : data.heading}
          </h2>

          <p className="text-xs sm:text-[13.5px] text-[#5F655D] leading-[1.6] sm:leading-[1.65]">
            {loaded && sec.subtitle ? sec.subtitle : data.subtitle}
          </p>
        </div>

        {/* Customer Review Cards */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5 lg:gap-6 items-stretch">
          {visibleReviews.map((review) => (
            <CustomerReviewCard key={review.id} review={review} />
          ))}
        </div>
      </div>
    </section>
  );
};

export default CustomerReview;