import type { Metadata } from "next";
import Link from "next/link";
import { FaqAccordion } from "@/components/FaqAccordion";
import {
  CheckCircleIcon,
  ShieldCheckIcon,
  StarIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { getFaqs, getSettings } from "@/lib/api";
import { buildWhatsAppUrl } from "@/lib/messengers";
import { formatSeoTitle } from "@/lib/seo";

export const revalidate = 60;

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const title = `О нас — команда и гиды ${settings.site_name}`;
  const description =
    settings.about.subtitle ??
    `Узнайте больше о команде локальных гидов ${settings.site_name}, нашей философии и авторских турах по Грузии.`;

  return {
    title: formatSeoTitle(title, settings.site_name),
    description,
    alternates: { canonical: "/about" },
    openGraph: {
      title,
      description,
      url: "/about",
      type: "website",
      locale: "ru_RU",
      images: settings.about.images[0]
        ? [{ url: settings.about.images[0] }]
        : undefined,
    },
  };
}

const VALUE_ACCENTS = [
  "bg-primary/10 text-primary",
  "bg-secondary/10 text-secondary",
  "bg-tertiary/10 text-tertiary",
  "bg-primary/10 text-primary",
];

export default async function AboutPage() {
  const [settings, aboutFaqs] = await Promise.all([
    getSettings(),
    getFaqs({ page: "about" }),
  ]);
  const { about } = settings;
  const whatsappHref = buildWhatsAppUrl(settings.messengers);

  return (
    <div className="flex flex-col w-full bg-surface">
      {/* Ambient Glow & Intro */}
      <section className="relative w-full overflow-hidden pb-12 pt-8">
        <div className="absolute -top-32 left-1/2 -translate-x-1/2 w-[900px] h-[340px] bg-gradient-to-b from-primary/10 via-tertiary-fixed/30 to-transparent blur-3xl pointer-events-none rounded-full" />

        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 relative z-10">
          <nav
            aria-label="Хлебные крошки"
            className="flex items-center gap-2 mb-8 text-xs font-semibold text-on-surface-variant"
          >
            <Link href="/" className="hover:text-primary transition-colors">
              Главная
            </Link>
            <span className="text-outline-variant">/</span>
            <span className="text-primary">О нас</span>
          </nav>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
            <div className="lg:col-span-8 flex flex-col gap-5">
              {about.badge && (
                <div className="inline-flex items-center gap-2 self-start px-3.5 py-1.5 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold uppercase tracking-[0.06em]">
                  <span className="w-1.5 h-1.5 rounded-full bg-secondary" />
                  <span>{about.badge}</span>
                </div>
              )}

              <h1 className="font-display text-4xl sm:text-5xl lg:text-[54px] font-bold text-on-surface tracking-[-0.02em] leading-[1.08]">
                {about.title}
              </h1>

              {about.subtitle && (
                <p className="text-base sm:text-lg text-on-surface-variant max-w-2xl leading-relaxed">
                  {about.subtitle}
                </p>
              )}
            </div>

            <div className="lg:col-span-4 flex flex-col sm:flex-row lg:flex-col gap-3 justify-end pb-1">
              <div className="p-4 rounded-xl bg-surface-container-low flex items-center gap-4">
                <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary shrink-0">
                  <CheckCircleIcon className="w-6 h-6" />
                </div>
                <div className="flex flex-col">
                  <span className="font-display text-base font-semibold text-on-surface">
                    Официальный туроператор
                  </span>
                  <span className="text-xs text-on-surface-variant">
                    Все гиды сертифицированы
                  </span>
                </div>
              </div>

              <div className="p-4 rounded-xl bg-surface-container-low flex items-center gap-4">
                <div className="w-12 h-12 rounded-full bg-secondary/10 flex items-center justify-center text-secondary shrink-0">
                  <ShieldCheckIcon className="w-6 h-6" />
                </div>
                <div className="flex flex-col">
                  <span className="font-display text-base font-semibold text-on-surface">
                    Безопасность в горах
                  </span>
                  <span className="text-xs text-on-surface-variant">
                    Опытные горные водители 4x4
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Key Metrics Grid (API Data) */}
      {about.stats.length > 0 && (
        <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-6">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {about.stats.map((stat, idx) => (
              <div
                key={`${stat.label}-${idx}`}
                className="p-6 rounded-2xl bg-surface-container-lowest shadow-card flex flex-col justify-between hover:-translate-y-1 transition-all duration-300"
              >
                <div className="flex items-center justify-between mb-4">
                  <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-primary">
                    {stat.label}
                  </span>
                  <StarIcon className="w-4 h-4 text-amber-500" />
                </div>
                <div className="flex flex-col">
                  <span className="font-display text-4xl font-bold text-on-surface leading-tight">
                    {stat.value}
                  </span>
                  <p className="text-sm text-on-surface-variant mt-2 leading-relaxed">
                    {stat.description}
                  </p>
                </div>
              </div>
            ))}
          </div>
        </section>
      )}

      {/* Story & Visual Bento Collage (API Data) */}
      <section className="w-full py-14 lg:py-22">
        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            <div className="lg:col-span-6 flex flex-col gap-6">
              <div className="flex items-center gap-2.5">
                <span className="w-8 h-[2px] bg-primary" />
                <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                  Наша философия
                </span>
              </div>

              <h2 className="font-display text-3xl sm:text-[38px] font-bold text-on-surface leading-snug tracking-[-0.02em]">
                Каждое путешествие — это личная встреча с душой Грузии
              </h2>

              {about.story && (
                <div
                  className="prose-tour text-base"
                  dangerouslySetInnerHTML={{ __html: about.story }}
                />
              )}

              {about.quote && (
                <blockquote className="p-6 rounded-2xl bg-surface-container-low flex flex-col gap-3">
                  <p className="font-display text-lg text-on-surface italic leading-relaxed">
                    «{about.quote}»
                  </p>
                  {about.quote_author && (
                    <cite className="not-italic text-xs font-semibold text-primary">
                      — {about.quote_author}
                    </cite>
                  )}
                </blockquote>
              )}
            </div>

            <div className="lg:col-span-6 flex flex-col gap-5">
              {about.images.length > 0 && (
                <div className="grid grid-cols-2 gap-4">
                  {about.images[0] && (
                    <div className="col-span-2 relative overflow-hidden rounded-2xl shadow-card group h-72 sm:h-80 bg-surface-container">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={about.images[0]}
                        alt="Путешествия с GeoTours в горах Грузии"
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                      />
                      <div className="absolute inset-0 bg-gradient-to-t from-on-surface/75 via-transparent to-transparent" />
                      <div className="absolute bottom-4 left-5 right-5 text-on-primary">
                        <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary-fixed">
                          Казбеги • 2,170 м
                        </span>
                        <p className="font-display text-lg font-semibold mt-0.5">
                          Горная свобода без спешки и суеты
                        </p>
                      </div>
                    </div>
                  )}

                  {about.images[1] && (
                    <div className="relative overflow-hidden rounded-2xl shadow-card group h-48 bg-surface-container">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={about.images[1]}
                        alt="Семейные грузинские застолья и вино квеври"
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                      />
                      <div className="absolute inset-0 bg-gradient-to-t from-on-surface/65 via-transparent to-transparent" />
                      <span className="absolute bottom-3 left-3 text-xs font-semibold text-on-primary">
                        Семейные застолья
                      </span>
                    </div>
                  )}

                  {about.images[2] && (
                    <div className="relative overflow-hidden rounded-2xl shadow-card group h-48 bg-surface-container">
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={about.images[2]}
                        alt="Исторические дворики Старого Тбилиси"
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                      />
                      <div className="absolute inset-0 bg-gradient-to-t from-on-surface/65 via-transparent to-transparent" />
                      <span className="absolute bottom-3 left-3 text-xs font-semibold text-on-primary">
                        Старый Тбилиси
                      </span>
                    </div>
                  )}
                </div>
              )}

              <div className="p-4 rounded-2xl bg-surface-container flex items-center justify-between gap-4 text-on-surface">
                <span className="text-sm font-medium">
                  Бережный эко-туризм и поддержка местных семейных виноделен
                </span>
                <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-secondary shrink-0">
                  100% Eco
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Core Values (DYNAMIC FROM ADMIN) */}
      {about.values.length > 0 && (
        <section className="w-full bg-surface-container-low py-16">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="text-center max-w-2xl mx-auto mb-12">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                Наши принципы
              </span>
              <h2 className="font-display text-3xl sm:text-[38px] font-bold text-on-surface mt-2">
                Ценности, на которых строится каждая поездка
              </h2>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
              {about.values.map((value, idx) => (
                <div
                  key={`${value.title}-${idx}`}
                  className="p-6 rounded-2xl bg-surface-container-lowest shadow-card flex flex-col"
                >
                  <div
                    className={`w-11 h-11 rounded-xl ${
                      VALUE_ACCENTS[idx % VALUE_ACCENTS.length]
                    } flex items-center justify-center font-display font-bold mb-5`}
                  >
                    {String(idx + 1).padStart(2, "0")}
                  </div>
                  <h3 className="font-display text-lg font-bold text-on-surface mb-2">
                    {value.title}
                  </h3>
                  <p className="text-sm text-on-surface-variant leading-relaxed">
                    {value.description}
                  </p>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* Team / Guides Grid (API Data) */}
      {about.team.length > 0 && (
        <section className="w-full py-16 lg:py-24">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-6">
              <div>
                <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                  Лица {settings.site_name}
                </span>
                <h2 className="font-display text-3xl sm:text-[40px] font-bold text-on-surface mt-2">
                  Ваши локальные проводники
                </h2>
              </div>
              <p className="text-base text-on-surface-variant max-w-md">
                Люди, которые родились в этих горах и знают по имени каждого
                винодела в Алазанской долине.
              </p>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
              {about.team.map((member) => (
                <article
                  key={member.name}
                  className="rounded-2xl bg-surface-container-lowest overflow-hidden shadow-card flex flex-col group hover:-translate-y-1.5 transition-all duration-300"
                >
                  <div className="relative overflow-hidden aspect-[4/5] bg-surface-container">
                    {member.photo ? (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img
                        src={member.photo}
                        alt={`${member.name} — ${member.role}`}
                        loading="lazy"
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center text-on-surface-variant font-display text-3xl font-bold">
                        {member.name.slice(0, 1)}
                      </div>
                    )}
                    {member.experience_badge && (
                      <div className="absolute top-3 right-3 bg-on-surface/80 backdrop-blur-md text-on-primary px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-[0.05em]">
                        {member.experience_badge}
                      </div>
                    )}
                  </div>

                  <div className="p-6 flex flex-col flex-1 justify-between gap-4">
                    <div>
                      <h3 className="font-display text-xl font-semibold text-on-surface">
                        {member.name}
                      </h3>
                      <p className="text-sm font-semibold text-primary mt-1">
                        {member.role}
                      </p>
                      <p className="text-sm text-on-surface-variant mt-2 leading-relaxed">
                        {member.bio}
                      </p>
                    </div>

                    <div className="pt-2 flex flex-col gap-2">
                      {member.languages && (
                        <span className="text-xs font-medium text-secondary">
                          {member.languages}
                        </span>
                      )}
                      {member.quote && (
                        <p className="bg-surface-container-low px-3 py-2 rounded-xl text-on-surface-variant text-xs italic leading-relaxed">
                          «{member.quote}»
                        </p>
                      )}
                    </div>
                  </div>
                </article>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* 4-step Process (DYNAMIC FROM ADMIN) */}
      {about.process_steps.length > 0 && (
        <section className="w-full bg-surface-container-lowest py-16 lg:py-20">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="text-center max-w-2xl mx-auto mb-14">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                Прозрачность и комфорт
              </span>
              <h2 className="font-display text-3xl sm:text-[38px] font-bold text-on-surface mt-2">
                Как устроено наше путешествие
              </h2>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
              {about.process_steps.map((step, idx) => (
                <div
                  key={`${step.step_number}-${idx}`}
                  className="p-6 rounded-2xl bg-surface-container-low flex flex-col hover:bg-surface-container transition-colors"
                >
                  <div
                    className={`w-10 h-10 rounded-full ${
                      idx === about.process_steps.length - 1
                        ? "bg-secondary text-on-secondary"
                        : "bg-primary text-on-primary"
                    } font-display text-sm font-bold flex items-center justify-center mb-5 shadow-sm`}
                  >
                    {step.step_number}
                  </div>
                  <h3 className="font-display text-lg font-bold text-on-surface mb-2">
                    {step.title}
                  </h3>
                  <p className="text-sm text-on-surface-variant leading-relaxed">
                    {step.description}
                  </p>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* FAQ (DYNAMIC FROM FAQ RESOURCE) */}
      {aboutFaqs.length > 0 && (
        <section className="w-full py-16">
          <div className="max-w-[960px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="text-center mb-10">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                Частые вопросы
              </span>
              <h2 className="font-display text-2xl sm:text-3xl font-bold text-on-surface mt-2">
                Что важно знать перед поездкой
              </h2>
            </div>
            <FaqAccordion
              items={aboutFaqs.map((faq) => ({
                question: faq.question,
                answer: faq.answer,
              }))}
            />
          </div>
        </section>
      )}

      {/* Warm Terracotta CTA Banner (DYNAMIC FROM ADMIN) */}
      <section className="w-full py-10 lg:py-14">
        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
          <div className="relative rounded-3xl overflow-hidden bg-primary text-on-primary p-8 sm:p-12 lg:p-16 shadow-card-hover">
            <div className="absolute -right-20 -top-20 w-96 h-96 rounded-full bg-white/10 blur-3xl pointer-events-none" />
            <div className="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
              <div className="lg:col-span-8 flex flex-col gap-4">
                {about.cta.badge && (
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary-fixed">
                    {about.cta.badge}
                  </span>
                )}
                <h2 className="font-display text-3xl sm:text-[40px] font-bold leading-tight">
                  {about.cta.title ||
                    "Готовы открыть настоящую Грузию вместе с нами?"}
                </h2>
                {about.cta.subtitle && (
                  <p className="text-base sm:text-lg text-on-primary/90 max-w-xl leading-relaxed">
                    {about.cta.subtitle}
                  </p>
                )}
              </div>
              <div className="lg:col-span-4 flex flex-col gap-3">
                <Link
                  href="/#tours"
                  className="px-7 py-4 rounded-xl bg-surface-container-lowest text-primary text-sm font-semibold text-center hover:bg-surface-bright transition-all shadow-md"
                >
                  Выбрать тур по Грузии
                </Link>
                <a
                  href={whatsappHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="px-7 py-4 rounded-xl bg-secondary text-on-secondary text-sm font-semibold text-center hover:bg-secondary/90 transition-all shadow-md flex items-center justify-center gap-2"
                >
                  <WhatsAppIcon className="w-5 h-5" />
                  <span>Написать в WhatsApp</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
