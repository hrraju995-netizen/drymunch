import CmsPageView from "../../components/CmsPageView";

export const metadata = {
  title: "Nutrition Science | Dry Munch Bangladesh",
  description: "Learn why sub-zero freeze-drying retains 98%+ natural Vitamin C, potassium, and enzymes.",
};

export default function NutritionSciencePage() {
  return (
    <CmsPageView
      slug="nutrition-science"
      fallbackTitle="Nutrition Science — Why 98%+ Vitamins Survive"
      fallbackEyebrow="BCSIR & SGS LAB VALIDATED"
      fallbackSubtitle="Sub-zero sublimation preserves heat-sensitive vitamins and live enzymes destroyed by conventional hot-air drying."
      fallbackHtml="<p>Lab verification demonstrates under 2% residual moisture and 98%+ nutrient preservation.</p>"
    />
  );
}
