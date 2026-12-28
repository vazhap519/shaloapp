import { formatPrice, priceUnit } from "@/lib/price";
import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { BookingForm } from "@/components/BookingForm";
import { FaqAccordion } from "@/components/FaqAccordion";
import {
  CheckCircleIcon,
  ClockIcon,
  MapPinIcon,
  ShieldCheckIcon,
  StarIcon,
  UsersIcon,
  XCircleIcon,
} from "@/components/Icons";
import { ItineraryAccordion } from "@/components/ItineraryAccordion";
import { ShareTourButton, TourShareBar } from "@/components/ShareTourButton";
import { TourCard } from "@/components/TourCard";
import { TourGallery } from "@/components/TourGallery";
import { VideoSection } from "@/components/VideoSection";
import { getEmbedVideoUrl } from "@/lib/video";
import { TourVideoPlayer } from "@/components/TourVideoPlayer";
import { Favorite, RememberTour } from "@/components/TourLibrary";
import {
  getVideos,
  getFaqs,
  getReviews,
  getSettings,
  getTourBySlug,
  getTours,
} from "@/lib/api";
import { SITE_URL } from "@/lib/env";
import { formatSeoTitle } from "@/lib/seo";

export const revalidate = 60;

interface TourPageProps {
  params: Promise<{ slug: string }>;
}

export async function generateStaticParams(): Promise<Array<{ slug: string }>> {
  const tours = await getTours();
  return tours.map((tour) => ({ slug: tour.slug }));
}

function parseRobotsDirective(robotsValue: string): {
  index: boolean;
  follow: boolean;
} {
  const normalized = robotsValue.toLowerCase();
  return {
    index: !normalized.includes("noindex"),
    follow: !normalized.includes("nofollow"),
  };
}

export async function generateMetadata({
  params,
}: TourPageProps): Promise<Metadata> {
  const { slug } = await params;
  const [tour, settings] = await Promise.all([
    getTourBySlug(slug),
    getSettings(),
  ]);

  if (!tour) {
    return {
      title: "Тур не найден",
      description: "Запрашиваемый тур не найден или временно недоступен.",
      robots: { index: false, follow: false },
    };
  }

  const title = tour.meta_title || tour.title;
  const description = tour.meta_description || tour.short_description;
  const ogTitle = tour.og_title || title;
  const ogDescription = tour.og_description || [tour.duration_days, (tour.vehicle_options?.length ? "от " : "") + formatPrice(tour.price) + " " + tour.currency + " " + priceUnit(tour.price_type), description].join(" · ");
  const canonical = tour.canonical_url || `/tours/${tour.slug}`;
  const cover = tour.main_image || tour.gallery.find(Boolean);
  const ogImages = cover
    ? [
        {
          url: cover,
          alt: tour.image_alt || tour.title,
        },
      ]
    : undefined;

  return {
    title: formatSeoTitle(title, settings.site_name),
    description,
    keywords: tour.seo_keywords.length > 0 ? tour.seo_keywords : undefined,
    robots: parseRobotsDirective(tour.robots || "index, follow"),
    alternates: { canonical },
    openGraph: {
      title: ogTitle,
      description: ogDescription,
      url: `/tours/${tour.slug}`,
      type: "article",
      locale: "ru_RU",
      images: ogImages,
    },
    twitter: {
      card: "summary_large_image",
      title: ogTitle,
      description: ogDescription,
      images: cover ? [cover] : undefined,
    },
  };
}

function currencyToIsoCode(currency: string): string {
  const normalized = currency.trim().toUpperCase();
  if (normalized === "$" || normalized === "USD") return "USD";
  if (normalized === "€" || normalized === "EUR") return "EUR";
  if (normalized === "₾" || normalized === "GEL") return "GEL";
  return "GEL";
}

