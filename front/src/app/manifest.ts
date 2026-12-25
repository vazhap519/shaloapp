import type { MetadataRoute } from "next";

import { getSettings } from "@/lib/api";

export const dynamic = "force-dynamic";

export default async function manifest(): Promise<MetadataRoute.Manifest> {
  const { site_name, favicon } = await getSettings();
  return {
    name: `${site_name} — Авторские туры по Грузии`,
    short_name: site_name,
    description:
      "Авторские групповые и индивидуальные туры по Грузии на русском языке: Казбеги, Кахетия, Сванетия, Вардзиа и Тбилиси.",
    start_url: "/",
    display: "standalone",
    background_color: "#f9f9fd",
    theme_color: "#9d3909",
    lang: "ru",
    icons: favicon
      ? [{ src: favicon, type: favicon.endsWith(".webp") ? "image/webp" : "image/png" }]
      : [{ src: "/icon.svg", sizes: "any", type: "image/svg+xml" }],
  };
}
