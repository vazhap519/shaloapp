"use client";

declare global {
  interface Window {
    gtag?: (
      command: "event" | "config" | "js",
      targetOrName: string | Date,
      params?: Record<string, string | number | boolean | undefined>
    ) => void;
    ym?: (
      counterId: number,
      action: "reachGoal" | "init" | "hit",
      goalOrUrl: string,
      params?: Record<string, string | number | boolean | undefined>
    ) => void;
    __GEOTOURS_YM_ID?: number;
  }
}

export type LeadSource = "booking" | "contact" | "lead_magnet";
export type MessengerChannel = "whatsapp" | "telegram";

export function trackLeadConversion(source: LeadSource, label?: string): void {
  if (typeof window === "undefined") {
    return;
  }

  if (typeof window.gtag === "function") {
    window.gtag("event", "generate_lead", {
      event_category: source,
      event_label: label,
      currency: "GEL",
    });
  }

  const ymId = window.__GEOTOURS_YM_ID;
  if (typeof window.ym === "function" && typeof ymId === "number" && ymId > 0) {
    window.ym(ymId, "reachGoal", `lead_${source}`, label ? { label } : undefined);
  }
}

export function trackMessengerClick(
  channel: MessengerChannel,
  context?: string
): void {
  if (typeof window === "undefined") {
    return;
  }

  if (typeof window.gtag === "function") {
    window.gtag("event", "contact_messenger", {
      method: channel,
      event_label: context,
    });
  }

  const ymId = window.__GEOTOURS_YM_ID;
  if (typeof window.ym === "function" && typeof ymId === "number" && ymId > 0) {
    window.ym(
      ymId,
      "reachGoal",
      `click_${channel}`,
      context ? { context } : undefined
    );
  }
}
