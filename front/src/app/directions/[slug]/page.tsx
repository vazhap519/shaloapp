import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { CheckCircleIcon, MapPinIcon } from "@/components/Icons";
import { LeadMagnetForm } from "@/components/LeadMagnetForm";
import { TourCard } from "@/components/TourCard";
import { getSettings, getTours } from "@/lib/api";
import { DIRECTIONS, getDirectionBySlug } from "@/lib/directions";
import { SITE_URL } from "@/lib/env";
import { formatSeoTitle } from "@/lib/seo";

export const revalidate = 60;

interface DirectionPageProps {
  params: Promise<{ slug: string }>;
}

export async function generateStaticParams(): Promise<Array<{ slug: string }>> {
  return DIRECTIONS.map((direction) => ({ slug: direction.slug }));
}

export async function generateMetadata({
  params,
}: DirectionPageProps): Promise<Metadata> {
  const { slug } = await params;
  const direction = getDirectionBySlug(slug);

  if (!direction) {
    return {
      title: "Направление не найдено",
      robots: { index: false, follow: false },
    };
  }

  const settings = await getSettings();

  return {
    title: formatSeoTitle(direction.metaTitle, settings.site_name),
    description: direction.metaDescription,
    keywords: direction.keywords,
    alternates: { canonical: `/directions/${direction.slug}` },
    openGraph: {
      title: direction.metaTitle,
      description: direction.metaDescription,
      url: `/directions/${direction.slug}`,
      type: "website",
      locale: "ru_RU",
    },
  };
}

export default async function DirectionPage({ params }: DirectionPageProps) {
  const { slug } = await params;
  const direction = getDirectionBySlug(slug);

  if (!direction) {
    notFound();
  }

  const [allTours, settings] = await Promise.all([getTours(), getSettings()]);
  const matched = allTours.filter(direction.matchesTour);
  const toursToShow = matched.length > 0 ? matched : allTours.slice(0, 3);
  const siblingDirections = DIRECTIONS.filter((d) => d.slug !== direction.slug);
  const canonicalUrl = `${SITE_URL}/directions/${direction.slug}`;

  const jsonLd = {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "CollectionPage",
        name: direction.title,
        description: direction.metaDescription,
        url: canonicalUrl,
        inLanguage: "ru",
        isPartOf: {
          "@type": "WebSite",
          name: settings.site_name,
          url: SITE_URL,
        },
      },
      {
        "@type": "BreadcrumbList",
        itemListElement: [
          { "@type": "ListItem", position: 1, name: "Главная", item: SITE_URL },
          {
            "@type": "ListItem",
            position: 2,
            name: direction.name,
            item: canonicalUrl,
          },
        ],
      },
    ],
  };

  return (
    <div className="flex flex-col w-full bg-surface">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replaceAll("<", "\\u003c") }}
      />

      <section className="relative w-full overflow-hidden">
        <div className="absolute -top-32 left-1/2 -translate-x-1/2 w-[900px] h-[340px] bg-gradient-to-b from-primary-fixed/40 via-secondary-fixed/20 to-transparent blur-3xl pointer-events-none" />

        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pt-8 pb-10 relative z-10">
          <nav
            aria-label="Хлебные крошки"
            className="flex items-center gap-2 text-xs font-semibold text-on-surface-variant mb-6"
          >
            <Link href="/" className="hover:text-primary transition-colors">
              Главная
            </Link>
            <span className="text-outline-variant">/</span>
            <span className="text-primary">{direction.name}</span>
          </nav>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div className="lg:col-span-8">
              <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-[11px] font-bold uppercase tracking-[0.06em] mb-3">
                <MapPinIcon className="w-3.5 h-3.5" />
                <span>{direction.badge}</span>
              </div>
              <h1 className="font-display text-3xl sm:text-4xl lg:text-[44px] font-bold text-on-surface tracking-[-0.02em] leading-tight">
                {direction.title}
              </h1>
              <p className="text-base sm:text-lg text-on-surface-variant mt-4 leading-relaxed">
                {direction.subtitle}
              </p>
              <p className="text-sm sm:text-base text-on-surface-variant mt-3 leading-relaxed">
                {direction.description}
              </p>
            </div>

            <div className="lg:col-span-4 bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col gap-4">
              <div>
                <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-secondary">
                  Лучший сезон
                </span>
                <p className="font-display text-base font-semibold text-on-surface mt-1">
                  {direction.bestSeason}
                </p>
              </div>
              <div className="h-px bg-outline-variant/20" />
              <div className="flex flex-col gap-2">
                <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                  Главные точки маршрута
                </span>
                {direction.highlights.map((item) => (
                  <div
                    key={item}
                    className="flex items-center gap-2 text-sm text-on-surface font-medium"
                  >
                    <CheckCircleIcon className="w-4 h-4 text-primary shrink-0" />
                    <span>{item}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="w-full pb-16">
        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
          <h2 className="font-display text-2xl sm:text-3xl font-bold text-on-surface mb-8">
            Подходящие туры по направлению
          </h2>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
            {toursToShow.map((tour) => (
              <TourCard key={tour.id} tour={tour} />
            ))}
          </div>
        </div>
      </section>

      <section className="w-full py-12 bg-surface-container-low/60">
        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
          <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
            Другие регионы Грузии
          </span>
          <h2 className="font-display text-2xl font-bold text-on-surface mt-1 mb-6">
            Куда еще поехать из Тбилиси
          </h2>
          <div className="flex flex-wrap gap-3">
            {siblingDirections.map((item) => (
              <Link
                key={item.slug}
                href={`/directions/${item.slug}`}
                className="px-4 py-2.5 rounded-full bg-surface-container-lowest shadow-sm hover:shadow-card text-sm font-semibold text-on-surface hover:text-primary transition-all"
              >
                {item.name}
              </Link>
            ))}
          </div>
        </div>
      </section>

      <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16">
        <div className="relative overflow-hidden rounded-[24px] bg-secondary text-surface p-8 sm:p-12 shadow-card-hover">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div className="lg:col-span-7 flex flex-col gap-3">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-secondary-fixed">
                Индивидуальный расчет за 15 минут
              </span>
              <h2 className="font-display text-2xl sm:text-3xl font-bold text-surface">
                Нужен персональный маршрут по направлению «{direction.name}»?
              </h2>
              <p className="text-sm sm:text-base text-surface-container-low">
                Оставьте контакты — составим программу под ваши даты, темп и бюджет без предоплаты.
              </p>
            </div>
            <div className="lg:col-span-5 bg-surface-container-lowest text-on-surface p-6 rounded-2xl shadow-lg">
              <LeadMagnetForm />
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
