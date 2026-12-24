"use client";

import Link from "next/link";
import { formatPrice, priceUnit } from "@/lib/price";
import { useRef, useState, type FormEvent } from "react";
import {
  ArrowRightIcon,
  CheckCircleIcon,
  PhoneIcon,
  ShieldCheckIcon,
  TelegramIcon,
  WhatsAppIcon,
} from "@/components/Icons";
import { trackLeadConversion } from "@/lib/analytics";
import { submitInquiry } from "@/lib/client-api";
import type { TourListItem } from "@/types/api";

interface ContactFormProps {
  tours: TourListItem[];
}

type Channel = "whatsapp" | "telegram" | "phone";

export function ContactForm({ tours }: ContactFormProps) {
  const [name, setName] = useState("");
  const [contactInfo, setContactInfo] = useState("");
  const [selectedTourId, setSelectedTourId] = useState<string>("");
  const [preferredChannel, setPreferredChannel] = useState<Channel>("whatsapp");
  const [message, setMessage] = useState("");
  const [consent, setConsent] = useState(true);
  const [website, setWebsite] = useState("");
  const submission = useRef<string | undefined>(undefined);
  const [submitting, setSubmitting] = useState(false);
  const [feedback, setFeedback] = useState<{
    ok: boolean;
    text: string;
  } | null>(null);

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

    if (!consent) {
      setFeedback({
        ok: false,
        text: "Подтвердите согласие на обработку персональных данных.",
      });
      return;
    }

    setSubmitting(true);
    setFeedback(null);

    const parsedTourId = selectedTourId ? Number(selectedTourId) : null;

    submission.current ??= globalThis.crypto?.randomUUID?.();
    const result = await submitInquiry({
      request_id: submission.current,
      name: trimmedName,
      contact_info: trimmedContact,
      tour_id: parsedTourId,
      preferred_channel: preferredChannel,
      message: message.trim() || undefined,
      website: website || undefined,
    });

    setSubmitting(false);
    setFeedback({ ok: result.ok, text: result.message });

    if (result.ok) {
      submission.current = undefined;
      trackLeadConversion("contact", preferredChannel);
      setName("");
      setContactInfo("");
      setSelectedTourId("");
      setMessage("");
    }
  }

  return (
    <div className="bg-surface-container-lowest p-7 sm:p-10 rounded-2xl shadow-card-hover relative">
      <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-fixed text-on-primary-fixed-variant text-[11px] font-bold uppercase tracking-[0.06em] mb-3">
        <span>Форма обратной связи</span>
      </div>

      <h2 className="font-display text-2xl sm:text-[28px] font-bold text-on-surface tracking-tight">
        Напишите нам или закажите обратный звонок
      </h2>
      <p className="text-sm sm:text-base text-on-surface-variant mt-2 leading-relaxed">
        Расскажите о ваших планах, желаемых датах или просто оставьте контакты.
        Мы свяжемся удобным для вас способом и предложим варианты без навязчивых
        звонков.
      </p>

      <form onSubmit={handleSubmit} noValidate className="mt-8 flex flex-col gap-5">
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
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div className="flex flex-col gap-1.5">
            <label
              htmlFor="contact-name"
              className="text-sm font-semibold text-on-surface"
            >
              Ваше имя <span className="text-primary">*</span>
            </label>
            <input
              id="contact-name"
              type="text"
              required
              minLength={2}
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Георгий или Анна"
              className="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base placeholder:text-on-surface-variant/50 focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 transition-all"
            />
          </div>

          <div className="flex flex-col gap-1.5">
            <label
              htmlFor="contact-info"
              className="text-sm font-semibold text-on-surface"
            >
              Телефон, WhatsApp или Telegram{" "}
              <span className="text-primary">*</span>
            </label>
            <input
              id="contact-info"
              type="text"
              required
              minLength={5}
              value={contactInfo}
              onChange={(e) => setContactInfo(e.target.value)}
              placeholder="+7 999 123-45-67 или @nickname"
              className="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base placeholder:text-on-surface-variant/50 focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 transition-all"
            />
          </div>
        </div>

        <div className="flex flex-col gap-1.5">
          <label
            htmlFor="contact-tour"
            className="text-sm font-semibold text-on-surface"
          >
            Интересующий тур или направление
          </label>
          <select
            id="contact-tour"
            value={selectedTourId}
            onChange={(e) => setSelectedTourId(e.target.value)}
            className="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 transition-all cursor-pointer"
          >
            <option value="">Индивидуальный подбор маршрута / общий вопрос</option>
            {tours.map((tour) => (
              <option key={tour.id} value={String(tour.id)}>
                {tour.title} ({tour.duration_days}, от {tour.currency}
                {formatPrice(tour.price)} {priceUnit(tour.price_type)})
              </option>
            ))}
          </select>
        </div>

        <div className="flex flex-col gap-2">
          <span className="text-xs font-semibold text-on-surface-variant">
            Как вам удобнее получить ответ?
          </span>
          <div className="flex flex-wrap gap-2.5">
            <button
              type="button"
              aria-pressed={preferredChannel === "whatsapp"}
              onClick={() => setPreferredChannel("whatsapp")}
              className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer ${
                preferredChannel === "whatsapp"
                  ? "bg-secondary-container text-on-secondary-container ring-1 ring-secondary/30"
                  : "bg-surface-container-high text-on-surface-variant hover:text-on-surface"
              }`}
            >
              <WhatsAppIcon className="w-4 h-4" />
              <span>WhatsApp</span>
            </button>

            <button
              type="button"
              aria-pressed={preferredChannel === "telegram"}
              onClick={() => setPreferredChannel("telegram")}
              className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer ${
                preferredChannel === "telegram"
                  ? "bg-[#0088cc]/15 text-[#0088cc] ring-1 ring-[#0088cc]/30"
                  : "bg-surface-container-high text-on-surface-variant hover:text-on-surface"
              }`}
            >
              <TelegramIcon className="w-4 h-4" />
              <span>Telegram</span>
            </button>

            <button
              type="button"
              aria-pressed={preferredChannel === "phone"}
              onClick={() => setPreferredChannel("phone")}
              className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer ${
                preferredChannel === "phone"
                  ? "bg-primary-fixed text-on-primary-fixed-variant ring-1 ring-primary/30"
                  : "bg-surface-container-high text-on-surface-variant hover:text-on-surface"
              }`}
            >
              <PhoneIcon className="w-4 h-4" />
              <span>Телефонный звонок</span>
            </button>
          </div>
        </div>

        <div className="flex flex-col gap-1.5">
          <label
            htmlFor="contact-message"
            className="text-sm font-semibold text-on-surface"
          >
            Ваше сообщение, пожелания или ориентировочные даты
          </label>
          <textarea
            id="contact-message"
            rows={4}
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            placeholder="Например: Планируем поездку вдвоем с 15 по 22 октября. Хотели бы совместить Казбеги, Кахетию и прогулку по Тбилиси..."
            className="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base placeholder:text-on-surface-variant/50 focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 transition-all resize-y"
          />
        </div>

        <div className="flex items-start gap-3 pt-1">
          <input
            id="contact-consent"
            type="checkbox"
            checked={consent}
            onChange={(e) => setConsent(e.target.checked)}
            required
            className="mt-1 w-4 h-4 rounded accent-primary cursor-pointer"
          />
          <label
            htmlFor="contact-consent"
            className="text-xs sm:text-sm text-on-surface-variant cursor-pointer"
          >
            Согласен на{" "}
            <Link
              href="/privacy"
              target="_blank"
              className="text-primary underline hover:text-primary-container"
            >
              обработку персональных данных
            </Link>{" "}
            для связи по поводу поездки. Мы не передаем ваши контакты третьим
            лицам.
          </label>
        </div>

        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
          <button
            type="submit"
            disabled={submitting}
            className="px-8 py-3.5 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container shadow-md transition-all transform hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
          >
            <span>{submitting ? "Отправляем..." : "Отправить сообщение"}</span>
            <ArrowRightIcon className="w-4 h-4" />
          </button>

          <div className="flex items-center gap-2 text-xs text-on-surface-variant">
            <ShieldCheckIcon className="w-4 h-4 text-secondary shrink-0" />
            <span>Без спама и навязчивых предложений</span>
          </div>
        </div>

        {feedback && (
          <div
            role="status"
            className={
              feedback.ok
                ? "p-4 rounded-xl bg-secondary-container text-on-secondary-container text-sm font-semibold flex items-start gap-3"
                : "p-4 rounded-xl bg-error-container text-on-error-container text-sm font-semibold"
            }
          >
            {feedback.ok && (
              <CheckCircleIcon className="w-5 h-5 shrink-0 mt-0.5" />
            )}
            <span>{feedback.text}</span>
          </div>
        )}
      </form>
    </div>
  );
}
