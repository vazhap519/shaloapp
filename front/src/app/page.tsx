import type { Metadata } from "next";
import Link from "next/link";
import { HomeHeroAndTours } from "@/components/HomeHeroAndTours";
import {
  ArrowRightIcon,
  CheckCircleIcon,
  ClockIcon,
  StarIcon,
} from "@/components/Icons";
import { LeadMagnetForm } from "@/components/LeadMagnetForm";
import { VideoSection } from "@/components/VideoSection";
import {
  getPosts,
  getReviews,
  getSettings,
  getTours,
  getVideos,
} from "@/lib/api";
import { buildTravelAgencySchema } from "@/lib/schema";
import { formatSeoTitle } from "@/lib/seo";

export const revalidate = 60;

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const title =
    settings.seo.default_meta_title ??
    `${settings.site_name} — Авторские туры по Грузии на русском языке`;
  const description =
    settings.seo.default_meta_description ?? settings.hero.subtitle;

  return {
    title: formatSeoTitle(title, settings.site_name),
    description,
    alternates: { canonical: "/" },
    openGraph: {
      title,
      description,
      url: "/",
      type: "website",
      locale: "ru_RU",
      images: settings.hero.image ? [{ url: settings.hero.image }] : undefined,
    },
  };
}

const ADVANTAGE_ACCENTS = [
  { bg: "bg-primary-fixed text-primary", text: "text-primary" },
  { bg: "bg-secondary-container text-secondary", text: "text-secondary" },
  { bg: "bg-tertiary-fixed text-tertiary", text: "text-tertiary" },
  {
    bg: "bg-primary-fixed-dim/40 text-on-primary-fixed-variant",
    text: "text-primary",
  },
];

