import React from "react";

const StarRow = ({ count = 5 }) => {
  const safeCount = Math.max(1, Math.min(5, Math.round(Number(count) || 5)));
  return (
    <div
      className="flex items-center gap-1"
      aria-label={`${safeCount} out of 5 stars`}
    >
      {Array.from({ length: 5 }).map((_, idx) => (
        <svg
          key={idx}
          xmlns="http://www.w3.org/2000/svg"
          viewBox="0 0 20 20"
          fill="currentColor"
          className={`w-3.5 h-3.5 shrink-0 ${
            idx < safeCount ? "text-[#D49B27]" : "text-[#E2DDD2]"
          }`}
          aria-hidden="true"
        >
          <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
        </svg>
      ))}
    </div>
  );
};

const CustomerReviewCard = ({ review }) => {
  return (
    <article className="w-full h-full flex flex-col justify-between bg-white rounded-2xl sm:rounded-[22px] border border-[#ECE8DF] p-4 sm:p-6 lg:p-7 shadow-2xs hover:shadow-md hover:border-[#DCD5C7] transition-all duration-300 font-jakarta min-h-0 sm:min-h-[275px] lg:min-h-[295px]">
      <div>
        {/* Star Rating */}
        <div className="mb-3 sm:mb-4">
          <StarRow count={review.rating || 5} />
        </div>

        {/* Review Quote */}
        <blockquote className="text-xs sm:text-[13px] text-[#3B4039] leading-[1.65] sm:leading-[1.68] font-normal mb-4 sm:mb-6 break-words">
          {review.quote}
        </blockquote>
      </div>

      {/* Reviewer Info Footer */}
      <div className="flex items-center gap-3 pt-2 border-t border-[#F4F1EA]">
        <div
          className="w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-[10.5px] sm:text-[11px] font-bold shrink-0 tracking-tight"
          style={{
            backgroundColor: review.avatarBg || "#1F3A24",
            color: review.avatarText || "#FFFFFF",
          }}
        >
          {review.initials}
        </div>

        <div className="flex flex-col leading-tight min-w-0">
          <span className="font-playfair text-[13px] sm:text-[13.5px] font-bold text-[#122911] truncate">
            {review.name}
          </span>
          <span className="text-[10px] sm:text-[10.5px] text-[#787D76] mt-0.5 truncate">
            {review.location} • {review.badge}
          </span>
        </div>
      </div>
    </article>
  );
};

export default CustomerReviewCard;