"use client";

import { formatPrice, priceUnit, bookingTotal } from "@/lib/price";
import Link from "next/link";
import { useMessengerContext } from "@/context/MessengerContext";
import { SITE_URL } from "@/lib/env";
import { useEffect, useRef, useState, useSyncExternalStore, type FormEvent } from "react";
import {
  CheckCircleIcon,
  ShieldCheckIcon,
  TelegramIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { trackLeadConversion, trackMessengerClick } from "@/lib/analytics";
import { submitInquiry } from "@/lib/client-api";
import { buildTelegramUrl, buildWhatsAppUrl } from "@/lib/messengers";
import type { MessengerSettings, TeamMember, Tour } from "@/types/api";

interface BookingFormProps {
  tour: Tour;
  messengers: MessengerSettings;
  fallbackGuide?: TeamMember;
}

export function BookingForm({
  tour,
  messengers,
  fallbackGuide,
}: BookingFormProps) {
  const vehicles = tour.vehicle_options ?? [];
  const maxGuests = Math.max(1, Math.min(8, vehicles.length ? Math.max(...vehicles.map(v => v.capacity)) : (tour.vehicle_type === "Седан" ? 4 : 8)));
  const hydrated = useSyncExternalStore(() => () => {}, () => true, () => false);
  const [guestsCount, setGuestsCount] = useState(Math.min(2, maxGuests));
  const [choice, setChoice] = useState("");
  const available = vehicles.filter(v => v.capacity >= guestsCount);
  const selected = available.find(v => v.name === choice) ??
    available.slice().sort((a, b) => a.rate - b.rate)[0];
  const amount = selected ? Math.round(selected.rate * 100) * (tour.day_count ?? 1) / 100 : tour.price;
  const [preferredDate, setPreferredDate] = useState<string>("");
  const submission = useRef<string | undefined>(undefined);
  const [email, setEmail] = useState("");
  const dates = [...new Set(tour.available_dates ?? [])].sort();
  const today = new Intl.DateTimeFormat("sv-SE", {timeZone:"Asia/Tbilisi"}).format(new Date());
  const [name, setName] = useState<string>("");
  const [contactInfo, setContactInfo] = useState<string>("");
  const [message, setMessage] = useState<string>("");
  const [website, setWebsite] = useState<string>("");
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [feedback, setFeedback] = useState<{
    ok: boolean;
    text: string;
  } | null>(null);

  const unitPrice = formatPrice(amount);
  const totalPrice = bookingTotal(amount, tour.price_type, guestsCount);
  const vehicle = selected?.name || tour.vehicle_type;
  const requestText = [
    "Здравствуйте! Меня интересует тур «" + tour.title + "».",
    "Дата: " + (preferredDate && preferredDate >= today ? preferredDate.split("-").reverse().join(".") : "по согласованию"),
    "Гостей: " + guestsCount,
    vehicle && "Автомобиль: " + vehicle,
    "Продолжительность: " + tour.duration_days,
    "Итого: " + totalPrice + " " + tour.currency,
    SITE_URL + "/tours/" + tour.slug,
    "Подскажите, пожалуйста, какие даты свободны?",
  ].filter(Boolean).join("\n");
  const whatsappHref = buildWhatsAppUrl(messengers, tour.title, requestText);
  const { setActiveTour } = useMessengerContext();
  useEffect(() => {
    setActiveTour({ activeTourTitle: tour.title, activeTourId: tour.id, activeWhatsApp: whatsappHref });
    return () => setActiveTour(null);
  }, [setActiveTour, tour.id, tour.title, whatsappHref]);
  const telegramHref = buildTelegramUrl(messengers, tour.title, tour.id);

  const guideName = tour.guide?.name || fallbackGuide?.name || null;
  const guideRole = tour.guide?.role || fallbackGuide?.role || null;
  const guidePhoto = tour.guide?.photo || fallbackGuide?.photo || null;

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) return;
    const trimmedName = name.trim();
    const trimmedContact = contactInfo.trim();

    if (trimmedName.length < 2) {
      setFeedback({ ok: false, text: "Имя должно содержать минимум 2 символа." });
      return;
    }

    if (trimmedContact.length < 5) {
      setFeedback({
        ok: false,
        text: "Укажите корректный телефон, WhatsApp или @username (минимум 5 символов).",
      });
      return;
    }

    if (preferredDate && preferredDate < today) {
      setFeedback({ ok: false, text: "Выберите сегодняшнюю или будущую дату." });
      return;
    }
    if (!event.currentTarget.reportValidity()) return;
    setSubmitting(true);
    setFeedback(null);

    submission.current ??= globalThis.crypto?.randomUUID?.();
    const result = await submitInquiry({
      request_id: submission.current,
      confirmation_email: messengers.email_receipts_enabled ? email.trim() || undefined : undefined,
      name: trimmedName,
      contact_info: trimmedContact,
      tour_id: tour.id,
      vehicle_name: selected?.name,
      vehicle_total: selected ? amount : undefined,
      preferred_date: preferredDate || undefined,
      guests_count: guestsCount,
      message:
        message.trim() ||
        `Запрос на бронирование тура «${tour.title}» (${guestsCount} чел.)`,
      website: website || undefined,
    });

    setSubmitting(false);
    setFeedback({ ok: result.ok, text: result.message });

    if (result.ok) {
      trackLeadConversion("booking", tour.title);
      setName("");
      setContactInfo("");
      setMessage("");
      setEmail("");
      submission.current = undefined;
    }
  }

  return (
    <div
      id="booking-card"
      className="bg-surface-container-lowest p-6 sm:p-7 rounded-2xl shadow-card-hover flex flex-col gap-6 scroll-mt-24"
    >
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="flex flex-col">
          <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
            Стоимость {priceUnit(tour.price_type)}
          </span>
          <div className="flex items-baseline gap-2 mt-1">
            <span className="font-display text-4xl font-bold text-primary">
              {tour.currency}
              {unitPrice}
            </span>
          </div>
        </div>
        <span className="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold uppercase tracking-[0.05em]">
          Лучшая цена
        </span>
      </div>

      {selected ? (
        <fieldset className="min-w-0 space-y-2">
          <legend className="mb-2 font-bold">Выберите автомобиль</legend>
          {vehicles.map(v => {
            const full = v.capacity < guestsCount;
            const checked = v.name === selected.name;
            return (
              <label key={v.name} className={"flex items-center gap-3 rounded-xl border p-3 text-sm " +
                (checked ? "border-primary bg-primary/5 " : "border-outline/30 ") +
                (full ? "opacity-60" : "cursor-pointer")}>
                <input type="radio" name="vehicle" className="accent-primary" checked={checked}
                  disabled={!hydrated || full} onChange={() => setChoice(v.name)} />
                <span className="min-w-0 flex-1 break-words">
                  <strong>{v.name}</strong> · до {v.capacity} чел.
                  <span className="block">{full ? "Недостаточно мест" : formatPrice(v.rate) + " " + tour.currency + " в день"}</span>
                </span>
              </label>
            );
          })}
          <p aria-live="polite" className="text-sm text-on-surface-variant">
            {selected.name} · {formatPrice(selected.rate)} {tour.currency} × {tour.day_count} = {unitPrice} {tour.currency}
          </p>
        </fieldset>
      ) : (tour.vehicle_type || tour.daily_price != null) && (
        <div className="text-sm text-on-surface-variant">
          {tour.vehicle_type && <p>Транспорт — {tour.vehicle_type}</p>}
          {tour.daily_price != null && tour.day_count && (
            <p>{tour.currency}{tour.daily_price} {priceUnit(tour.price_type)} в день × {tour.day_count} = {tour.currency}{unitPrice} {priceUnit(tour.price_type)}</p>
          )}
        </div>
      )}

      <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4">
        <input
          type="text"
          name="website"
          value={website}
          onChange={(e) => setWebsite(e.target.value)}
          tabIndex={-1}
          autoComplete="off"
          aria-hidden="true"
          className="sr-only"
        />
        <div className="flex flex-col gap-1.5">
          <label
            htmlFor="booking-date"
            className="text-xs font-semibold text-on-surface"
          >
            Желаемая дата поездки
          </label>
          {dates.length ? (
            <select id="booking-date" className="w-full min-h-12 px-3 rounded-xl bg-surface-container-low text-base"
              value={preferredDate} onChange={(e) => setPreferredDate(e.target.value)}>
              <option value="">Согласовать с гидом</option>
              {dates.filter(day => day >= today).map(day => (
                <option key={day} value={day}>{day.split("-").reverse().join(".")}</option>
              ))}
            </select>
          ) : (
            <input id="booking-date" type="date" min={today} value={preferredDate}
              onChange={(e) => setPreferredDate(e.target.value)}
              className="w-full min-h-12 px-3 rounded-xl bg-surface-container-low text-base" />
          )}
        </div>

        <div className="flex flex-col gap-1.5">
          <span className="text-xs font-semibold text-on-surface">
            Количество участников
          </span>
          <div className="flex items-center justify-between max-[400px]:justify-center p-2 rounded-xl bg-surface-container-low">
            <span className="text-sm text-on-surface px-2 max-[400px]:sr-only">Участники тура</span>
            <div className="flex items-center gap-3">
              <button
                type="button"
                aria-label="Уменьшить количество участников"
                disabled={!hydrated || guestsCount <= 1}
                onClick={() => setGuestsCount((prev) => Math.max(1, prev - 1))}
                className="w-10 h-10 rounded-lg bg-surface-container-lowest text-on-surface flex items-center justify-center font-bold hover:bg-surface-container shadow-sm active:scale-95 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
              >
                -
              </button>
              <span className="font-display text-lg font-bold min-w-6 text-center">
                {guestsCount}
              </span>
              <button
                type="button"
                aria-label="Увеличить количество участников"
                disabled={!hydrated || guestsCount >= maxGuests}
                onClick={() => setGuestsCount((prev) => Math.min(maxGuests, prev + 1))}
                className="w-10 h-10 rounded-lg bg-surface-container-lowest text-on-surface flex items-center justify-center font-bold hover:bg-surface-container shadow-sm active:scale-95 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
              >
                +
              </button>
            </div>
          </div>
        </div>

        <div className="p-3.5 rounded-xl bg-surface-container flex flex-wrap items-center justify-between">
          <span className="text-xs font-medium text-on-surface-variant">
            {tour.price_type === "vehicle" ? "Итого за 1 автомобиль:" : tour.price_type === "group" ? "Итого за 1 группу:" : "Ориентировочно итого:"}
          </span>
          <span className="font-display text-lg font-bold text-primary">
            {tour.currency}
            <span aria-live="polite">{totalPrice}</span>
          </span>
        </div>

        <div className="flex flex-col gap-1.5">
          <label
            htmlFor="booking-name"
            className="text-xs font-semibold text-on-surface"
          >
            Ваше имя <span className="text-primary">*</span>
          </label>
          <input
            id="booking-name"
            autoComplete="name"
            maxLength={120}
            type="text"
            required
            minLength={2}
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Анна или Георгий"
            className="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:bg-surface-container-lowest transition-all"
          />
        </div>

        <div className="flex flex-col gap-1.5">
          <label
            htmlFor="booking-contact"
            className="text-xs font-semibold text-on-surface"
          >
            Телефон, WhatsApp или Telegram{" "}
            <span className="text-primary">*</span>
          </label>
          <input
            id="booking-contact"
            autoComplete="tel"
            maxLength={180}
            type="text"
            required
            minLength={5}
            value={contactInfo}
            onChange={(e) => setContactInfo(e.target.value)}
            placeholder="Номер или @username"
            className="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:bg-surface-container-lowest transition-all"
          />
        </div>

        {messengers.email_receipts_enabled && (
          <label className="flex flex-col gap-2 text-xs font-semibold">
            Получить подтверждение заявки на почту (необязательно)
            <input type="email" autoComplete="email" maxLength={254} value={email}
              placeholder="name@example.com" onChange={e => setEmail(e.target.value)}
              className="w-full rounded-xl bg-surface-container-low px-4 py-3 text-base" />
          </label>
        )}

        <div className="flex flex-col gap-1.5">
          <label
            htmlFor="booking-message"
            className="text-xs font-semibold text-on-surface"
          >
            Комментарий или пожелания
          </label>
          <textarea
            id="booking-message"
            rows={2}
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            placeholder="Например: нужен трансфер из отеля в Старом Тбилиси"
            className="w-full px-4 py-2.5 rounded-xl bg-surface-container-low text-on-surface text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:bg-surface-container-lowest transition-all resize-none"
          />
        </div>

        <button
          type="submit"
          disabled={!hydrated || submitting}
          className="w-full py-4 rounded-xl bg-primary hover:bg-primary-container text-on-primary text-sm font-bold transition-transform enabled:hover:-translate-y-0.5 shadow-md disabled:bg-on-surface-variant disabled:cursor-not-allowed cursor-pointer"
        >
          {submitting ? "Отправляем заявку..." : "Забронировать тур онлайн"}
        </button>

        {feedback && (
          <div
            role="status"
            className={
              feedback.ok
                ? "p-3.5 rounded-xl bg-secondary-container text-on-secondary-container text-xs font-semibold flex items-start gap-2"
                : "p-3.5 rounded-xl bg-error-container text-on-error-container text-xs font-semibold"
            }
          >
            {feedback.ok && (
              <CheckCircleIcon className="w-4 h-4 shrink-0 mt-0.5" />
            )}
            <span>{feedback.text}</span>
          </div>
        )}

        <p className="text-xs text-center text-on-surface-variant flex items-center justify-center gap-1.5">
          <ShieldCheckIcon className="w-4 h-4 text-secondary shrink-0" />
          <span>Без скрытых доплат • Бесплатная отмена за 48 ч</span>
        </p>

        <p className="text-[11px] text-center text-on-surface-variant/80">
          Отправляя заявку, вы принимаете{" "}
          <Link href="/terms" className="underline hover:text-primary">
            условия бронирования
          </Link>{" "}
          и{" "}
          <Link href="/privacy" className="underline hover:text-primary">
            политику конфиденциальности
          </Link>
          .
        </p>
      </form>

      <div className="flex items-center gap-3">
        <div className="h-px flex-1 bg-surface-container-highest" />
        <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
          или быстро в мессенджере
        </span>
        <div className="h-px flex-1 bg-surface-container-highest" />
      </div>

      <div className="flex flex-col gap-2.5">
        <a
          href={whatsappHref}
          target="_blank"
          rel="noopener noreferrer"
          onClick={() => trackMessengerClick("whatsapp", tour.title)}
          className="w-full py-3 px-4 rounded-xl bg-[#25D366]/12 hover:bg-whatsapp text-whatsapp hover:text-white text-sm font-semibold flex items-center justify-center gap-2 transition-colors"
        >
          <WhatsAppIcon className="w-5 h-5" />
          <span>Забронировать в WhatsApp</span>
        </a>
        {telegramHref && (<a
          href={telegramHref}
          target="_blank"
          rel="noopener noreferrer"
          onClick={() => trackMessengerClick("telegram", tour.title)}
          className="w-full py-3 px-4 rounded-xl bg-[#0088cc]/12 hover:bg-telegram text-telegram hover:text-white text-sm font-semibold flex items-center justify-center gap-2 transition-colors"
        >
          <TelegramIcon className="w-5 h-5" />
          <span>Написать в Telegram</span>
        </a>)}
      </div>

      {/* Stitch Lead Guide Profile Badge */}
      {guideName && (
        <div className="pt-4 border-t border-surface-container-highest flex items-center gap-3">
          <div className="w-12 h-12 rounded-full overflow-hidden bg-surface-container shrink-0 flex items-center justify-center font-display font-bold text-primary text-sm">
            {guidePhoto ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={guidePhoto}
                alt={guideName}
                loading="lazy"
                className="w-full h-full object-cover"
              />
            ) : (
              <span>{guideName.slice(0, 1)}</span>
            )}
          </div>
          <div className="flex flex-col">
            <span className="text-sm font-bold text-on-surface">
              {guideName}
            </span>
            {guideRole && (
              <span className="text-xs text-on-surface-variant">
                {guideRole}
              </span>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
