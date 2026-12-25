"use client";

import { LibraryLink } from "./TourLibrary";
import { useMessengerContext } from "@/context/MessengerContext";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { BrandLogo } from "@/components/BrandLogo";
import {
  CloseIcon,
  MenuIcon,
  PhoneIcon,
  TelegramIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { trackMessengerClick } from "@/lib/analytics";
import { buildTelegramUrl, buildWhatsAppUrl } from "@/lib/messengers";
import type { SiteSettings } from "@/types/api";

interface NavbarProps {
  settings: SiteSettings;
}

interface NavItem {
  label: string;
  href: string;
}

const NAV_ITEMS: NavItem[] = [
  { label: "Главная", href: "/" },
  { label: "Все туры", href: "/#tours" },
  { label: "Видео", href: "/videos" },
  { label: "Блог", href: "/blog" },
  { label: "О нас", href: "/about" },
  { label: "Контакты", href: "/contacts" },
];

export function Navbar({ settings }: NavbarProps) {
  const pathname = usePathname();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const menuButton = useRef<HTMLButtonElement>(null);
  useEffect(() => {
    if (!mobileMenuOpen) return;
    function closeOnEscape(event: KeyboardEvent) {
      if (event.key === "Escape") {
        setMobileMenuOpen(false);
        menuButton.current?.focus();
      }
    }
    document.addEventListener("keydown", closeOnEscape);
    return () => document.removeEventListener("keydown", closeOnEscape);
  }, [mobileMenuOpen]);

  const whatsappHref = useMessengerContext().activeWhatsApp || buildWhatsAppUrl(settings.messengers);
  const telegramHref = buildTelegramUrl(settings.messengers);
  const cleanPhoneHref = `tel:${settings.contacts.phone.replace(/[^\d+]/g, "")}`;

  return (
    <header className="fixed top-0 left-0 right-0 z-50 bg-surface/95 backdrop-blur-xl shadow-[0_4px_16px_-2px_rgba(30,35,42,0.05)]">
      <div className="h-20 max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 flex items-center justify-between gap-4">
        <BrandLogo
          siteName={settings.site_name}
          tagline={settings.site_tagline}
          logoUrl={settings.site_logo}
        />

        <nav
          aria-label="Основная навигация"
          className="hidden lg:flex whitespace-nowrap items-center gap-4 xl:gap-5"
        >
          {NAV_ITEMS.map((item) => {
            const isActive =
              item.href === "/"
                ? pathname === "/"
                : item.href !== "/#tours" && pathname.startsWith(item.href);

            return (
              <Link
                key={item.href}
                href={item.href}
                className={
                  isActive
                    ? "text-[15px] font-semibold text-primary transition-colors"
                    : "text-[15px] font-medium text-on-surface-variant hover:text-on-surface transition-colors"
                }
              >
                {item.label}
              </Link>
            );
          })}
        </nav>

        <div className="flex items-center gap-1 sm:gap-2 shrink-0">
          <LibraryLink />
          <div className="hidden xl:flex items-center gap-3">
            <a
              href={cleanPhoneHref}
              className="text-sm font-semibold text-on-surface hover:text-primary transition-colors"
            >
              {settings.contacts.phone}
            </a>
            <div className="flex items-center gap-1.5">
              <a
                href={whatsappHref}
                target="_blank"
                rel="noopener noreferrer"
                onClick={() => trackMessengerClick("whatsapp", "navbar")}
                aria-label="Написать в WhatsApp"
                className="w-8 h-8 rounded-full bg-secondary-container flex items-center justify-center text-on-secondary-container hover:bg-[#25D366] hover:text-white transition-colors"
              >
                <WhatsAppIcon className="w-4 h-4" />
              </a>
              {telegramHref && (<a
                href={telegramHref}
                target="_blank"
                rel="noopener noreferrer"
                onClick={() => trackMessengerClick("telegram", "navbar")}
                aria-label="Написать в Telegram"
                className="w-8 h-8 rounded-full bg-surface-container-high flex items-center justify-center text-on-surface-variant hover:bg-[#0088cc] hover:text-white transition-colors"
              >
                <TelegramIcon className="w-4 h-4" />
              </a>)}
            </div>
          </div>

          <Link
            href="/contacts"
            className="hidden sm:inline-flex px-5 py-2.5 rounded-full bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container shadow-sm transition-all transform hover:-translate-y-0.5 active:translate-y-0"
          >
            Подобрать тур
          </Link>

          <button
            type="button"
            onClick={() => setMobileMenuOpen((prev) => !prev)}
            aria-label={mobileMenuOpen ? "Закрыть меню" : "Открыть меню"}
            ref={menuButton}
            aria-controls="mobile-navigation"
            aria-expanded={mobileMenuOpen}
            className="lg:hidden w-10 h-10 rounded-full bg-surface-container-low flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors"
          >
            {mobileMenuOpen ? (
              <CloseIcon className="w-5 h-5" />
            ) : (
              <MenuIcon className="w-5 h-5" />
            )}
          </button>
        </div>
      </div>

      {/* Mobile Navigation Drawer */}
      {mobileMenuOpen && (
        <div id="mobile-navigation" className="max-h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain lg:hidden border-t border-outline-variant/25 bg-surface-container-lowest shadow-card">
          <div className="max-w-[1280px] mx-auto px-5 py-5 flex flex-col gap-4">
            <nav
              aria-label="Мобильное меню"
              className="flex flex-col gap-2"
            >
              {NAV_ITEMS.map((item) => {
                const isActive =
                  item.href === "/"
                    ? pathname === "/"
                    : item.href !== "/#tours" && pathname.startsWith(item.href);

                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    onClick={() => setMobileMenuOpen(false)}
                    className={
                      isActive
                        ? "px-4 py-3 rounded-xl bg-primary-fixed/50 text-primary font-semibold text-base"
                        : "px-4 py-3 rounded-xl text-on-surface hover:bg-surface-container-low font-medium text-base transition-colors"
                    }
                  >
                    {item.label}
                  </Link>
                );
              })}
            </nav>

            <div className="pt-3 border-t border-outline-variant/25 flex flex-col gap-3">
              <a
                href={cleanPhoneHref}
                className="flex items-center gap-2.5 text-sm font-semibold text-on-surface px-2"
              >
                <PhoneIcon className="w-4 h-4 text-primary" />
                <span>{settings.contacts.phone}</span>
              </a>

              <div className="grid grid-cols-2 gap-2.5">
                <a
                  href={whatsappHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  onClick={() => trackMessengerClick("whatsapp", "navbar_mobile")}
                  className="py-2.5 px-3 rounded-xl bg-[#25D366]/12 text-[#128C7E] text-sm font-semibold flex items-center justify-center gap-2"
                >
                  <WhatsAppIcon className="w-4 h-4" />
                  <span>WhatsApp</span>
                </a>
                {telegramHref && (<a
                  href={telegramHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  onClick={() => trackMessengerClick("telegram", "navbar_mobile")}
                  className="py-2.5 px-3 rounded-xl bg-[#0088cc]/12 text-[#0088cc] text-sm font-semibold flex items-center justify-center gap-2"
                >
                  <TelegramIcon className="w-4 h-4" />
                  <span>Telegram</span>
                </a>)}
              </div>

              <Link
                href="/contacts"
                onClick={() => setMobileMenuOpen(false)}
                className="w-full py-3 rounded-xl bg-primary text-on-primary text-center text-sm font-semibold"
              >
                Подобрать тур
              </Link>
            </div>
          </div>
        </div>
      )}
    </header>
  );
}
