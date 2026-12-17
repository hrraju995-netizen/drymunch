import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Our Story | Dry Munch Bangladesh",
  description: "Discover how Dry Munch sources heirloom Bangladeshi fruits from Rajshahi, Barishal, and Srimangal.",
};

export default function OurStoryPage() {
  return (
    <CmsPageView
      slug="our-story"
      fallbackTitle="Our Story — From Bengal Orchards to Your Pantry"
      fallbackEyebrow="SINGLE-ORIGIN HERITAGE"
      fallbackSubtitle="Partnering with 42+ orchards across Rajshahi, Bogura, Barishal, and Srimangal to deliver pure freeze-dried superfoods."
      fallbackHtml="<p>Dry Munch partners directly with Bangladeshi orchards to craft pure -40°C freeze-dried fruits without added sugar or preservatives.</p>"
    />
  );
}
