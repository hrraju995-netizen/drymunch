import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Contact Us | Dry Munch Bangladesh",
  description: "Reach Dry Munch Ltd. in Gulshan-2, Dhaka via hotline +880 1711-234567 or concierge@drymunch.com.",
};

export default function ContactPage() {
  return (
    <CmsPageView
      slug="contact"
      fallbackTitle="Contact Dry Munch Concierge"
      fallbackEyebrow="DHAKA HQ & 64-DISTRICT SUPPORT"
      fallbackSubtitle="House 42, Road 11, Gulshan-2, Dhaka-1212 • +880 1711-234567 • concierge@drymunch.com"
      fallbackHtml="<p>Order Hotline / WhatsApp: +880 1711-234567 (9:00 AM – 10:00 PM daily).</p>"
    />
  );
}
