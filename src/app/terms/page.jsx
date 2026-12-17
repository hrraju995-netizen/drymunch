import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Terms & Conditions | Dry Munch Bangladesh",
  description: "Read Dry Munch terms for shipping fees, cash on delivery, and replacement guarantee.",
};

export default function TermsPage() {
  return (
    <CmsPageView
      slug="terms"
      fallbackTitle="Terms & Conditions"
      fallbackEyebrow="ORDERS, SHIPPING & RETURNS"
      fallbackSubtitle="Transparent delivery, cash-on-delivery inspection, and freshness replacement terms across Bangladesh."
      fallbackHtml="<p>Standard Dhaka Metro delivery is ৳80 and Nationwide is ৳120, or free above our active order threshold.</p>"
    />
  );
}
