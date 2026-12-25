"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useMessengerContext } from "@/context/MessengerContext";
import {
  ChatBubbleIcon,
  CompassIcon,
  HomeIcon,
  InfoIcon,
  TelegramIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { trackMessengerClick } from "@/lib/analytics";
import { buildTelegramUrl, buildWhatsAppUrl } from "@/lib/messengers";
import type { MessengerSettings } from "@/types/api";

interface StickyMessengersProps {
  messengers: MessengerSettings;
}

export function StickyMessengers({ messengers }: StickyMessengersProps) {
  const pathname = usePathname();
  const { activeTourTitle, activeTourId, activeWhatsApp } = useMessengerContext();

  const whatsappHref = activeWhatsApp || buildWhatsAppUrl(messengers, activeTourTitle);
  const telegramHref = buildTelegramUrl(
    messengers,
    activeTourTitle,
    activeTourId
  );

  return (
    <>
      {/* Desktop Floating Bottom-Right Messengers */}
      <aside
        aria-label="Быстрая связь в мессенджерах"
        className="hidden md:flex fixed bottom-4 right-4 z-40 flex-col items-end pointer-events-none group"
      >
        <div className="absolute bottom-full right-0 mb-2 whitespace-nowrap opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 group-focus-within:opacity-100 group-focus-within:translate-y-0 transition-all duration-200 pointer-events-none bg-surface-container-lowest/95 backdrop-blur-md text-on-surface text-xs font-semibold px-3.5 py-1.5 rounded-full shadow-card flex items-center gap-2 border border-outline-variant/20">
          <span className="w-2 h-2 rounded-full bg-[#25D366] animate-pulse shrink-0" />
          <span className="max-w-[220px] truncate">
            {activeTourTitle
              ? "Уточнить по этому туру"
              : "Связаться с гидом онлайн"}
          </span>
        </div>

        <div className="flex flex-col items-center gap-2 pointer-events-auto">
          <a
            href={whatsappHref}
            target="_blank"
            rel="noopener noreferrer"
            onClick={() => trackMessengerClick("whatsapp", activeTourTitle ?? "sticky_desktop")}
            aria-label="Написать в WhatsApp"
            title={
              activeTourTitle
                ? `Написать в WhatsApp о туре «${activeTourTitle}»`
                : "Написать в WhatsApp"
            }
            className="w-11 h-11 rounded-full bg-[#25D366] text-white shadow-floating hover:scale-105 active:scale-95 transition-transform flex items-center justify-center"
          >
            <WhatsAppIcon className="w-5 h-5" />
          </a>

          {telegramHref && (<a
            href={telegramHref}
            target="_blank"
            rel="noopener noreferrer"
            onClick={() => trackMessengerClick("telegram", activeTourTitle ?? "sticky_desktop")}
            aria-label="Написать в Telegram"
            title={
              activeTourTitle
                ? `Написать в Telegram о туре «${activeTourTitle}»`
                : "Написать в Telegram"
            }
            className="w-11 h-11 rounded-full bg-[#0088cc] text-white shadow-floating hover:scale-105 active:scale-95 transition-transform flex items-center justify-center"
          >
            <TelegramIcon className="w-5 h-5" />
          </a>)}
        </div>
      </aside>

      {/* Mobile Stitch Bottom Dock: Messenger Bar + 4-Tab Bar */}
      <div className="md:hidden fixed bottom-0 pb-[env(safe-area-inset-bottom)] left-0 right-0 z-40 bg-surface-container-lowest/95 backdrop-blur-xl border-t border-outline-variant/20 shadow-[0_-8px_24px_rgba(30,35,42,0.08)]">
        {/* Messenger Strip */}
        <div className="px-3 py-1 flex items-center justify-between gap-2 bg-surface-container-low/90 border-b border-outline-variant/15">
          {activeTourTitle ? (
            <a href="#booking-card" className="rounded-full bg-primary text-on-primary px-3 py-3 font-semibold text-xs">
              Забронировать
            </a>
          ) : (
            <span className="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wide truncate">
              Связаться с гидом:
            </span>
          )}
          <div className="flex items-center gap-2 shrink-0">
            <a
              href={whatsappHref}
              target="_blank"
              rel="noopener noreferrer"
              onClick={() => trackMessengerClick("whatsapp", activeTourTitle ?? "sticky_mobile")}
              className="px-3 py-1.5 min-h-10 rounded-full bg-[#25D366] text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm"
            >
              <WhatsAppIcon className="w-3.5 h-3.5" />
              <span className={activeTourTitle ? "max-[390px]:sr-only" : ""}>WhatsApp</span>
            </a>
            {telegramHref && (<a
              href={telegramHref}
              target="_blank"
              rel="noopener noreferrer"
              onClick={() => trackMessengerClick("telegram", activeTourTitle ?? "sticky_mobile")}
              className="px-3 py-1.5 min-h-10 rounded-full bg-[#0088cc] text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm"
            >
              <TelegramIcon className="w-3.5 h-3.5" />
              <span className={activeTourTitle ? "max-[390px]:sr-only" : ""}>Telegram</span>
            </a>)}
          </div>
        </div>

        {/* 4-Tab Bottom Navigation */}
        <nav
          aria-label="Мобильная нижняя навигация"
          className="grid grid-cols-4 h-12 px-2"
        >
          <Link
            href="/"
            className={`flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold ${
              pathname === "/" ? "text-primary" : "text-on-surface-variant"
            }`}
          >
            <HomeIcon className="w-5 h-5" />
            <span>Главная</span>
          </Link>

          <Link
            href="/#tours"
            className={`flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold ${
              pathname.startsWith("/tours")
                ? "text-primary"
                : "text-on-surface-variant"
            }`}
          >
            <CompassIcon className="w-5 h-5" />
            <span>Туры</span>
          </Link>

          <Link
            href="/about"
            className={`flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold ${
              pathname.startsWith("/about")
                ? "text-primary"
                : "text-on-surface-variant"
            }`}
          >
            <InfoIcon className="w-5 h-5" />
            <span>О нас</span>
          </Link>

          <Link
            href="/contacts"
            className={`flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold ${
              pathname.startsWith("/contacts")
                ? "text-primary"
                : "text-on-surface-variant"
            }`}
          >
            <ChatBubbleIcon className="w-5 h-5" />
            <span>Связь</span>
          </Link>
        </nav>
      </div>
    </>
  );
}
