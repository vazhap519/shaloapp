import { SITE_URL } from "@/lib/env";
import type { SiteSettings } from "@/types/api";

export function buildTravelAgencySchema(
  settings: SiteSettings
): Record<string, unknown> {
  const { contacts, messengers, hero } = settings;

  const sameAs = [messengers.whatsapp_url, messengers.telegram_url].filter(
    (url): url is string => Boolean(url && url.trim() !== "" && url !== "https://t.me/geotours_ge")
  );

  const schema: Record<string, unknown> = {
    "@context": "https://schema.org",
    "@type": "TravelAgency",
    name: settings.site_name,
    url: SITE_URL,
    description:
      settings.seo.default_meta_description ??
      settings.footer_description ??
      "Авторские туры по Грузии на русском языке",
    telephone: contacts.phone,
    email: contacts.email,
    address: {
      "@type": "PostalAddress",
      streetAddress: contacts.address,
      addressLocality: "Тбилиси",
      addressCountry: "GE",
    },
    areaServed: "Georgia",
  };

  if (settings.site_logo) {
    schema.logo = settings.site_logo;
  }

  if (hero.image) {
    schema.image = hero.image;
  }

  if (contacts.working_hours) {
    schema.openingHours = contacts.working_hours;
  }

  if (sameAs.length > 0) {
    schema.sameAs = sameAs;
  }

  return schema;
}
