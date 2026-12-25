import type { MessengerSettings } from "@/types/api";

export function getTourInquiryText(tourTitle?: string | null): string {
  if (tourTitle && tourTitle.trim().length > 0) {
    return `Здравствуйте! Меня интересует тур: ${tourTitle.trim()}`;
  }
  return "Здравствуйте! Подскажите, пожалуйста, по турам в Грузии.";
}

export function buildWhatsAppUrl(
  messengers: MessengerSettings,
  tourTitle?: string | null,
  message?: string
): string {
  const digits = messengers.whatsapp_number.replace(/\D/g, "");
  const baseUrl = digits
    ? `https://wa.me/${digits}`
    : messengers.whatsapp_url || "https://wa.me/995557994909";

  if (!tourTitle || tourTitle.trim().length === 0) {
    return baseUrl;
  }

  const text = message || getTourInquiryText(tourTitle);
  const separator = baseUrl.includes("?") ? "&" : "?";
  return `${baseUrl}${separator}text=${encodeURIComponent(text)}`;
}

export function buildTelegramUrl(
  messengers: MessengerSettings,
  tourTitle?: string | null,
  tourId?: number | null
): string {
  const cleanUsername = (messengers.telegram_username || "").replace(/^@/, "").trim();
  const baseUrl = cleanUsername && cleanUsername !== "geotours_ge"
    ? `https://t.me/${cleanUsername}`
    : messengers.telegram_url;
  if (!baseUrl || baseUrl === "https://t.me/geotours_ge") return "";

  const isBotUsername = cleanUsername.length > 0 && /bot$/i.test(cleanUsername);

  if (messengers.telegram_bot_enabled && isBotUsername && tourId !== undefined && tourId !== null) {
    const separator = baseUrl.includes("?") ? "&" : "?";
    return `${baseUrl}${separator}start=tour_${tourId}`;
  }

  if (!tourTitle || tourTitle.trim().length === 0) {
    return baseUrl;
  }

  const text = getTourInquiryText(tourTitle);
  const separator = baseUrl.includes("?") ? "&" : "?";
  return `${baseUrl}${separator}text=${encodeURIComponent(text)}`;
}
