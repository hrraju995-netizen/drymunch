"use client";

import React, { useState } from "react";
import { toast } from "react-toastify";
import { apiFetch } from "@/lib/api";
import { useSiteConfig } from "@/context/SiteConfigContext";

const ProductReviewsSection = ({ product = {} }) => {
  const { config } = useSiteConfig();
  const pdCfg = config?.pages?.product_detail || {};
  const initialList = Array.isArray(product?.initialReviews)
    ? product.initialReviews
    : [];
  const [prevInitial, setPrevInitial] = useState(initialList);
  const [reviews, setReviews] = useState(initialList);

  if (prevInitial !== initialList) {
    setPrevInitial(initialList);
    setReviews(initialList);
  }

  const [showForm, setShowForm] = useState(false);
  const [name, setName] = useState("");
  const [location, setLocation] = useState("Dhaka");
  const [headline, setHeadline] = useState("");
  const [body, setBody] = useState("");
  const [rating, setRating] = useState(5);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleAddReview = async (e) => {
    e.preventDefault();

    if (!name.trim() || !headline.trim() || !body.trim() || isSubmitting) return;

    const slug = product?.slug || product?.id;
    if (!slug) {
      toast.error("Unable to identify product for review.");
      return;
    }

    setIsSubmitting(true);

    try {
      const data = await apiFetch(`/products/${encodeURIComponent(slug)}/reviews`, {
        method: "POST",
        body: {
          author_name: name.trim(),
          location: location.trim() || "Bangladesh",
          rating,
          headline: headline.trim(),
          body: body.trim(),
        },
      });

      if (data?.pending_moderation) {
        toast.info(data.message || "Thank you! Your review has been submitted for moderation.");
      } else if (data?.review) {
        setReviews((prev) => [data.review, ...prev]);
        toast.success(data.message || "Review submitted!");
      }

      setName("");
      setLocation("Dhaka");
      setHeadline("");
      setBody("");
      setRating(5);
      setShowForm(false);
    } catch (err) {
      toast.error(err?.message || "Failed to submit review. Please check your input.");
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <section
      id="customer-reviews"
      className="font-jakarta scroll-mt-24"
      aria-labelledby="customer-reviews-heading"
    >
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
        <div>
          <p className="text-[9.5px] font-bold uppercase tracking-[0.13em] text-[#8B5E2B] mb-2">
            {pdCfg.reviews_eyebrow || product?.reviewsEyebrow || "CUSTOMER EXPERIENCES"}
          </p>

          <h2
            id="customer-reviews-heading"
            className="font-playfair text-3xl sm:text-4xl font-bold text-[#122911] leading-tight"
          >
            {pdCfg.reviews_heading || product?.reviewsHeading || "What Our Customers Say"}
          </h2>
        </div>

        <button
          type="button"
          onClick={() => setShowForm((prev) => !prev)}
          aria-expanded={showForm}
          aria-controls="product-review-form"
          className="self-start sm:self-auto px-4 py-2.5 rounded-lg bg-white hover:bg-[#122911] hover:text-white border border-[#E2DDD2] hover:border-[#122911] text-[11px] font-bold text-[#122911] transition-all duration-300 cursor-pointer"
        >
          {showForm ? "Close Form" : (pdCfg.write_review_label || "Write a Review")}
        </button>
      </div>

      {/* Review Form */}
      {showForm && (
        <form
          id="product-review-form"
          onSubmit={handleAddReview}
          className="bg-white rounded-2xl border border-[#E5E1D7] p-4 sm:p-5 mb-6 grid grid-cols-1 sm:grid-cols-2 gap-3.5 shadow-sm"
        >
          <div>
            <label
              htmlFor="rev-author-name"
              className="block text-[10px] font-bold text-[#122911] mb-1.5"
            >
              Your Name *
            </label>

            <input
              id="rev-author-name"
              type="text"
              placeholder="e.g. Nabila Rahman"
              value={name}
              onChange={(e) => setName(e.target.value)}
              minLength={2}
              maxLength={60}
              autoComplete="name"
              className="w-full border border-[#E2DDD2] rounded-xl px-3.5 py-3 text-xs text-[#122911] focus:outline-none focus:border-[#122911] focus:ring-2 focus:ring-[#122911]/10"
              required
            />
          </div>

          <div>
            <label
              htmlFor="rev-location"
              className="block text-[10px] font-bold text-[#122911] mb-1.5"
            >
              Area / City
            </label>

            <input
              id="rev-location"
              type="text"
              placeholder="e.g. Banani, Dhaka"
              value={location}
              onChange={(e) => setLocation(e.target.value)}
              maxLength={80}
              autoComplete="address-level2"
              className="w-full border border-[#E2DDD2] rounded-xl px-3.5 py-3 text-xs text-[#122911] focus:outline-none focus:border-[#122911] focus:ring-2 focus:ring-[#122911]/10"
            />
          </div>

          {/* Rating */}
          <div className="sm:col-span-2">
            <span className="block text-[10px] font-bold text-[#122911] mb-2">
              Your Rating
            </span>

            <div className="flex items-center gap-1.5">
              {[1, 2, 3, 4, 5].map((star) => (
                <button
                  key={star}
                  type="button"
                  onClick={() => setRating(star)}
                  aria-label={`Rate ${star} out of 5`}
                  aria-pressed={rating === star}
                  className={`text-2xl transition-transform hover:scale-110 cursor-pointer ${
                    star <= rating
                      ? "text-[#F5A623]"
                      : "text-[#D9D5CC]"
                  }`}
                >
                  ★
                </button>
              ))}

              <span className="ml-2 text-[10px] font-semibold text-[#6A6F68]">
                {rating}/5
              </span>
            </div>
          </div>

          <div className="sm:col-span-2">
            <label
              htmlFor="rev-headline"
              className="block text-[10px] font-bold text-[#122911] mb-1.5"
            >
              Review Headline *
            </label>

            <input
              id="rev-headline"
              type="text"
              placeholder="Give your review a title"
              value={headline}
              onChange={(e) => setHeadline(e.target.value)}
              minLength={2}
              maxLength={100}
              className="w-full border border-[#E2DDD2] rounded-xl px-3.5 py-3 text-xs text-[#122911] focus:outline-none focus:border-[#122911] focus:ring-2 focus:ring-[#122911]/10"
              required
            />
          </div>

          <div className="sm:col-span-2">
            <label
              htmlFor="rev-body"
              className="block text-[10px] font-bold text-[#122911] mb-1.5"
            >
              Your Experience *
            </label>

            <textarea
              id="rev-body"
              rows={4}
              placeholder="Share your experience with taste, crunch, and delivery..."
              value={body}
              onChange={(e) => setBody(e.target.value)}
              minLength={5}
              maxLength={1000}
              className="w-full resize-y border border-[#E2DDD2] rounded-xl px-3.5 py-3 text-xs text-[#122911] focus:outline-none focus:border-[#122911] focus:ring-2 focus:ring-[#122911]/10"
              required
            />

            <p className="text-right text-[9px] text-[#858A82] mt-1">
              {body.length}/1000 characters
            </p>
          </div>

          <div className="sm:col-span-2 flex flex-col-reverse sm:flex-row justify-end gap-2">
            <button
              type="button"
              onClick={() => setShowForm(false)}
              className="px-5 py-2.5 rounded-xl border border-[#E2DDD2] text-[#5C635A] text-xs font-bold hover:bg-[#F8F7F3] transition-colors cursor-pointer"
            >
              Cancel
            </button>

            <button
              type="submit"
              disabled={isSubmitting}
              className="px-5 py-2.5 rounded-xl bg-[#122911] hover:bg-[#1B3B19] disabled:opacity-50 text-white text-xs font-bold transition-colors cursor-pointer"
            >
              {isSubmitting ? "Submitting..." : "Submit Review"}
            </button>
          </div>
        </form>
      )}

      {/* Reviews */}
      {reviews.length > 0 ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
          {reviews.map((rev, index) => (
            <article
              key={rev.id || rev._id || index}
              className="group bg-white hover:bg-[#122911] rounded-[20px] border border-[#ECE8DF] hover:border-[#122911] p-5 sm:p-6 flex flex-col justify-between shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-300 ease-out"
            >
              <div>
                <div className="flex items-center justify-between gap-2 mb-3.5">
                  <span
                    className="text-[#F5A623] group-hover:text-[#FBBF48] text-sm tracking-tight transition-colors"
                    aria-label={`${rev.rating || 5} out of 5 stars`}
                  >
                    {"★".repeat(
                      Math.min(Math.max(Number(rev.rating) || 5, 0), 5)
                    )}
                    <span className="text-[#D9D5CC]">
                      {"★".repeat(
                        5 - Math.min(Math.max(Number(rev.rating) || 5, 0), 5)
                      )}
                    </span>
                  </span>

                  <span className="text-[10px] text-[#8A8F87] group-hover:text-[#B9C6B8] transition-colors">
                    {rev.timeAgo || "Recently"}
                  </span>
                </div>

                <h3 className="font-playfair text-base sm:text-[17px] font-bold text-[#122911] group-hover:text-white leading-snug mb-2.5 transition-colors">
                  “{rev.headline}”
                </h3>

                <p className="text-[11px] text-[#5C635A] group-hover:text-[#DCE5DC] leading-[1.7] mb-5 transition-colors break-words">
                  {rev.body}
                </p>
              </div>

              <div className="pt-3.5 border-t border-[#F3F0E8] group-hover:border-white/15 flex items-center justify-between gap-2 transition-colors">
                <div className="flex items-center gap-2.5 min-w-0">
                  <span
                    className="w-9 h-9 rounded-full text-white text-[10.5px] font-bold inline-flex items-center justify-center shrink-0 group-hover:bg-[#F5A623] group-hover:text-[#122911] transition-all"
                    style={{
                      backgroundColor: rev.avatarBg || "#1E3A23",
                    }}
                  >
                    {rev.initials ||
                      rev.author?.charAt(0)?.toUpperCase() ||
                      "U"}
                  </span>

                  <div className="min-w-0">
                    <p className="text-[11px] font-bold text-[#122911] group-hover:text-white truncate transition-colors">
                      {rev.author || "Customer"}
                    </p>

                    <p className="text-[9.5px] text-[#7A7E78] group-hover:text-[#B9C6B8] truncate transition-colors">
                      {rev.location || "Bangladesh"}
                    </p>
                  </div>
                </div>

                {rev.verified && (
                  <span className="px-2 py-1 rounded-md bg-[#F3F7F3] group-hover:bg-white/15 text-[#2E7D32] group-hover:text-[#A9E0AE] text-[9px] font-bold shrink-0 transition-colors">
                    Verified Buyer
                  </span>
                )}
              </div>
            </article>
          ))}
        </div>
      ) : (
        <div className="bg-white border border-dashed border-[#DCD7CA] rounded-2xl p-8 sm:p-12 text-center">
          <div className="text-3xl mb-3" aria-hidden="true">
            💬
          </div>

          <h3 className="font-playfair text-lg font-bold text-[#122911] mb-2">
            No Reviews Yet
          </h3>

          <p className="text-xs text-[#7A7E78] leading-relaxed">
            Be the first to share your experience with this product.
          </p>
        </div>
      )}
    </section>
  );
};

export default ProductReviewsSection;
