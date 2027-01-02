const tours = ["Казбеги и Гергети", "Винная Кахетия", "Тбилиси и Мцхета"].map(
  (title, i) => ({
    id: i + 1,
    slug: "test" + i,
    title,
    robots: i === 1 ? "NoIndex, follow" : "index, follow",
    canonical_url: i === 2 ? "/tours/test0" : null,
    category: ["mountain", "wine", "oneday"][i],
    region: ["Казбеги", "Кахетия", "Тбилиси"][i],
    price_type: ["person", "group", "vehicle"][i],
    price: 85.5 + 20 * i,
    currency: "₾",
    duration_days: i ? "1 день" : "3 дня",
    day_count: i ? 1 : 3,
    vehicle_options:
      i === 2
        ? [
            { name: "Седан", capacity: 3, rate: 125.5 },
            { name: "Минивэн", capacity: 7, rate: 230 },
          ]
        : [],
    rating: 4.8,
    reviews_count: 3,
    group_size: "До 8 человек",
    short_description: "Экскурсия по Грузии",
    full_description: "Экскурсия по Грузии",
    route_summary: title,
    highlights: ["Панорама"],
    gallery: ["/icon.svg", "/favicon.ico"],
    included: ["Гид"],
    excluded: [],
    itinerary: [],
    seo_keywords: [],
    guide: {},
    available_dates: i ? [] : ["2020-01-01", "2030-01-01"],
    is_active: true,
  }),
);
require("http")
  .createServer((q, r) => {
    let p = q.url.split("?")[0];
    r.setHeader("Content-Type", "application/json");
    r.end(
      JSON.stringify({
        data: p.endsWith("settings")
          ? null
          : p.endsWith("tours")
            ? tours
            : p.includes("/tours/")
              ? tours.find((t) => p.endsWith(t.slug)) || null
              : [],
      }),
    );
  })
  .listen(8101, "127.0.0.1");
