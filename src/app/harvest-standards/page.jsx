import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Harvest Standards | Dry Munch Bangladesh",
  description: "Explore Dry Munch orchard selection, pesticide screening, BSTI and Halal certification.",
};

export default function HarvestStandardsPage() {
  return (
    <CmsPageView
      slug="harvest-standards"
      fallbackTitle="Single-Origin Harvest & Quality Standards"
      fallbackEyebrow="FARM-TO-FOIL TRACEABILITY"
      fallbackSubtitle="Every pouch carries a Heritage Batch code tracing the orchard district and moisture certification."
      fallbackHtml="<p>100% ripe tree-harvested lots inspected for purity, BSTI compliance, and Halal certification.</p>"
    />
  );
}