export default async function HomePage() {
  const [settings, tours, reviews, videos, posts] = await Promise.all([
    getSettings(),
    getTours(),
    getReviews(),
    getVideos(),
    getPosts(),
  ]);

  const advantages = settings.home.advantages;
  const leadMagnet = settings.home.lead_magnet;
  const agencySchema = buildTravelAgencySchema(settings);

  return (
    <div className="flex flex-col w-full">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(agencySchema).replaceAll("<", "\\u003c") }}
      />
      {/* HERO WITH SEARCH BAR + 3-COL TOURS GRID */}
      <HomeHeroAndTours hero={settings.hero} tours={tours} />

      {/* WHY US / ADVANTAGES SECTION (DYNAMIC FROM ADMIN) */}
      {advantages.length > 0 && (
        <section className="w-full bg-surface-container-low py-12 lg:py-16">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="flex flex-col items-center text-center max-w-2xl mx-auto mb-14">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-secondary mb-2">
                Наши стандарты качества
              </span>
              <h2 className="font-display text-3xl sm:text-[40px] font-bold leading-tight tracking-[-0.02em] text-on-surface">
                Почему путешественники выбирают {settings.site_name}
              </h2>
              <p className="text-base text-on-surface-variant mt-3 leading-relaxed">
                Мы создаем впечатления, которые остаются с вами на всю жизнь,
                заботясь о каждой детали поездки.
              </p>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
              {advantages.map((item, idx) => {
                const accent =
                  ADVANTAGE_ACCENTS[idx % ADVANTAGE_ACCENTS.length];
                return (
                  <div
                    key={`${item.title}-${idx}`}
                    className="bg-surface-container-lowest p-7 rounded-2xl shadow-card flex flex-col justify-between hover:shadow-card-hover transition-shadow"
                  >
                    <div>
                      <div
                        className={`w-12 h-12 rounded-2xl ${accent.bg} flex items-center justify-center font-display text-lg font-bold mb-5`}
                      >
                        {String(idx + 1).padStart(2, "0")}
                      </div>
                      <h3 className="font-display text-xl font-semibold text-on-surface mb-3">
                        {item.title}
                      </h3>
                      <p className="text-sm text-on-surface-variant leading-relaxed">
                        {item.description}
                      </p>
                    </div>

                    {item.badge && (
                      <div
                        className={`mt-6 pt-4 flex items-center gap-2 ${accent.text} text-[11px] font-bold uppercase tracking-[0.06em]`}
                      >
                        <CheckCircleIcon className="w-4 h-4 shrink-0" />
                        <span>{item.badge}</span>
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          </div>
        </section>
      )}

      {/* VIDEOS FROM TOURS (DYNAMIC FROM VIDEO RESOURCE) */}
      <VideoSection videos={videos} />

      {/* REVIEWS SECTION (DYNAMIC FROM REVIEW RESOURCE) */}
      {reviews.length > 0 && (
        <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16 lg:py-24">
          <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-12">
            <div>
              <div className="inline-flex items-center gap-2 text-secondary text-[11px] font-bold uppercase tracking-[0.08em] mb-2">
                <span className="w-2.5 h-2.5 rounded-full bg-secondary" />
                <span>Честные впечатления</span>
              </div>
              <h2 className="font-display text-3xl sm:text-[40px] font-bold leading-tight tracking-[-0.02em] text-on-surface">
                Отзывы наших путешественников
              </h2>
              <p className="text-base text-on-surface-variant mt-2 max-w-lg">
                Более 98% туристов рекомендуют наши маршруты своим друзьям и
                возвращаются в Грузию снова.
              </p>
            </div>

            <div className="inline-flex items-center gap-3 px-5 py-3 rounded-2xl bg-surface-container shadow-sm w-fit">
              <div className="flex items-center gap-0.5 text-amber-500">
                {Array.from({ length: 5 }).map((_, i) => (
                  <StarIcon key={i} className="w-4 h-4" />
                ))}
              </div>
              <span className="text-xs font-bold uppercase tracking-[0.05em] text-on-surface">
                4.98 / 5.0 • 500+ отзывов
              </span>
            </div>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {reviews.slice(0, 3).map((review) => (
              <article
                key={review.id}
                className="bg-surface-container-lowest p-7 rounded-2xl shadow-card flex flex-col justify-between gap-6"
              >
                <div className="flex flex-col gap-4">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-0.5 text-amber-500">
                      {Array.from({ length: review.rating }).map((_, i) => (
                        <StarIcon key={i} className="w-4 h-4" />
                      ))}
                    </div>
                    {review.is_verified && (
                      <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-secondary">
                        Проверен
                      </span>
                    )}
                  </div>
                  <p className="text-sm sm:text-base text-on-surface italic leading-relaxed">
                    «{review.text}»
                  </p>
                </div>

                <div className="flex items-center gap-3 pt-2 border-t border-outline-variant/15">
                  <div className="w-12 h-12 rounded-full overflow-hidden bg-surface-container flex items-center justify-center font-display font-bold text-primary text-sm shrink-0">
                    {review.author_avatar ? (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img
                        src={review.author_avatar}
                        alt={review.author_name}
                        loading="lazy"
                        className="w-full h-full object-cover"
                      />
                    ) : (
                      <span>{review.author_name.slice(0, 2).toUpperCase()}</span>
                    )}
                  </div>
                  <div className="flex flex-col">
                    <span className="font-display text-base font-semibold text-on-surface leading-tight">
                      {review.author_name}
                    </span>
                    <span className="text-xs text-on-surface-variant line-clamp-1">
                      {review.tour_title
                        ? `Тур: ${review.tour_title}`
                        : review.author_meta || "Путешественник"}
                    </span>
                  </div>
                </div>
              </article>
            ))}
          </div>
        </section>
      )}

      {/* BLOG PREVIEW SECTION (LATEST ARTICLES) */}
      {posts.length > 0 && (
        <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                Журнал и советы гидов
              </span>
              <h2 className="font-display text-3xl sm:text-[36px] font-bold tracking-[-0.02em] text-on-surface mt-1">
                Блог и путеводители по Грузии
              </h2>
            </div>
            <Link
              href="/blog"
              className="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline shrink-0"
            >
              <span>Все статьи</span>
              <ArrowRightIcon className="w-4 h-4" />
            </Link>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {posts.slice(0, 3).map((post) => (
              <article
                key={post.id}
                className="group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-card hover:shadow-card-hover transition-all duration-300 flex flex-col"
              >
                <Link
                  href={`/blog/${post.slug}`}
                  className="relative h-48 block overflow-hidden bg-surface-container"
                >
                  {post.thumb_image || post.cover_image ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={post.thumb_image || post.cover_image || ""}
                      alt={post.image_alt || post.title}
                      loading="lazy"
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  ) : (
                    <div className="w-full h-full bg-gradient-to-br from-primary/20 via-secondary/20 to-tertiary/20" />
                  )}
                </Link>
                <div className="p-5 flex-1 flex flex-col justify-between gap-3">
                  <div className="flex flex-col gap-2">
                    <span className="inline-flex items-center gap-1.5 text-xs text-on-surface-variant font-medium">
                      <ClockIcon className="w-3.5 h-3.5 text-primary" />
                      <span>{post.reading_time_minutes} мин чтения</span>
                    </span>
                    <Link href={`/blog/${post.slug}`}>
                      <h3 className="font-display text-lg font-bold text-on-surface group-hover:text-primary transition-colors leading-snug line-clamp-2">
                        {post.title}
                      </h3>
                    </Link>
                    <p className="text-sm text-on-surface-variant leading-relaxed line-clamp-2">
                      {post.excerpt}
                    </p>
                  </div>
                  <Link
                    href={`/blog/${post.slug}`}
                    className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-primary hover:underline w-fit"
                  >
                    <span>Читать</span>
                    <ArrowRightIcon className="w-3.5 h-3.5" />
                  </Link>
                </div>
              </article>
            ))}
          </div>
        </section>
      )}

      {/* LEAD MAGNET SECTION (DYNAMIC FROM ADMIN) */}
      <section id="request" className="scroll-mt-24 w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 mb-8">
        <div className="relative rounded-3xl overflow-hidden bg-[#2D5A43] text-surface p-7 sm:p-12 lg:p-16 shadow-card-hover">
          <div className="absolute -right-20 -bottom-20 w-96 h-96 rounded-full bg-secondary-fixed/10 blur-3xl pointer-events-none" />
          <div className="absolute -left-20 -top-20 w-96 h-96 rounded-full bg-primary/20 blur-3xl pointer-events-none" />

          <div className="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div className="lg:col-span-7 flex flex-col gap-4">
              {leadMagnet.badge && (
                <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/15 backdrop-blur-sm w-fit text-[11px] font-bold uppercase tracking-[0.06em] text-secondary-fixed">
                  <span className="w-2 h-2 rounded-full bg-secondary-fixed animate-pulse" />
                  <span>{leadMagnet.badge}</span>
                </div>
              )}
              <h2 className="font-display text-3xl sm:text-[40px] font-bold tracking-[-0.02em] text-surface leading-tight">
                {leadMagnet.title || "Не знаете, какой маршрут выбрать?"}
              </h2>
              {leadMagnet.subtitle && (
                <p className="text-base text-surface-container-low max-w-xl leading-relaxed">
                  {leadMagnet.subtitle}
                </p>
              )}
              {leadMagnet.bullets.length > 0 && (
                <div className="flex flex-wrap items-center gap-5 pt-2 text-xs font-semibold text-surface/90">
                  {leadMagnet.bullets.map((bullet) => (
                    <span key={bullet} className="flex items-center gap-1.5">
                      <CheckCircleIcon className="w-4 h-4 text-secondary-fixed" />
                      {bullet}
                    </span>
                  ))}
                </div>
              )}
            </div>

            <div className="lg:col-span-5 bg-surface-container-lowest text-on-surface p-6 sm:p-8 rounded-2xl shadow-lg">
              <LeadMagnetForm />
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
