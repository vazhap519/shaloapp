import { PUBLIC_API_URL } from "@/lib/env";
import type {
  InquiryPayload,
  InquiryResponse,
  ValidationErrorResponse,
} from "@/types/api";

export interface SubmitInquiryResult {
  ok: boolean;
  message: string;
  fieldErrors?: Record<string, string[]>;
}

export async function submitInquiry(
  payload: InquiryPayload
): Promise<SubmitInquiryResult> {
  try {
    const response = await fetch(`${PUBLIC_API_URL}/inquiries`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(payload),
    });

    if (response.ok) {
      const data = (await response.json()) as InquiryResponse;
      return {
        ok: true,
        message:
          data.message ||
          "Спасибо! Ваша заявка отправлена. Мы свяжемся с вами в ближайшее время.",
      };
    }

    const errorBody = (await response
      .json()
      .catch(() => ({}))) as ValidationErrorResponse;

    const firstFieldMessage = errorBody.errors
      ? Object.values(errorBody.errors)[0]?.[0]
      : undefined;

    return {
      ok: false,
      message:
        firstFieldMessage ||
        errorBody.message ||
        "Не удалось отправить заявку. Проверьте заполненные поля.",
      fieldErrors: errorBody.errors,
    };
  } catch {
    return {
      ok: false,
      message:
        "Ошибка соединения с сервером. Попробуйте еще раз или напишите нам в WhatsApp / Telegram.",
    };
  }
}