export default async function TourDetailPage({ params }: TourPageProps) {
  const { slug } = await params;
  const [tour, settings, allTours] = await Promise.all([
    getTourBySlug(slug),
    getSettings(),
    getTours(),
  ]);

  if (!tour) {
    notFound();
  }

  const [tourFaqs, tourReviews, videos] = await Promise.all([
    getFaqs({ page: "tours", tourId: tour.id }),
    getReviews(tour.id),
    getVideos(tour.id),
  ]);

  const primaryVideo = tour.video_file_url || getEmbedVideoUrl(tour.video_url) || tour.video_url;
  const relatedVideos = videos.filter((video) => {
    const source = video.video_file_url || getEmbedVideoUrl(video.video_url) || video.video_url;
    return video.tour_id === tour.id && source && source !== primaryVideo;
  });

  const relevance = (item: (typeof allTours)[number]) =>
    (tour.region && item.region === tour.region ? 4 : 0) +
    (tour.category && item.category === tour.category ? 2 : 0) +
    Number(tour.day_count ? item.day_count === tour.day_count : item.duration_days === tour.duration_days);
  const relatedTours = allTours
    .filter((candidate) => candidate.slug !== tour.slug && candidate.id !== tour.id)
    .sort((a,b) => relevance(b) - relevance(a))
    .slice(0, 3);

  const unitPrice = formatPrice(tour.price);
  const tourCanonicalUrl =
    tour.canonical_url || `${SITE_URL}/tours/${tour.slug}`;
  const isoCurrency = currencyToIsoCode(tour.currency);
  const allImages = Array.from(
    new Set(
      [tour.main_image, ...tour.gallery].filter((img): img is string =>
        Boolean(img),
      ),
    ),
  );
  const keyStops = (tour.route_summary ?? "")
    .split("•")
    .map((part) => part.trim())
    .filter((part) => part.length > 0);

  // Multi-Entity Schema.org @graph (TouristTrip + Product/AggregateRating + BreadcrumbList + FAQPage)
  const schemaGraph: Array<Record<string, unknown>> = [
    {
      "@type": "TouristTrip",
      "@id": `${tourCanonicalUrl}#trip`,
      name: tour.title,
      description: tour.short_description,
      url: tourCanonicalUrl,
      inLanguage: "ru",
      image: allImages,
      touristType: [
        "Индивидуальные путешественники",
        "Семейный туризм",
        "Мини-группы",
      ],
      ...(tour.region
        ? {
            areaServed: {
              "@type": "Place",
              name: `${tour.region}, Грузия`,
            },
          }
        : {}),
      provider: {
        "@type": "TravelAgency",
        name: `${settings.site_name} ${settings.site_tagline}`,
        url: SITE_URL,
        telephone: settings.contacts.phone,
        email: settings.contacts.email,
        address: {
          "@type": "PostalAddress",
          streetAddress: settings.contacts.address,
          addressCountry: "GE",
        },
      },
      itinerary: {
        "@type": "ItemList",
        numberOfItems: tour.itinerary.length,
        itemListElement: tour.itinerary.map((step, index) => ({
          "@type": "ListItem",
          position: index + 1,
          name: `${step.day_number}: ${step.title}`,
          description: step.description,
        })),
      },
      offers: {
        "@type": "Offer",
        price: String(tour.price),
        name: "Стоимость " + priceUnit(tour.price_type),
        priceCurrency: isoCurrency,
        url: tourCanonicalUrl,
      },
    },
    {
      "@type": "Product",
      "@id": `${tourCanonicalUrl}#product`,
      name: tour.title,
      description: tour.short_description,
      image: allImages,
      brand: {
        "@type": "Brand",
        name: settings.site_name,
      },
      offers: {
        "@type": "Offer",
        price: String(tour.price),
        name: "Стоимость " + priceUnit(tour.price_type),
        priceCurrency: isoCurrency,
        url: tourCanonicalUrl,
      },
      ...(tour.reviews_count > 0
        ? {
            aggregateRating: {
              "@type": "AggregateRating",
              ratingValue: tour.rating.toFixed(2),
              bestRating: "5",
              worstRating: "1",
              reviewCount: String(tour.reviews_count),
            },
          }
        : {}),
      ...(tourReviews.length > 0
        ? {
            review: tourReviews.slice(0, 3).map((rev) => ({
              "@type": "Review",
              author: {
                "@type": "Person",
                name: rev.author_name,
              },
              reviewRating: {
                "@type": "Rating",
                ratingValue: String(rev.rating),
                bestRating: "5",
              },
              reviewBody: rev.text,
            })),
          }
        : {}),
    },
    {
      "@type": "BreadcrumbList",
      itemListElement: [
        {
          "@type": "ListItem",
          position: 1,
          name: "Главная",
          item: SITE_URL,
        },
        {
          "@type": "ListItem",
          position: 2,
          name: "Все туры",
          item: `${SITE_URL}/#tours`,
        },
        {
          "@type": "ListItem",
          position: 3,
          name: tour.title,
          item: tourCanonicalUrl,
        },
      ],
    },
  ];

  if (tourFaqs.length > 0) {
    schemaGraph.push({
      "@type": "FAQPage",
      mainEntity: tourFaqs.map((faq) => ({
        "@type": "Question",
        name: faq.question,
        acceptedAnswer: {
          "@type": "Answer",
          text: faq.answer,
        },
      })),
    });
  }

  const jsonLd = {
    "@context": "https://schema.org",
    "@graph": schemaGraph,
  };

  return (
    <article className="flex flex-col w-full bg-surface">
      <RememberTour id={tour.id} />

      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replaceAll("<", "\\u003c") }}
      />

      {/* Breadcrumbs */}
      <div className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pt-8 pb-4">
        <nav
          aria-label="Хлебные крошки"
          className="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-on-surface-variant"
        >
          <Link href="/" className="hover:text-primary transition-colors">
            Главная
          </Link>
          <span className="text-outline-variant">/</span>
          <Link href="/#tours" className="hover:text-primary transition-colors">
            Все туры
          </Link>
          <span className="text-outline-variant">/</span>
          <span className="text-on-surface font-semibold line-clamp-1">
            {tour.title}
          </span>
        </nav>
      </div>

      {/* Title & Key Attributes Header */}
      <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pb-8">
        <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
          <div className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center gap-2">
              {tour.badge && (
                <span className="px-3 py-1 rounded-full bg-primary/10 text-primary text-[11px] font-bold uppercase tracking-[0.06em]">
                  {tour.badge}
                </span>
              )}
              {tour.secondary_badge && (
                <span className="px-3 py-1 rounded-full bg-surface-container-lowest text-secondary text-[11px] font-bold uppercase tracking-[0.06em] shadow-sm">
                  {tour.secondary_badge}
                </span>
              )}
              {tour.region && (
                <span className="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold uppercase tracking-[0.06em]">
                  {tour.region}
                </span>
              )}
              {tour.reviews_count > 0 && (
                <div className="flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-on-surface text-xs font-semibold">
                  <StarIcon className="w-3.5 h-3.5 text-amber-500" />
                  <span>{tour.rating.toFixed(2)}</span>
                  <span className="text-on-surface-variant font-normal">
                    ({tour.reviews_count} отзывов)
                  </span>
                </div>
              )}
            </div>

            <h1 className="font-display text-3xl sm:text-4xl lg:text-[42px] font-bold text-on-surface tracking-[-0.02em] leading-tight max-w-4xl">
              {tour.title}
            </h1>

            {tour.route_summary && (
              <p className="text-sm sm:text-base text-on-surface-variant flex items-start gap-2">
                <MapPinIcon className="w-5 h-5 text-primary shrink-0 mt-0.5" />
                <span>Маршрут: {tour.route_summary}</span>
              </p>
            )}
          </div>

          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 bg-surface-container-lowest p-4 rounded-2xl shadow-card w-full lg:w-auto lg:shrink-0">
            <div className="flex flex-col">
              <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                Стоимость {priceUnit(tour.price_type)}
              </span>
              <div className="flex items-baseline gap-1.5">
                <span className="font-display text-2xl sm:text-3xl font-bold text-primary">
                  {tour.vehicle_options?.length ? 'от ' : ''}{tour.currency}
                  {unitPrice}
                </span>
              </div>
            </div>
            <div className="flex flex-wrap items-center gap-2.5">
              <Favorite id={tour.id} title={tour.title} />
              <ShareTourButton title={tour.title} slug={tour.slug} />
              <a
                href="#booking-card"
                className="flex-1 sm:flex-none text-center whitespace-nowrap px-5 py-3 rounded-full bg-primary hover:bg-primary-container text-on-primary text-sm font-semibold transition-colors shadow-sm"
              >
                Забронировать
              </a>
            </div>
          </div>
        </div>

        {/* 4-Attribute Strip */}
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-8 bg-surface-container-low p-4 rounded-2xl">
          <div className="flex items-center gap-3 p-2">
            <div className="w-10 h-10 rounded-full bg-surface-container-lowest flex items-center justify-center text-primary shadow-sm shrink-0">
              <ClockIcon className="w-5 h-5" />
            </div>
            <div className="flex flex-col">
              <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                Длительность
              </span>
              <span className="text-sm font-semibold text-on-surface">
                {tour.duration_days}
              </span>
            </div>
          </div>

          <div className="flex items-center gap-3 p-2">
            <div className="w-10 h-10 rounded-full bg-surface-container-lowest flex items-center justify-center text-secondary shadow-sm shrink-0">
              <UsersIcon className="w-5 h-5" />
            </div>
            <div className="flex flex-col">
              <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                Формат группы
              </span>
              <span className="text-sm font-semibold text-on-surface">
                {tour.group_size || "Уточните у гида"}
              </span>
            </div>
          </div>

          <div className="flex items-center gap-3 p-2">
            <div className="w-10 h-10 rounded-full bg-surface-container-lowest flex items-center justify-center text-tertiary shadow-sm shrink-0">
              <ShieldCheckIcon className="w-5 h-5" />
            </div>
            <div className="flex flex-col">
              <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                Сложность
              </span>
              <span className="text-sm font-semibold text-on-surface">
                {tour.difficulty_level || "Комфортный маршрут"}
              </span>
            </div>
          </div>

          <div className="flex items-center gap-3 p-2">
            <div className="w-10 h-10 rounded-full bg-surface-container-lowest flex items-center justify-center text-primary-container shadow-sm shrink-0">
              <MapPinIcon className="w-5 h-5" />
            </div>
            <div className="flex flex-col">
              <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                Старт тура
              </span>
              <span className="text-sm font-semibold text-on-surface">
                {tour.start_location || "Центр Тбилиси / Отель"}
              </span>
            </div>
          </div>
        </div>
      </section>

      {/* Photo Gallery Mosaic (WebP + SEO alt) */}
      <TourGallery
        title={tour.title}
        imageAlt={tour.image_alt}
        mainImage={tour.main_image}
        gallery={tour.gallery}
      />

      <TourShareBar title={tour.title} slug={tour.slug} />

      {/* Split 2-Column Content */}
      <div className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pb-20">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
          {/* LEFT COLUMN (8 COLS) */}
          <div className="lg:col-span-8 flex flex-col gap-12">
            {(tour.route_map_image ||
              tour.map_embed_url?.startsWith("https://")) && (
              <section className="grid gap-3">
                <h2 className="text-xl font-bold">Карта маршрута</h2>
                {tour.map_embed_url && /^https:\/\/www\.google\.com\/maps\/embed(?:\/v1\/[a-z]+)?\?/.test(tour.map_embed_url) && (
                  <iframe
                    src={tour.map_embed_url}
                    title={`Карта маршрута — ${tour.title}`}
                    loading="lazy"
                    referrerPolicy="strict-origin-when-cross-origin"
                    allowFullScreen
                    className="w-full h-[300px] sm:h-[400px] rounded-xl border-0"
                  />
                )}
                {tour.route_map_image && (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img
                    src={tour.route_map_image}
                    alt={`Маршрут — ${tour.title}`}
                    loading="lazy"
                    className="w-full rounded-xl"
                  />
                )}
                {tour.map_embed_url?.startsWith("https://") && (
                  <a
                    className="underline"
                    href={tour.map_embed_url}
                    rel="noopener noreferrer"
                    target="_blank"
                  >
                    Открыть маршрут в Google Maps
                  </a>
                )}
              </section>
            )}
            {/* SEO Highlights Box */}
            {tour.highlights.length > 0 && (
              <section className="bg-surface-container-lowest p-6 sm:p-7 rounded-2xl shadow-card flex flex-col gap-4">
                <div className="flex flex-col gap-1">
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-secondary">
                    Главные впечатления
                  </span>
                  <h2 className="font-display text-xl sm:text-2xl font-bold text-on-surface">
                    Почему стоит выбрать этот маршрут
                  </h2>
                </div>
                <ul className="grid grid-cols-1 gap-3 text-sm sm:text-base text-on-surface">
                  {tour.highlights.map((highlight) => (
                    <li key={highlight} className="flex items-start gap-2.5">
                      <CheckCircleIcon className="w-5 h-5 text-primary shrink-0 mt-0.5" />
                      <span>{highlight}</span>
                    </li>
                  ))}
                </ul>
              </section>
            )}

            {/* Full SEO Description + Key Stops Tag Mosaic */}
            <section className="flex flex-col gap-5">
              <div className="flex flex-col gap-1">
                <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                  О путешествии
                </span>
                <h2 className="font-display text-2xl sm:text-[28px] font-bold text-on-surface">
                  Подробное описание тура
                </h2>
              </div>

              <div
                className="prose-tour text-base sm:text-[17px]"
                dangerouslySetInnerHTML={{ __html: tour.full_description }}
              />

              {keyStops.length > 0 && (
                <div className="flex flex-col gap-3 pt-2">
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-on-surface-variant">
                    Ключевые локации на маршруте
                  </span>
                  <div className="flex flex-wrap gap-2">
                    {keyStops.map((stop) => (
                      <span
                        key={stop}
                        className="px-4 py-2 rounded-xl bg-surface-container text-on-surface text-xs font-semibold flex items-center gap-1.5"
                      >
                        <MapPinIcon className="w-3.5 h-3.5 text-primary" />
                        <span>{stop}</span>
                      </span>
                    ))}
                  </div>
                </div>
              )}
            </section>

            {/* Detailed Day-by-Day Itinerary */}
            {tour.itinerary.length > 0 && (
              <section className="flex flex-col gap-5">
                <div className="flex flex-col gap-1">
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                    Программа тура
                  </span>
                  <h2 className="font-display text-2xl sm:text-[28px] font-bold text-on-surface">
                    Расписание маршрута
                  </h2>
                </div>
                <ItineraryAccordion items={tour.itinerary} />
              </section>
            )}

            {/* Tour Video Player (YouTube/Vimeo or Uploaded MP4/WebM) */}
            <TourVideoPlayer
              title={tour.title}
              videoUrl={tour.video_url}
              videoFileUrl={tour.video_file_url}
              poster={tour.main_image}
            />

            <VideoSection videos={relatedVideos} mode="tour" />

            {/* Included / Excluded */}
            {(tour.included.length > 0 || tour.excluded.length > 0) && (
              <section className="flex flex-col gap-5">
                <div className="flex flex-col gap-1">
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                    Прозрачные условия
                  </span>
                  <h2 className="font-display text-2xl sm:text-[28px] font-bold text-on-surface">
                    Что входит и не входит в стоимость
                  </h2>
                </div>

                <div
                  className={
                    tour.included.length && tour.excluded.length
                      ? "grid md:grid-cols-2 gap-6"
                      : "grid gap-6"
                  }
                >
                  {tour.included.length > 0 && (
                    <div className="bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col gap-4">
                      <div className="flex items-center gap-2.5 text-secondary font-display text-lg font-semibold">
                        <CheckCircleIcon className="w-6 h-6 shrink-0" />
                        <span>В стоимость включено:</span>
                      </div>
                      <ul className="flex flex-col gap-3 text-sm sm:text-base text-on-surface">
                        {tour.included.map((item) => (
                          <li key={item} className="flex items-start gap-2.5">
                            <CheckCircleIcon className="w-5 h-5 text-secondary shrink-0 mt-0.5" />
                            <span>{item}</span>
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}

                  {tour.excluded.length > 0 && (
                    <div className="bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col gap-4">
                      <div className="flex items-center gap-2.5 text-error font-display text-lg font-semibold">
                        <XCircleIcon className="w-6 h-6 shrink-0" />
                        <span>Оплачивается отдельно:</span>
                      </div>
                      <ul className="flex flex-col gap-3 text-sm sm:text-base text-on-surface">
                        {tour.excluded.map((item) => (
                          <li key={item} className="flex items-start gap-2.5">
                            <XCircleIcon className="w-5 h-5 text-error shrink-0 mt-0.5" />
                            <span>{item}</span>
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}
                </div>
              </section>
            )}

            {/* Dynamic Tour FAQ (also powers FAQPage JSON-LD) */}
            {tourFaqs.length > 0 && (
              <section className="flex flex-col gap-5">
                <div className="flex flex-col gap-1">
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                    Частые вопросы
                  </span>
                  <h2 className="font-display text-2xl sm:text-[28px] font-bold text-on-surface">
                    Важные детали перед поездкой
                  </h2>
                </div>
                <FaqAccordion
                  items={tourFaqs.map((faq) => ({
                    question: faq.question,
                    answer: faq.answer,
                  }))}
                />
              </section>
            )}
          </div>

          {/* RIGHT COLUMN: STICKY BOOKING FORM (4 COLS) */}
          <aside className="lg:col-span-4 lg:sticky lg:top-28 flex flex-col gap-6">
            <BookingForm
              tour={tour}
              messengers={settings.messengers}
              fallbackGuide={settings.about.team[0]}
            />

            <div className="bg-surface-container-low p-6 rounded-2xl flex flex-col gap-4">
              <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                Стандарты {settings.site_name}
              </span>
              <div className="flex items-start gap-3">
                <ShieldCheckIcon className="w-5 h-5 text-secondary shrink-0 mt-0.5" />
                <div className="flex flex-col">
                  <span className="text-sm font-bold text-on-surface">
                    Безопасность на перевалах
                  </span>
                  <span className="text-xs text-on-surface-variant leading-relaxed">
                    Опытные горные водители и обязательный техосмотр транспорта
                    перед каждым выездом
                  </span>
                </div>
              </div>
              <div className="flex items-start gap-3">
                <UsersIcon className="w-5 h-5 text-primary shrink-0 mt-0.5" />
                <div className="flex flex-col">
                  <span className="text-sm font-bold text-on-surface">
                    Камерные мини-группы
                  </span>
                  <span className="text-xs text-on-surface-variant leading-relaxed">
                    Никаких больших автобусов — теплая атмосфера друзей и
                    внимание к каждому гостю
                  </span>
                </div>
              </div>
            </div>
          </aside>
        </div>
      </div>

      {/* TOUR REVIEWS SPOTLIGHT STRIP */}
      {tourReviews.length > 0 && (
        <section className="w-full bg-surface-container-low py-16">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 flex flex-col gap-8">
            <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
              <div className="flex flex-col gap-1">
                <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                  Впечатления гостей
                </span>
                <h2 className="font-display text-2xl sm:text-3xl font-bold text-on-surface">
                  Отзывы путешественников
                </h2>
              </div>
              <div className="flex items-center gap-2">
                <div className="flex text-amber-500">
                  {Array.from({ length: 5 }).map((_, i) => (
                    <StarIcon key={i} className="w-4 h-4" />
                  ))}
                </div>
                <span className="text-sm font-bold text-on-surface">
                  {tour.rating.toFixed(2)} из 5.0
                </span>
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              {tourReviews.slice(0, 3).map((review) => (
                <div
                  key={review.id}
                  className="bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col justify-between gap-4"
                >
                  <div className="flex flex-col gap-3">
                    <div className="flex text-amber-500">
                      {Array.from({ length: review.rating }).map((_, i) => (
                        <StarIcon key={i} className="w-4 h-4" />
                      ))}
                    </div>
                    <p className="text-sm sm:text-base text-on-surface leading-relaxed italic">
                      «{review.text}»
                    </p>
                  </div>
                  <div className="flex items-center gap-3 pt-2">
                    <div className="w-10 h-10 rounded-full overflow-hidden bg-surface-container flex items-center justify-center font-display font-bold text-primary text-xs shrink-0">
                      {review.author_avatar ? (
                        // eslint-disable-next-line @next/next/no-img-element
                        <img
                          src={review.author_avatar}
                          alt={review.author_name}
                          loading="lazy"
                          className="w-full h-full object-cover"
                        />
                      ) : (
                        <span>
                          {review.author_name.slice(0, 2).toUpperCase()}
                        </span>
                      )}
                    </div>
                    <div className="flex flex-col">
                      <span className="text-sm font-bold text-on-surface">
                        {review.author_name}
                      </span>
                      {review.author_meta && (
                        <span className="text-xs text-on-surface-variant">
                          {review.author_meta}
                        </span>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* RELATED TOURS (SEO INTERNAL LINKING) */}
      {relatedTours.length > 0 && (
        <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div className="flex flex-col gap-1">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-secondary">
                Смотрите также
              </span>
              <h2 className="font-display text-2xl sm:text-3xl font-bold text-on-surface">
                Похожие туры
              </h2>
            </div>
            <Link
              href="/#tours"
              className="text-sm font-semibold text-primary hover:underline"
            >
              Все туры →
            </Link>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {relatedTours.map((related) => (
              <TourCard key={related.id} tour={related} />
            ))}
          </div>
        </section>
      )}
    </article>
  );
}
