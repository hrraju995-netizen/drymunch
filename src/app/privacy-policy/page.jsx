import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Privacy Policy | Dry Munch Bangladesh",
  description: "How Dry Munch protects customer phone numbers, shipping addresses, and digital payment records.",
};

export default function PrivacyPolicyPage() {
  return (
    <CmsPageView
      slug="privacy-policy"
      fallbackTitle="Privacy Policy"
      fallbackEyebrow="DATA PROTECTION & TRUST"
      fallbackSubtitle="How Dry Munch Ltd. handles and encrypts your checkout and delivery records."
      fallbackHtml="<p>We never sell or rent customer phone numbers or delivery addresses to third-party advertisers.</p>"
    />
  );
}
