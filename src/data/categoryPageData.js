import { signatureProducts } from "./signatureFruitsData";

export const categoryHeaderData = {
  eyebrow: "ALL 8 SIGNATURE PURE DRIED FRUITS",
  description:
    "Sub-zero freeze-dried and vacuum-microwave processed with 0% preservatives, zero chemical sulfur dioxide, and 0% added sugar. Retaining 98%+ of orchard-fresh cellular nutrition.",
  badges: [
    {
      id: "bsti",
      title: "BSTI Certified",
      subtitle: "Standard BDS 1157",
      tone: "amber",
    },
    {
      id: "lab-verified",
      title: "100% Lab Verified",
      subtitle: "Zero Added Sugar",
      tone: "green",
    },
  ],
};

export const categoryFilterOptions = {
  packageSizes: [
    { id: "250g", label: "250g Essential Pouch", badge: "250g" },
    { id: "500g", label: "500g Family Pantry", badge: "500g" },
  ],
  healthFocus: [
    {
      id: "immunity",
      label: "Immunity & Vitamin C",
      sub: "Antioxidant & Cellular Defense",
    },
    {
      id: "digestion",
      label: "Digestion & Active Enzymes",
      sub: "Natural Fiber & Gut Health",
    },
    {
      id: "energy",
      label: "Natural Potassium & Sustained Energy",
      sub: "Pre-Workout & Clean Fuel",
    },
  ],
  priceRange: {
    min: 300,
    max: 1500,
    step: 20,
  },
  regions: [
    { id: "rajshahi", label: "Rajshahi Mango Orchards", sub: "Amrapali & Fazli" },
    { id: "srimangal", label: "Srimangal Sylhet", sub: "Honey Queen" },
    { id: "modhupur", label: "Modhupur Forest Tract", sub: "Gala & Khaja" },
    { id: "panchagarh", label: "Panchagarh Eco-Valley", sub: "High-Altitude Berry" },
    { id: "dinajpur", label: "Dinajpur & Khagrachari", sub: "Hill & Orchard" },
  ],
  labBox: {
    title: "Lab-Tested Purity",
    description:
      "Every batch undergoes rigorous moisture (< 3.5%), microbial, and nutrient retention testing before vacuum sealing.",
  },
};

export const categorySortOptions = [
  { value: "most-popular", label: "Most Popular" },
  { value: "price-low-high", label: "Price: Low to High" },
  { value: "price-high-low", label: "Price: High to Low" },
  { value: "name-az", label: "Name: A to Z" },
];

export const categoryMidBannerData = {
  pill: "THE DRY MUNCH ADVANTAGE",
  heading: "Why One 250g Pouch Equals 2.5kg of Fresh Orchard Harvest",
  description:
    "Conventional sun or hot-air drying destroys delicate enzymes and oxidizes vitamins. Our sub-zero freeze-drying and vacuum-microwave process removes water vapor gently at low temperatures inside a high-vacuum chamber—keeping fruit porous, crisp, and nutrient-dense.",
  highlights: [
    "100% Real Fruit",
    "Zero Added Sugar",
    "100% Pure Crunch",
  ],
  concentrationCard: {
    label: "MASS CONCENTRATION",
    rawWeight: "2.5 kg",
    rawCaption: "Fresh Raw Fruit",
    driedWeight: "250 g",
    driedCaption: "Freeze-Dried Pouch",
    footerNote: "10x Nutrient & Flavor Density",
  },
};

