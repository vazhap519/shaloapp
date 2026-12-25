import { WhatsAppLink } from "@/context/MessengerContext";
import Link from "next/link";
import { BrandLogo } from "@/components/BrandLogo";
import {
  MailIcon,
  MapPinIcon,
  PhoneIcon,
  TelegramIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { buildTelegramUrl, buildWhatsAppUrl } from "@/lib/messengers";
import type { SiteSettings, TourListItem } from "@/types/api";

interface FooterProps {
  settings: SiteSettings;
  tours: Pick<TourListItem, "id" | "slug" | "title">[];
}

export function Footer({ settings, tours }: FooterProps) {
  const currentYear = new Date().getFullYear();
  const whatsappHref = buildWhatsAppUrl(settings.messengers);
  const telegramHref = buildTelegramUrl(settings.messengers);
  const cleanPhoneHref = `tel:${settings.contacts.phone.replace(/[^\d+]/g, "")}`;

  return (
    <footer className="w-full bg-surface-container-low mt-20 pb-28 md:pb-0 border-t border-outline-variant/20">
      <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
          {/* Brand Column */}
          <div className="flex flex-col gap-4">
            <BrandLogo
              siteName={settings.site_name}
              tagline={settings.site_tagline}
              logoUrl={settings.site_logo}
            />
            <p className="text-sm text-on-surface-variant leading-relaxed">
              {settings.footer_description ||
                "Организуем душевные групповые и индивидуальные путешествия по всей Грузии с 2018 года."}
            </p>
            <div className="flex items-center gap-2 pt-1">
              <WhatsAppLink
                href={whatsappHref}
                target="_blank"
                rel="noopener noreferrer"
                aria-label="WhatsApp"
                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#25D366]/12 text-[#128C7E] hover:bg-[#25D366] hover:text-white text-xs font-semibold transition-colors"
              >
                <WhatsAppIcon className="w-3.5 h-3.5" />
                <span>WhatsApp</span>
              </WhatsAppLink>
              {telegramHref && (<a
                href={telegramHref}
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Telegram"
                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#0088cc]/12 text-[#0088cc] hover:bg-[#0088cc] hover:text-white text-xs font-semibold transition-colors"
              >
                <TelegramIcon className="w-3.5 h-3.5" />
                <span>Telegram</span>
              </a>)}
            </div>
          </div>

          {/* Navigation Column */}
          <div className="flex flex-col gap-3">
            <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
              Навигация
            </span>
            <nav
              aria-label="Навигация в подвале"
              className="flex flex-col gap-2.5 text-sm text-on-surface-variant"
            >
              <Link
                href="/"
                className="hover:text-primary transition-colors w-fit"
              >
                Главная страница
              </Link>
              <Link
                href="/#tours"
                className="hover:text-primary transition-colors w-fit"
              >
                Все туры по Грузии
              </Link>
              <Link
                href="/about"
                className="hover:text-primary transition-colors w-fit"
              >
                О компании и гидах
              </Link>
              <Link
                href="/blog"
                className="hover:text-primary transition-colors w-fit"
              >
                Блог и путеводители
              </Link>
              <Link
                href="/contacts"
                className="hover:text-primary transition-colors w-fit"
              >
                Контакты
              </Link>
            </nav>
          </div>

          {/* Tours Column */}
          <div className="flex flex-col gap-3">
            <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
              Популярные туры
            </span>
            <ul className="flex flex-col gap-2.5 text-sm text-on-surface-variant">
              {tours.slice(0, 4).map((tour) => (
                <li key={tour.id}>
                  <Link
                    href={`/tours/${tour.slug}`}
                    className="hover:text-primary transition-colors line-clamp-1"
                  >
                    {tour.title}
                  </Link>
                </li>
              ))}
              {tours.length === 0 && (
                <li>
                  <Link
                    href="/#tours"
                    className="hover:text-primary transition-colors"
                  >
                    Смотреть каталог туров
                  </Link>
                </li>
              )}
              <li className="pt-2 border-t border-outline-variant/20">
                <div className="flex flex-wrap gap-x-3 gap-y-1 text-xs">
                  <Link href="/directions/kazbegi" className="hover:text-primary transition-colors">
                    Казбеги
                  </Link>
                  <Link href="/directions/kakheti" className="hover:text-primary transition-colors">
                    Кахетия
                  </Link>
                  <Link href="/directions/svaneti" className="hover:text-primary transition-colors">
                    Сванетия
                  </Link>
                  <Link href="/directions/tbilisi" className="hover:text-primary transition-colors">
                    Тбилиси
                  </Link>
                </div>
              </li>
            </ul>
          </div>

          {/* Contacts Column */}
          <div className="flex flex-col gap-3">
            <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
              Контакты
            </span>
            <div className="flex flex-col gap-3 text-sm text-on-surface-variant">
              <a
                href={cleanPhoneHref}
                className="flex items-center gap-2.5 hover:text-primary transition-colors"
              >
                <PhoneIcon className="w-4 h-4 text-primary shrink-0" />
                <span>{settings.contacts.phone}</span>
              </a>
              <a
                href={`mailto:${settings.contacts.email}`}
                className="flex items-center gap-2.5 hover:text-primary transition-colors"
              >
                <MailIcon className="w-4 h-4 text-primary shrink-0" />
                <span>{settings.contacts.email}</span>
              </a>
              <div className="flex items-start gap-2.5">
                <MapPinIcon className="w-4 h-4 text-primary shrink-0 mt-0.5" />
                <span>{settings.contacts.address}</span>
              </div>
              {settings.contacts.working_hours && (
                <p className="text-xs text-on-surface-variant/80 pt-1">
                  {settings.contacts.working_hours}
                </p>
              )}
            </div>
          </div>
        </div>

        <div className="mt-12 pt-8 border-t border-outline-variant/20 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-on-surface-variant">
          <p>
            © {currentYear} {settings.site_name}. Все
            права защищены.
          </p>
          <div className="flex flex-wrap items-center justify-center gap-4 text-xs text-on-surface-variant/85">
            <Link href="/privacy" className="hover:text-primary transition-colors">
              Политика конфиденциальности
            </Link>
            <span>•</span>
            <Link href="/terms" className="hover:text-primary transition-colors">
              Условия бронирования
            </Link>
          </div>
        </div>
      </div>
    </footer>
  );
}
