import type { MetadataRoute } from "next";

export default function manifest(): MetadataRoute.Manifest {
  return {
    name: "GeoTours — Авторские туры по Грузии",
    short_name: "GeoTours",
    description:
      "Авторские групповые и индивидуальные туры по Грузии на русском языке: Казбеги, Кахетия, Сванетия, Вардзиа и Тбилиси.",
    start_url: "/",
    display: "standalone",
    background_color: "#f9f9fd",
    theme_color: "#9d3909",
    lang: "ru",
    icons: [
      {
        src: "/icon.svg",
        sizes: "any",
        type: "image/svg+xml",
      },
    ],
  };
}
