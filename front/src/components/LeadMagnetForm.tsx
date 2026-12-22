"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";
import { ArrowRightIcon, CheckCircleIcon } from "@/components/Icons";
import { trackLeadConversion } from "@/lib/analytics";
import { submitInquiry } from "@/lib/client-api";

export function LeadMagnetForm() {
  const [name, setName] = useState("");
  const [contactInfo, setContactInfo] = useState("");
  const [wishes, setWishes] = useState("");
  const [website, setWebsite] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [statusMessage, setStatusMessage] = useState<string | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const trimmedName = name.trim();
    const trimmedContact = contactInfo.trim();

    if (trimmedName.length < 2) {
      setIsSuccess(false);
      setStatusMessage("Имя должно содержать минимум 2 символа.");
      return;
    }

    if (trimmedContact.length < 5) {
      setIsSuccess(false);
      setStatusMessage("Укажите корректный телефон, WhatsApp или @username (минимум 5 символов).");
      return;
    }

    setSubmitting(true);
    setStatusMessage(null);

    const result = await submitInquiry({
      name: trimmedName,
      contact_info: trimmedContact,
      message: wishes.trim() || "Запрос на индивидуальный подбор маршрута по Грузии",
      website: website || undefined,
    });

    setSubmitting(false);
    setIsSuccess(result.ok);
    setStatusMessage(result.message);

    if (result.ok) {
      trackLeadConversion("lead_magnet");
      setName("");
      setContactInfo("");
      setWishes("");
    }
  }

  return (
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
          htmlFor="lead-name"
          className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant"
        >
          Ваше имя
        </label>
        <input
          id="lead-name"
          type="text"
          required
          minLength={2}
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder="Например, Михаил"
          className="px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 outline-none transition-all"
        />
      </div>

      <div className="flex flex-col gap-1.5">
        <label
          htmlFor="lead-contact"
          className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant"
        >
          Телефон / WhatsApp / Telegram
        </label>
        <input
          id="lead-contact"
          type="text"
          required
          minLength={5}
          value={contactInfo}
          onChange={(e) => setContactInfo(e.target.value)}
          placeholder="+7 (999) 000-00-00 или @username"
          className="px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 outline-none transition-all"
        />
      </div>

      <div className="flex flex-col gap-1.5">
        <label
          htmlFor="lead-wishes"
          className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant"
        >
          Желаемые даты или формат
        </label>
        <input
          id="lead-wishes"
          type="text"
          value={wishes}
          onChange={(e) => setWishes(e.target.value)}
          placeholder="3-5 дней, семья, горы и винодельни"
          className="px-4 py-3 rounded-xl bg-surface-container-low text-on-surface text-base focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/25 outline-none transition-all"
        />
      </div>

      <button
        type="submit"
        disabled={submitting}
        className="mt-2 w-full py-3.5 rounded-xl bg-primary text-on-primary font-display text-base font-semibold hover:bg-primary-container shadow-md transition-all flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
      >
        <span>{submitting ? "Отправляем..." : "Получить программу"}</span>
        <ArrowRightIcon className="w-5 h-5" />
      </button>

      {statusMessage && (
        <div
          role="status"
          className={
            isSuccess
              ? "p-3.5 rounded-xl bg-secondary-container text-on-secondary-container text-sm font-medium flex items-start gap-2"
              : "p-3.5 rounded-xl bg-error-container text-on-error-container text-sm font-medium"
          }
        >
          {isSuccess && <CheckCircleIcon className="w-5 h-5 shrink-0 mt-0.5" />}
          <span>{statusMessage}</span>
        </div>
      )}

      <p className="text-xs text-on-surface-variant text-center">
        Нажимая кнопку, вы соглашаетесь на{" "}
        <Link
          href="/privacy"
          className="text-primary underline hover:text-primary-container"
        >
          обработку персональных данных
        </Link>
      </p>
    </form>
  );
}
