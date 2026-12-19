"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { toast } from "react-toastify";
import { Mail, Lock, Eye, EyeOff, ArrowRight, ShieldCheck } from "lucide-react";
import { useAuth } from "@/context/AuthContext";
import { useSiteConfig } from "@/context/SiteConfigContext";

const LoginPage = ({ onLoginSuccess }) => {
  const router = useRouter();
  const { user, login, forgotPassword } = useAuth();
  const { config } = useSiteConfig();
  const otherCfg = config?.pages?.other || {};
  const [formData, setFormData] = useState({
    email: "",
    password: "",
    rememberMe: true,
  });

  const [showPassword, setShowPassword] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    if (user && !onLoginSuccess) {
      router.replace("/");
    }
  }, [user, onLoginSuccess, router]);

  const handleChange = (field, value) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleForgotPassword = async () => {
    if (!formData.email.trim()) {
      toast.info("Enter your email address first to reset your password.");
      return;
    }
    try {
      const res = await forgotPassword(formData.email.trim());
      toast.success(res?.message || `Password reset link sent to ${formData.email.trim()}`);
    } catch (err) {
      toast.error(err?.message || "Unable to send reset request.");
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (!formData.email.trim()) {
      toast.error("Please enter your email address.");
      return;
    }

    if (!formData.password.trim()) {
      toast.error("Please enter your password.");
      return;
    }

    setIsSubmitting(true);
    try {
      const res = await login({
        email: formData.email.trim(),
        password: formData.password,
        remember: formData.rememberMe,
      });
      toast.success(res?.message || "Signed in successfully!");
      if (onLoginSuccess) {
        onLoginSuccess(res?.user || formData);
      } else {
        router.push("/");
      }
    } catch (err) {
      toast.error(err?.message || "Invalid email or password.");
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
              {otherCfg.login_eyebrow || "WELCOME BACK TO DRY MUNCH"}
            </p>
            <h1 className="font-playfair text-[28px] sm:text-4xl font-bold text-[#122911] leading-tight tracking-tight mb-1.5">
              {otherCfg.login_heading || "Sign In to Your Account"}
            </h1>
            <p className="text-xs sm:text-[13px] text-[#5C635A] leading-relaxed">
              {otherCfg.login_subtitle || "Access your harvest orders, saved items, and faster checkout."}
            </p>
          </div>

          {/* Login Card */}
          <div className="bg-white rounded-2xl sm:rounded-[24px] border border-[#ECE8DF] p-4 sm:p-7 shadow-2xs">
            <form onSubmit={handleSubmit} className="space-y-4">
              {/* Email */}
              <div>
                <label
                  htmlFor="login-email"
                  className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19] mb-1.5"
                >
                  Email Address <span className="text-[#B91C1C]">*</span>
                </label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="login-email"
                    type="email"
                    value={formData.email}
                    onChange={(e) => handleChange("email", e.target.value)}
                    placeholder="you@example.com"
                    required
                    className="w-full h-10 sm:h-11 pl-10 pr-3.5 rounded-xl bg-[#FAF9F5] border border-[#E5E1D7] focus:border-[#122911] focus:bg-white text-xs sm:text-[13px] text-[#122911] placeholder-[#9BA098] focus:outline-none transition-colors"
                  />
                </div>
              </div>

              {/* Password */}
              <div>
                <div className="flex items-center justify-between gap-2 mb-1.5">
                  <label
                    htmlFor="login-password"
                    className="block text-[10.5px] sm:text-xs font-bold text-[#1A1D19]"
                  >
                    Password <span className="text-[#B91C1C]">*</span>
                  </label>
                  <button
                    type="button"
                    onClick={handleForgotPassword}
                    className="text-[10.5px] font-semibold text-[#8B5E2B] hover:text-[#122911] cursor-pointer"
                  >
                    Forgot password?
                  </button>
                </div>

                <div className="relative">
                  <Lock className="w-4 h-4 text-[#7A7E78] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    id="login-password"
                    type={showPassword ? "text" : "password"}
                    value={formData.password}
                    onChange={(e) => handleChange("password", e.target.value)}
                    placeholder="Enter your password"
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

              {/* Remember Me */}
              <label className="flex items-center gap-2 cursor-pointer select-none">
                <input
                  type="checkbox"
                  checked={formData.rememberMe}
                  onChange={(e) => handleChange("rememberMe", e.target.checked)}
                  className="w-3.5 h-3.5 rounded accent-[#122911] cursor-pointer"
                />
                <span className="text-[11px] text-[#5C635A] font-medium">
                  {otherCfg.login_remember_label || "Keep me signed in on this device"}
                </span>
              </label>

              {/* Submit Button */}
              <button
                type="submit"
                disabled={isSubmitting}
                className="w-full h-11 rounded-xl bg-[#122911] hover:bg-[#1B3B19] disabled:opacity-60 text-white text-xs sm:text-[13px] font-bold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer"
              >
                <span>{isSubmitting ? "Signing In..." : (otherCfg.login_btn_label || "Sign In")}</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </form>

            {/* Footer Switch to Signup */}
            <div className="mt-5 pt-4 border-t border-[#F2EFE7] text-center">
              <p className="text-xs text-[#5C635A]">
                {otherCfg.login_switch_text || "New to Dry Munch?"}{" "}
                <Link
                  href="/signup"
                  className="font-bold text-[#122911] hover:text-[#2E7D32] underline underline-offset-2"
                >
                  {otherCfg.login_switch_cta || "Create an Account"}
                </Link>
              </p>
            </div>
          </div>

          {/* Trust Note */}
          <div className="mt-4 flex items-center justify-center gap-1.5 text-[10px] text-[#7A7E78]">
            <ShieldCheck className="w-3.5 h-3.5 text-[#2E7D32] shrink-0" />
            <span>{otherCfg.login_trust_note || "Protected Login • Instant Order Tracking"}</span>
          </div>
        </div>
      </div>
    </section>
  );
};

export default LoginPage;