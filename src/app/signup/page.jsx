"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { toast } from "react-toastify";
import {
  User,
  Mail,
  Lock,
  Eye,
  EyeOff,
  Phone,
  ArrowRight,
  ShieldCheck,
} from "lucide-react";
import { useAuth } from "@/context/AuthContext";
import { useSiteConfig } from "@/context/SiteConfigContext";

const SignupPage = ({ onSignupSuccess }) => {
  const router = useRouter();
  const { user, register } = useAuth();
  const { config } = useSiteConfig();
  const otherCfg = config?.pages?.other || {};
  const [formData, setFormData] = useState({
    fullName: "",
    email: "",
    phone: "",
    password: "",
    confirmPassword: "",
    agreeTerms: true,
  });

  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    if (user && !onSignupSuccess) {
      router.replace("/");
    }
  }, [user, onSignupSuccess, router]);

  const handleChange = (field, value) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (!formData.fullName.trim()) {
      toast.error("Please enter your full name.");
      return;
    }

    if (!formData.email.trim()) {
      toast.error("Please enter your email address.");
      return;
    }

    if (formData.password.length < 6) {
      toast.error("Password must be at least 6 characters.");
      return;
    }

    if (formData.password !== formData.confirmPassword) {
      toast.error("Passwords do not match.");
      return;
    }

    if (!formData.agreeTerms) {
      toast.error("Please accept the Terms & Privacy Policy to continue.");
      return;
    }

    setIsSubmitting(true);
    try {
      const res = await register({
        fullName: formData.fullName.trim(),
        email: formData.email.trim(),
        phone: formData.phone.trim(),
        password: formData.password,
        confirmPassword: formData.confirmPassword,
      });
      toast.success(`Welcome to Dry Munch, ${formData.fullName.trim()}!`);
      if (onSignupSuccess) {
        onSignupSuccess(res?.user || formData);
      } else {
        router.push("/");
      }
    } catch (err) {
      toast.error(err?.message || "Could not create account.");
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <section className="w-full bg-[#FAF9F5] font-jakarta py-8 sm:py-14 lg:py-16 border-b border-[#EFECE6]">
      <div className="container px-3.5 sm:px-6 lg:px-8">
        <div className="max-w-md mx-auto">
          {/* Top Eyebrow & Heading */}
          <div className="text-center mb-5 sm:mb-7">
            <p className="text-[9.5px] sm:text-[10.5px] font-bold uppercase tracking-[0.14em] text-[#8B5E2B] mb-1.5 sm:mb-2">
              {otherCfg.signup_eyebrow || "HARVEST MEMBER ACCOUNT"}
            </p>
            <h1 className="font-playfair text-[28px] sm:text-4xl font-bold text-[#122911] leading-tight tracking-tight mb-1.5">
              {otherCfg.signup_heading || "Create Your Account"}
            </h1>
            <p className="text-xs sm:text-[13px] text-[#5C635A] leading-relaxed">
              {otherCfg.signup_subtitle || "Join Dry Munch to track orders, save favorites, and get fresh orchard batch alerts."}
            </p>
          </div>

          {/* Signup Card */}
          <div className="bg-white rounded-2xl sm:rounded-[24px] border border-[#ECE8DF] p-4 sm:p-7 shadow-2xs">
            <form onSubmit={handleSubmit} className="space-y-3.5 sm:space-y-4">
              {/* Full Name */}
              <div>
                <label
                  htmlFor="signup-name"
                  className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19] mb-1.5"
                >
                  Full Name <span className="text-[#B91C1C]">*</span>
                </label>
                <div className="relative">
                  <User className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="signup-name"
                    type="text"
                    value={formData.fullName}
                    onChange={(e) => handleChange("fullName", e.target.value)}
                    placeholder="Enter your full name"
                    required
                    className="w-full h-10 sm:h-11 pl-10 pr-3.5 rounded-xl bg-[#FAF9F5] border border-[#E5E1D7] focus:border-[#122911] focus:bg-white text-xs sm:text-[13px] text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
                  />
                </div>
              </div>

              {/* Email */}
              <div>
                <label
                  htmlFor="signup-email"
                  className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19] mb-1.5"
                >
                  Email Address <span className="text-[#B91C1C]">*</span>
                </label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="signup-email"
                    type="email"
                    value={formData.email}
                    onChange={(e) => handleChange("email", e.target.value)}
                    placeholder="you@example.com"
                    required
                    className="w-full h-10 sm:h-11 pl-10 pr-3.5 rounded-xl bg-[#FAF9F5] border border-[#E5E1D7] focus:border-[#122911] focus:bg-white text-xs sm:text-[13px] text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
                  />
                </div>
              </div>

              {/* Mobile Number (Optional) */}
              <div>
                <label
                  htmlFor="signup-phone"
                  className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19] mb-1.5"
                >
                  Mobile Number{" "}
                  <span className="text-[10px] font-medium text-[#7A7E78]">
                    (Optional)
                  </span>
                </label>
                <div className="relative">
                  <Phone className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="signup-phone"
                    type="tel"
                    value={formData.phone}
                    onChange={(e) => handleChange("phone", e.target.value)}
                    placeholder="+880 17XX-XXXXXX"
                    className="w-full h-10 sm:h-11 pl-10 pr-3.5 rounded-xl bg-[#FAF9F5] border border-[#E5E1D7] focus:border-[#122911] focus:bg-white text-xs sm:text-[13px] text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
                  />
                </div>
              </div>

              {/* Password */}
              <div>
                <label
                  htmlFor="signup-password"
                  className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19] mb-1.5"
                >
                  Password <span className="text-[#B91C1C]">*</span>
                </label>
                <div className="relative">
                  <Lock className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="signup-password"
                    type={showPassword ? "text" : "password"}
                    value={formData.password}
                    onChange={(e) => handleChange("password", e.target.value)}
                    placeholder="At least 6 characters"
                    required
                    className="w-full h-10 sm:h-11 pl-10 pr-10 rounded-xl bg-[#FAF9F5] border border-[#E5E1D7] focus:border-[#122911] focus:bg-white text-xs sm:text-[13px] text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword((prev) => !prev)}
                    aria-label={showPassword ? "Hide password" : "Show password"}
                    className="text-[#6A6F68] hover:text-[#122911] absolute right-3 top-1/2 -translate-y-1/2 p-1 cursor-pointer"
                  >
                    {showPassword ? (
                      <EyeOff className="w-4 h-4" />
                    ) : (
                      <Eye className="w-4 h-4" />
                    )}
                  </button>
                </div>
              </div>

              {/* Confirm Password */}
              <div>
                <label
                  htmlFor="signup-confirm-password"
                  className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19] mb-1.5"
                >
                  Confirm Password <span className="text-[#B91C1C]">*</span>
                </label>
                <div className="relative">
                  <Lock className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="signup-confirm-password"
                    type={showConfirmPassword ? "text" : "password"}
                    value={formData.confirmPassword}
                    onChange={(e) =>
                      handleChange("confirmPassword", e.target.value)
                    }
                    placeholder="Re-enter your password"
                    required
                    className="w-full h-10 sm:h-11 pl-10 pr-10 rounded-xl bg-[#FAF9F5] border border-[#E5E1D7] focus:border-[#122911] focus:bg-white text-xs sm:text-[13px] text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
                  />
                  <button
                    type="button"
                    onClick={() => setShowConfirmPassword((prev) => !prev)}
                    aria-label={
                      showConfirmPassword
                        ? "Hide confirm password"
                        : "Show confirm password"
                    }
                    className="text-[#6A6F68] hover:text-[#122911] absolute right-3 top-1/2 -translate-y-1/2 p-1 cursor-pointer"
                  >
                    {showConfirmPassword ? (
                      <EyeOff className="w-4 h-4" />
                    ) : (
                      <Eye className="w-4 h-4" />
                    )}
                  </button>
                </div>
              </div>

              {/* Terms Checkbox */}
              <label className="flex items-start gap-2 pt-1 cursor-pointer select-none">
                <input
                  type="checkbox"
                  checked={formData.agreeTerms}
                  onChange={(e) => handleChange("agreeTerms", e.target.checked)}
                  className="mt-0.5 w-3.5 h-3.5 rounded accent-[#122911] shrink-0 cursor-pointer"
                />
                <span className="text-[10.5px] sm:text-[11px] text-[#5C635A] leading-snug">
                  I agree to the{" "}
                  <Link
                    href="/terms"
                    className="font-bold text-[#122911] underline underline-offset-2"
                  >
                    Terms of Service
                  </Link>{" "}
                  and{" "}
                  <Link
                    href="/privacy-policy"
                    className="font-bold text-[#122911] underline underline-offset-2"
                  >
                    Privacy Policy
                  </Link>
                  .
                </span>
              </label>

              {/* Submit Button */}
              <button
                type="submit"
                disabled={isSubmitting}
                className="w-full h-11 rounded-xl bg-[#122911] hover:bg-[#1B3B19] disabled:opacity-60 text-white text-xs sm:text-[13px] font-bold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer mt-1"
              >
                <span>
                  {isSubmitting ? "Creating Account..." : (otherCfg.signup_btn_label || "Create Account")}
                </span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </form>

            {/* Footer Switch to Login */}
            <div className="mt-5 pt-4 border-t border-[#F2EFE7] text-center">
              <p className="text-xs text-[#5C635A]">
                {otherCfg.signup_switch_text || "Already have an account?"}{" "}
                <Link
                  href="/login"
                  className="font-bold text-[#122911] hover:text-[#2E7D32] underline underline-offset-2"
                >
                  {otherCfg.signup_switch_cta || "Sign In"}
                </Link>
              </p>
            </div>
          </div>

          {/* Trust Note */}
          <div className="mt-4 flex items-center justify-center gap-1.5 text-[10px] text-[#7A7E78]">
            <ShieldCheck className="w-3.5 h-3.5 text-[#2E7D32] shrink-0" />
            <span>{otherCfg.signup_trust_note || "100% Pure Freeze-Dried Harvest • Secure Account"}</span>
          </div>
        </div>
      </div>
    </section>
  );
};

export default SignupPage;