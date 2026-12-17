import { categoryProducts } from "./categoryPageData";

const defaultReviews = [
  {
    id: "rev-1",
    initials: "FY",
    avatarBg: "#1E3A23",
    author: "Dr. Farhana Yasmin",
    location: "Gulshan-2, Dhaka",
    verified: true,
    rating: 5,
    timeAgo: "Yesterday",
    headline: "Finally, real orchard aroma without syrupy sugar",
    body: "Every dried fruit in Dhaka supermarket shelves is often dipped in glucose or feels chewy. This has authentic fruit aroma and a crisp, airy crunch that stays fresh in the pouch.",
  },
  {
    id: "rev-2",
    initials: "TC",
    avatarBg: "#F5A623",
    author: "Tanvir Chowdhury",
    location: "Nasirabad, Chattogram",
    verified: true,
    rating: 5,
    timeAgo: "3 days ago",
    headline: "Shipped to Chattogram in 48 hours in perfect vacuum seal",
    body: "Ordered the 500g family pack via bKash. Even with coastal humidity during courier transit, the multi-layer foil pouch kept every slice crisp and flavorful.",
  },
  {
    id: "rev-3",
    initials: "SK",
    avatarBg: "#122911",
    author: "Samira Khan",
    location: "Sector 4, Uttara",
    verified: true,
    rating: 5,
    timeAgo: "1 week ago",
    headline: "Best snack for my morning workout & yogurt bowl",
    body: "I crumble pieces into Greek yogurt or overnight oats. Unlike hard sun-dried pieces, these soften gently with pure natural fruit sweetness and zero artificial glaze.",
  },
];

const overridesBySlug = {
  "rajshahi-amrapali-mango": {
    batchCode: "ORCHARD BATCH #2024-VMD-08",
    originPill: "100% AMRAPALI SINGLE-ORIGIN",
    galleryBadge: "Vacuum Microwave Crisp Tech",
    title: "Rajshahi Amrapali Dried Mango Crisps",
    shortSubtitle:
      "Vacuum Microwave Dried at 38°C to lock in authentic Rajshahi orchard nectar sweetness with zero chewy leather texture—delivering a distinctive light honeycomb crunch.",
    rating: "4.9",
    reviewCountText: "184 Verified Bangladeshi Reviews",
    stockText: "In Stock",
    vatNote: "VAT & Taxes Included",
    packNote: "Air-tight Nitrogen Flushed",
    packs: {
      "250g": {
        label: "250g Pouch",
        subtitle: "Individual / Snack Size",
        price: 480,
        perGram: "1.92",
        meta: "✓",
      },
      "500g": {
        label: "500g Family Pack",
        subtitle: "Save ৳40 Value",
        price: 920,
        perGram: "1.84",
        meta: "",
      },
    },
    retentionBars: [
      {
        label: "Dry Munch Vacuum Microwave Drying (38°C)",
        percent: 98,
        valueText: "98% Retention",
        color: "#0E3414",
        highlighted: true,
      },
      {
        label: "Traditional Freeze Drying (-40°C Lyophilization)",
        percent: 92,
        valueText: "92% Retention",
        color: "#6E736C",
        highlighted: false,
      },
      {
        label: "Standard Commercial Hot-Air Tunnel (70°C+)",
        percent: 42,
        valueText: "42% Retention (Enzymes Destroyed)",
        color: "#D97A7A",
        highlighted: false,
      },
    ],
    nutritionMeta: "Serving Size: 100g (Approx. 4 fresh mangoes)",
    nutritionRows: [
      { label: "Energy / Calories", value: "320 kcal", highlight: "green" },
      { label: "Dietary Fiber (Supports Digestion)", value: "9.4 g (34% Daily Value)" },
      { label: "Natural Vitamin A (as Beta-Carotene)", value: "780 mcg RAE (87% DV)" },
      { label: "Natural Vitamin C (Bioactive Ascorbic Acid)", value: "48 mg (53% DV)" },
      { label: "Potassium (Electrolyte Balance)", value: "450 mg (10% DV)" },
      { label: "Natural Fruit Fructose & Glucose", value: "58 g" },
      { label: "Added Refined Sugar / Syrups", value: "0.00 g (Strictly Zero)", highlight: "amber" },
      { label: "Artificial Sulfites & Colorants", value: "0.00 mg (None)", highlight: "amber" },
    ],
  },
};

