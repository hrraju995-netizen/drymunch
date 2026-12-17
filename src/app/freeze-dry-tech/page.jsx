import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Freeze-Dry Tech (-40°C) | Dry Munch Bangladesh",
  description: "Inside our 3-stage flash-freeze, vacuum sublimation, and nitrogen-flushed foil sealing facility.",
};

export default function FreezeDryTechPage() {
  return (
    <CmsPageView
      slug="freeze-dry-tech"
      fallbackTitle="Sub-Zero Freeze-Dry Technology (-40°C)"
      fallbackEyebrow="PHARMACEUTICAL-GRADE ENGINEERING"
      fallbackSubtitle="Three precision stages: flash freezing, deep-vacuum sublimation, and nitrogen-flushed moisture barrier sealing."
      fallbackHtml="<p>Every slice retains crisp cellular honeycombs with zero oil, zero sugar, and zero chemical preservatives.</p>"
    />
  );
}