const metaById = {
  "rajshahi-amrapali-mango": {
    topPill: "VITAMIN A & CAROTENOIDS",
    topBadge: "Best Seller",
    locationPill: "Amrapali, Rajshahi",
    regionId: "rajshahi",
    focusIds: ["immunity"],
    fullDescription:
      "Luscious golden Amrapali mangoes harvested at peak ripeness in Rajshahi. Bursting with beta-carotene, natural sweetness, and crispy melt-in-mouth crunch.",
    metrics: ["Vitamin A 1,780mcg", "Beta-Carotene 8.4mg", "0% Added Sugar"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 480,
        perGram: "1.92",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳40",
        price: 920,
        perGram: "1.84",
      },
    },
  },
  "srimangal-pineapple": {
    topPill: "ACTIVE BROMELAIN ENZYME",
    topBadge: "",
    locationPill: "Honey Queen, Srimangal",
    regionId: "srimangal",
    focusIds: ["digestion"],
    fullDescription:
      "Deliciously sweet Srimangal Honey Queen pineapple rings dried with high bromelain enzyme retention. Zesty, crisp, and naturally refreshing.",
    metrics: ["Active Bromelain", "Vitamin C 98mg", "Tangy Crisp"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 450,
        perGram: "1.80",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳40",
        price: 860,
        perGram: "1.72",
      },
    },
  },
  "modhupur-jackfruit-crisps": {
    topPill: "HIGH PREBIOTIC FIBER",
    topBadge: "",
    locationPill: "Modhupur Hill Tract, Tangail",
    regionId: "modhupur",
    focusIds: ["digestion", "energy"],
    fullDescription:
      "Bite-sized pieces of wild Modhupur jackfruit with rich aromatic flavor and unique airy crunch. High dietary fiber with zero deep-frying oil.",
    metrics: ["Dietary Fiber 6.4g", "Potassium 910mg", "Zero Deep-Fry Oil"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 380,
        perGram: "1.52",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳40",
        price: 720,
        perGram: "1.44",
      },
    },
  },
  "panchagarh-strawberry": {
    topPill: "ANTHOCYANINS",
    topBadge: "Limited Batch",
    locationPill: "Panchagarh, Rangpur",
    regionId: "panchagarh",
    focusIds: ["immunity"],
    fullDescription:
      "Whole organic strawberries from cool northern Panchagarh farms. Tart-sweet berry flavor with vibrant crimson color and light crisp texture.",
    metrics: ["Vitamin C 142mg", "Antioxidant Rich", "Kids Favorite"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 650,
        perGram: "2.60",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳60",
        price: 1240,
        perGram: "2.48",
      },
    },
  },
  "golden-kiwi-chips": {
    topPill: "VITAMIN E & ACTINIDIN",
    topBadge: "",
    locationPill: "Dinajpur Orchard",
    regionId: "dinajpur",
    focusIds: ["immunity", "digestion"],
    fullDescription:
      "Crisp golden kiwi slices packed with natural Vitamin E, folate, and digestive actinidin. Balanced tangy-sweet crunch for daily wellness.",
    metrics: ["Vitamin C 118mg", "Gut Friendly", "Zero Sugar Added"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 580,
        perGram: "2.32",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳50",
        price: 1110,
        perGram: "2.22",
      },
    },
  },
  "sagar-banana-crunch": {
    topPill: "POTASSIUM & B6 FUEL",
    topBadge: "",
    locationPill: "Madhupur Hill, Tangail",
    regionId: "modhupur",
    focusIds: ["energy"],
    fullDescription:
      "Thinly sliced Sagar banana coins with smooth natural sweetness and clean crunch. Great pre-workout or afternoon energy snack without oil.",
    metrics: ["Potassium 820mg", "Magnesium 68mg", "0% Added Sugar"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 320,
        perGram: "1.28",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳30",
        price: 610,
        perGram: "1.22",
      },
    },
  },
  "crisp-kashmiri-apple": {
    topPill: "SOLUBLE PECTIN & FIBER",
    topBadge: "",
    locationPill: "Khagrachari Hills",
    regionId: "dinajpur",
    focusIds: ["digestion", "energy"],
    fullDescription:
      "Crisp orchard apple wedges preserving natural pectin and polyphenols. Light, delicate crunch with authentic sweet-tart apple aroma.",
    metrics: ["Soluble Pectin 4.2g", "Quercetin Rich", "100% Pure Fruit"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 420,
        perGram: "1.68",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳40",
        price: 800,
        perGram: "1.60",
      },
    },
  },
  "rangamati-red-papaya": {
    topPill: "ACTIVE PAPAIN ENZYME",
    topBadge: "",
    locationPill: "Kaptai & Hill Tracts, Rangamati",
    regionId: "dinajpur",
    focusIds: ["digestion", "immunity"],
    fullDescription:
      "Sweet sun-ripened Red Lady papaya strips from Rangamati hills. Rich in papain enzyme and beta-carotene with soft-crunch finish.",
    metrics: ["Papain Enzyme", "Vitamin A 1,450mcg", "Skin Radiance"],
    variants: {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: 360,
        perGram: "1.44",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳30",
        price: 690,
        perGram: "1.38",
      },
    },
  },
};

export const categoryProducts = signatureProducts.map((item, idx) => {
  const extra = metaById[item.id] || {};
  return {
    ...item,
    popularityIndex: idx,
    topPill: extra.topPill || item.originTag,
    topBadge: extra.topBadge || "",
    locationPill: extra.locationPill || item.subOrigin,
    regionId: extra.regionId || "rajshahi",
    focusIds: extra.focusIds || ["immunity"],
    fullDescription: extra.fullDescription || item.description,
    metrics: extra.metrics || item.tags,
    variants: extra.variants || {
      "250g": {
        title: "250g Pouch",
        subtitle: "Personal Snacking",
        price: item.variants?.["250g"]?.price || 450,
        perGram: item.variants?.["250g"]?.perGram || "1.80",
      },
      "500g": {
        title: "500g Pantry",
        subtitle: "Save ৳50",
        price: item.variants?.["500g"]?.price || 850,
        perGram: item.variants?.["500g"]?.perGram || "1.70",
      },
    },
  };
});