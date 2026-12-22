import type { Metadata } from "next";
import Link from "next/link";
import { ContactForm } from "@/components/ContactForm";
import { FaqAccordion } from "@/components/FaqAccordion";
import {
  ClockIcon,
  MailIcon,
  MapPinIcon,
  ShieldCheckIcon,
  TelegramIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { getFaqs, getSettings, getTours } from "@/lib/api";
import { buildTelegramUrl, buildWhatsAppUrl } from "@/lib/messengers";
import { buildTravelAgencySchema } from "@/lib/schema";
import { formatSeoTitle } from "@/lib/seo";

export const revalidate = 60;

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const title = `Контакты ${settings.site_name} — туры по Грузии`;
  const description = `Свяжитесь с командой ${settings.site_name} онлайн: телефон ${settings.contacts.phone}, WhatsApp и Telegram. Работаем по всей Грузии.`;

  return {
    title: formatSeoTitle(title, settings.site_name),
    description,
    alternates: { canonical: "/contacts" },
    openGraph: {
      title,
      description,
      url: "/contacts",
      type: "website",
      locale: "ru_RU",
    },
  };
}

export default async function ContactsPage() {
  const [settings, tours, contactsFaqs] = await Promise.all([
    getSettings(),
    getTours(),
    getFaqs({ page: "contacts" }),
  ]);
  const { contacts, messengers } = settings;

  const cleanPhoneHref = `tel:${contacts.phone.replace(/[^\d+]/g, "")}`;
  const whatsappHref = buildWhatsAppUrl(messengers);
  const telegramHref = buildTelegramUrl(messengers);

  const agencySchema = buildTravelAgencySchema(settings);

  return (
    <div className="flex flex-col w-full bg-surface">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(agencySchema) }}
      />
      {/* Intro Header */}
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
            <span className="text-primary">Контакты</span>
          </nav>

          <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div className="max-w-3xl">
              <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-[11px] font-bold uppercase tracking-[0.06em] mb-3">
                <span className="w-1.5 h-1.5 rounded-full bg-primary" />
                <span>Тбилиси • Сакартвело</span>
              </div>
              <h1 className="font-display text-3xl sm:text-4xl lg:text-[44px] font-bold text-on-surface tracking-[-0.02em]">
                Контакты {settings.site_name}
              </h1>
              <p className="text-base sm:text-lg text-on-surface-variant mt-4 leading-relaxed">
                Мы всегда на связи. Ответим на любые вопросы о турах по Грузии,
                поможем подобрать идеальный маршрут или рассчитать
                индивидуальную программу.
              </p>
            </div>

            <div className="flex items-center gap-4 bg-surface-container-lowest p-4 rounded-2xl shadow-card shrink-0">
              <div className="relative flex items-center justify-center w-12 h-12 rounded-full bg-secondary-container text-on-secondary-container font-display font-bold">
                24/7
                <span className="absolute top-0 right-0 w-3 h-3 bg-[#25D366] rounded-full border-2 border-surface-container-lowest animate-pulse" />
              </div>
              <div className="flex flex-col">
                <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-secondary">
                  Команда в сети
                </span>
                <span className="font-display text-base font-semibold text-on-surface">
                  Среднее время ответа: 5 мин
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Main 2-Column Grid */}
      <section className="w-full pb-16">
        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {/* Left Details Cards (5 cols) */}
            <div className="lg:col-span-5 flex flex-col gap-5">
              <div className="bg-surface-container-lowest p-7 rounded-2xl shadow-card relative overflow-hidden">
                <div className="flex items-center justify-between gap-4 mb-4">
                  <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-primary">
                    Прямая линия
                  </span>
                  <span className="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold">
                    Ежедневно
                  </span>
                </div>

                <div className="flex flex-col gap-1 mb-6">
                  <a
                    href={cleanPhoneHref}
                    className="font-display text-2xl sm:text-3xl font-bold text-on-surface hover:text-primary transition-colors tracking-tight"
                  >
                    {contacts.phone}
                  </a>
                  <span className="text-xs sm:text-sm text-on-surface-variant">
                    Звонки и сообщения в WhatsApp, Telegram или по местному
                    номеру
                  </span>
                </div>

                <div className="grid grid-cols-2 gap-3">
                  <a
                    href={whatsappHref}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#25D366]/12 hover:bg-[#25D366] text-[#128C7E] hover:text-white transition-all text-sm font-semibold"
                  >
                    <WhatsAppIcon className="w-5 h-5" />
                    <span>WhatsApp</span>
                  </a>
                  <a
                    href={telegramHref}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#0088cc]/12 hover:bg-[#0088cc] text-[#0088cc] hover:text-white transition-all text-sm font-semibold"
                  >
                    <TelegramIcon className="w-5 h-5" />
                    <span>Telegram</span>
                  </a>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div className="bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col justify-between gap-4">
                  <div>
                    <div className="w-10 h-10 rounded-xl bg-surface-container-high flex items-center justify-center text-primary mb-3">
                      <MailIcon className="w-5 h-5" />
                    </div>
                    <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                      Электронная почта
                    </span>
                    <div className="flex flex-col gap-1 mt-2">
                      <a
                        href={`mailto:${contacts.email}`}
                        className="text-sm font-semibold text-on-surface hover:text-primary transition-colors break-all"
                      >
                        {contacts.email}
                      </a>
                      {contacts.booking_email && (
                        <a
                          href={`mailto:${contacts.booking_email}`}
                          className="text-xs text-on-surface-variant hover:text-primary transition-colors break-all"
                        >
                          {contacts.booking_email}
                        </a>
                      )}
                    </div>
                  </div>
                  <span className="text-xs text-on-surface-variant/80">
                    Для заявок и сотрудничества
                  </span>
                </div>

                <div className="bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col justify-between gap-4">
                  <div>
                    <div className="w-10 h-10 rounded-xl bg-secondary-container flex items-center justify-center text-on-secondary-container mb-3">
                      <ClockIcon className="w-5 h-5" />
                    </div>
                    <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
                      Режим работы
                    </span>
                    <p className="font-display text-base font-semibold text-on-surface mt-2">
                      {contacts.working_hours || "Пн — Вс, 09:00 — 20:00"}
                    </p>
                  </div>
                  <span className="text-xs font-semibold text-secondary">
                    Мессенджеры доступны 24/7
                  </span>
                </div>
              </div>

              <div className="bg-surface-container-lowest p-6 rounded-2xl shadow-card flex flex-col gap-4">
                <div className="flex items-start gap-3.5">
                  <div className="w-10 h-10 rounded-xl bg-primary-fixed flex items-center justify-center text-primary shrink-0">
                    <MapPinIcon className="w-5 h-5" />
                  </div>
                  <div className="flex flex-col">
                    <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-primary">
                      Формат работы
                    </span>
                    <span className="font-display text-lg font-semibold text-on-surface mt-0.5">
                      {contacts.address}
                    </span>
                  </div>
                </div>
                {contacts.address_landmark && (
                  <p className="p-4 rounded-xl bg-surface-container-low text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                    {contacts.address_landmark}
                  </p>
                )}
              </div>

              {contacts.legal_info && (
                <div className="bg-surface-container-high/60 p-5 rounded-2xl flex flex-col gap-2 text-xs text-on-surface-variant">
                  <div className="flex items-center gap-2 font-display text-sm font-semibold text-on-surface">
                    <ShieldCheckIcon className="w-5 h-5 text-primary" />
                    <span>Официальный туроператор</span>
                  </div>
                  <p className="leading-relaxed">{contacts.legal_info}</p>
                </div>
              )}
            </div>

            {/* Right Feedback Form (7 cols) */}
            <div className="lg:col-span-7">
              <ContactForm tours={tours} />
            </div>
          </div>
        </div>
      </section>

      {/* Dynamic Contacts FAQ */}
      {contactsFaqs.length > 0 && (
        <section className="w-full py-16">
          <div className="max-w-[960px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="mb-10">
              <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">
                Частые вопросы
              </span>
              <h2 className="font-display text-2xl sm:text-3xl font-bold text-on-surface mt-1">
                Все о бронировании и связи с нами
              </h2>
            </div>
            <FaqAccordion
              items={contactsFaqs.map((faq) => ({
                question: faq.question,
                answer: faq.answer,
              }))}
            />
          </div>
        </section>
      )}

      {/* Stitch 3-Card Hospitality Photo Strip (DYNAMIC FROM ADMIN) */}
      {contacts.gallery.length > 0 && (
        <section className="w-full py-10 bg-surface-container-low/50">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              {contacts.gallery.map((item, idx) => (
                <div
                  key={`${item.caption}-${idx}`}
                  className="relative rounded-2xl overflow-hidden shadow-card h-64 group bg-surface-container"
                >
                  {item.image && (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={item.image}
                      alt={item.caption}
                      loading="lazy"
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  )}
                  <div className="absolute inset-0 bg-gradient-to-t from-black/65 via-transparent to-transparent flex items-end p-5">
                    <span className="font-display text-lg text-white font-semibold">
                      {item.caption}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}
    </div>
  );
}