export const getProductDetailsBySlug = (slug, { allowFallback = false } = {}) => {
  if (!slug && !allowFallback) return null;
  const matched = categoryProducts.find((item) => item.id === slug);
  if (!matched && !allowFallback) return null;
  const baseProduct = matched || categoryProducts[0];
  const extra = overridesBySlug[baseProduct.id] || {};

  const p250 = baseProduct.variants?.["250g"]?.price || 480;
  const g250 = baseProduct.variants?.["250g"]?.perGram || "1.92";
  const p500 = baseProduct.variants?.["500g"]?.price || p250 * 2 - 40;
  const g500 = baseProduct.variants?.["500g"]?.perGram || "1.84";
  const save500 = Math.max(0, p250 * 2 - p500);

  const packs = extra.packs || {
    "250g": {
      label: "250g Pouch",
      subtitle: "Individual / Snack Size",
      price: p250,
      perGram: g250,
      meta: "✓",
    },
    "500g": {
      label: "500g Family Pack",
      subtitle: save500 > 0 ? `Save ৳${save500} Value` : "Family Pack",
      price: p500,
      perGram: g500,
      meta: "",
    },
  };

  const galleryItems = [
    {
      id: "pouch",
      tabLabel: "Pouch",
      caption: "Nitrogen-flushed stand-up foil pouch",
      image: baseProduct.image,
    },
    {
      id: "texture",
      tabLabel: "Texture",
      caption: "Porous, crisp honeycomb cellular structure",
      image: baseProduct.image,
    },
    {
      id: "serving",
      tabLabel: "Serving",
      caption: "Ready for snacking, bowls & tiffin",
      image: baseProduct.image,
    },
    {
      id: "lab-tech",
      tabLabel: "Lab Tech",
      caption: "Low-temp vacuum chamber preservation",
      image: baseProduct.image,
    },
  ];

  const retentionBars = extra.retentionBars || [
    {
      label: "Dry Munch Vacuum Microwave Drying (38°C)",
      percent: 98,
      valueText: "98% Retention",
      color: "#0E3414",
      highlighted: true,
    },
    {
      label: "Traditional Freeze Drying (-40°C Lyophilization)",
      percent: 92,
      valueText: "92% Retention",
      color: "#6E736C",
      highlighted: false,
    },
    {
      label: "Standard Commercial Hot-Air Tunnel (70°C+)",
      percent: 42,
      valueText: "42% Retention (Enzymes Destroyed)",
      color: "#D97A7A",
      highlighted: false,
    },
  ];

  const nutritionRows = extra.nutritionRows || [
    { label: "Energy / Calories", value: "310 kcal", highlight: "green" },
    { label: "Dietary Fiber (Supports Digestion)", value: "8.8 g (31% Daily Value)" },
    { label: "Natural Vitamin A (as Beta-Carotene)", value: "690 mcg RAE (77% DV)" },
    { label: "Natural Vitamin C (Bioactive Ascorbic Acid)", value: "54 mg (60% DV)" },
    { label: "Potassium (Electrolyte Balance)", value: "420 mg (9% DV)" },
    { label: "Natural Fruit Fructose & Glucose", value: "54 g" },
    { label: "Added Refined Sugar / Syrups", value: "0.00 g (Strictly Zero)", highlight: "amber" },
    { label: "Artificial Sulfites & Colorants", value: "0.00 mg (None)", highlight: "amber" },
  ];

  const relatedProducts = categoryProducts.filter(
    (item) => item.id !== baseProduct.id
  );

  return {
    id: baseProduct.id,
    batchCode: extra.batchCode || "ORCHARD BATCH #2024-VMD-12",
    originPill:
      extra.originPill || `${(baseProduct.locationPill || "SINGLE-ORIGIN").toUpperCase()}`,
    galleryBadge: extra.galleryBadge || "Vacuum Microwave Crisp Tech",
    title: extra.title || baseProduct.title,
    shortSubtitle: extra.shortSubtitle || baseProduct.fullDescription,
    rating: extra.rating || "4.9",
    reviewCountText: extra.reviewCountText || "162 Verified Bangladeshi Reviews",
    stockText: extra.stockText || baseProduct.stockStatus || "In Stock",
    vatNote: extra.vatNote || "VAT & Taxes Included",
    packNote: extra.packNote || "Air-tight Nitrogen Flushed",
    packs,
    galleryItems,
    guarantees: [
      { id: "sugar", title: "0% Added Sugar", subtitle: "Pure fruit sweetness" },
      {
        id: "preservatives",
        title: "Zero Preservatives",
        subtitle: "No sulfur dioxide or additives",
      },
      {
        id: "shelf",
        title: "12-Mo Freshness",
        subtitle: "Multi-barrier foil pouch",
      },
    ],
    delivery: {
      dhakaTitle: "Inside Dhaka Express:",
      dhakaFee: "৳80 (1–2 Days)",
      dhakaSub: "Dispatched directly from Tejgaon Food Labs via eco-van courier.",
      nationwideTitle: "All Bangladesh Districts:",
      nationwideFee: "৳120 (3–4 Days)",
      nationwideSub:
        "Steadfast / SA Paribahan express courier with safe fragile packaging.",
      codNote: "Cash on Delivery (COD) available nationwide with 0% prepayment.",
    },
    nutritionEyebrow: "LABORATORY NUTRITIONAL PROFILE",
    nutritionHeading: "Pure Orchard Bioactive Retention",
    nutritionLead:
      "Unlike industrial sun drying which oxidizes nutrients or commercial heat dehydrators that scorch enzymes, Vacuum Microwave Drying (VMD) boils water out at human body temperatures inside a negative atmosphere chamber.",
    retentionTitle: "Bioactive Vitamin & Enzyme Retention",
    retentionSub: `Independent laboratory chromatography test measuring preservation of heat-sensitive bio-nutrients in ${baseProduct.title} after drying.`,
    retentionBars,
    retentionLabNote:
      "Tested in compliance with BSTI ISO-17025 Certified Agricultural Bio-assay, Dhaka.",
    nutritionTitle: "Nutrition Facts",
    nutritionMeta: extra.nutritionMeta || "Serving Size: 100g Pure Dried Fruit",
    nutritionBadge: "100% Pure Fruit",
    nutritionRows,
    relatedEyebrow: "HERITAGE HARVEST OF BANGLADESH",
    relatedHeading: `Explore ${relatedProducts.length} Other Pure Dried Fruits`,
    relatedSub:
      "Every pack dried using identical low-temperature Vacuum Microwave technology without sugar or chemical glazes.",
    relatedProducts,
    reviewsEyebrow: "REAL BANGLADESHI HOUSEHOLDS",
    reviewsHeading: "Customer Experiences & Taste Tests",
    initialReviews: defaultReviews,
  };
};