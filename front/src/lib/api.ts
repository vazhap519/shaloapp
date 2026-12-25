import http from "node:http";
import https from "node:https";
import { cache } from "react";
import { SERVER_API_URL } from "@/lib/env";
import { FALLBACK_SETTINGS } from "@/lib/fallback-data";
import type {
  ApiCollectionResponse,
  ApiSingleResponse,
  BlogPost,
  BlogPostListItem,
  Faq,
  Review,
  SiteSettings,
  Tour,
  TourListItem,
  Video,
} from "@/types/api";

interface HttpRequestResult<T> {
  data: T | null;
  retryable: boolean;
  notFound?: boolean;
}

function singleHttpRequest<T>(endpoint: string): Promise<HttpRequestResult<T>> {
  return new Promise((resolve) => {
    let settled = false;
    const finish = (result: HttpRequestResult<T>) => {
      if (!settled) {
        settled = true;
        resolve(result);
      }
    };

    try {
      const targetUrl = new URL(`${SERVER_API_URL}${endpoint}`);
      const transport = targetUrl.protocol === "https:" ? https : http;

      const req = transport.request(
        targetUrl,
        {
          method: "GET",
          headers: {
            Accept: "application/json",
          },
          timeout: 15000,
        },
        (res) => {
          const status = res.statusCode ?? 0;
          if (status === 404) {
            res.resume();
            finish({ data: null, retryable: false, notFound: true });
            return;
          }
          if (status >= 500 || status === 429) {
            res.resume();
            finish({ data: null, retryable: true });
            return;
          }
          if (status < 200 || status >= 300) {
            res.resume();
            finish({ data: null, retryable: false });
            return;
          }

          let raw = "";
          res.setEncoding("utf8");
          res.on("data", (chunk: string) => {
            raw += chunk;
          });
          res.on("end", () => {
            try {
              finish({ data: JSON.parse(raw) as T, retryable: false });
            } catch {
              finish({ data: null, retryable: false });
            }
          });
          res.on("error", () => finish({ data: null, retryable: true }));
        }
      );

      req.on("timeout", () => {
        req.destroy();
        finish({ data: null, retryable: true });
      });

      req.on("error", (err: NodeJS.ErrnoException) => {
        const retryable =
          err.code === "ECONNRESET" ||
          err.code === "EPIPE" ||
          err.code === "ETIMEDOUT" ||
          err.code === "ECONNABORTED";
        finish({ data: null, retryable });
      });

      req.end();
    } catch {
      finish({ data: null, retryable: false });
    }
  });
}

const buildPhaseCache = new Map<string, Promise<unknown>>();
const inFlightRequests = new Map<string, Promise<unknown>>();
const runtimeStaleCache = new Map<string, { data: unknown; fetchedAt: number }>();
const RUNTIME_FRESH_TTL_MS = 15_000;

async function executeFetchJson<T>(endpoint: string): Promise<HttpRequestResult<T>> {
  const maxAttempts = 3;
  for (let attempt = 0; attempt < maxAttempts; attempt++) {
    const result = await singleHttpRequest<T>(endpoint);
    if (result.data !== null || !result.retryable || attempt === maxAttempts - 1) {
      return result;
    }
    await new Promise((r) => setTimeout(r, 80 * (attempt + 1)));
  }

  return { data: null, retryable: false };
}

async function serverFetchJson<T>(endpoint: string): Promise<T | null> {
  if (process.env.NEXT_PHASE === "phase-production-build") {
    const existing = buildPhaseCache.get(endpoint);
    if (existing) {
      return (await existing) as T | null;
    }
    const pending = executeFetchJson<T>(endpoint).then((res) => res.data);
    buildPhaseCache.set(endpoint, pending);
    return pending;
  }

  const cached = runtimeStaleCache.get(endpoint);
  // A freshly invalidated page must not reuse settings from before a media save.
  if (endpoint !== "/settings" && cached && Date.now() - cached.fetchedAt < RUNTIME_FRESH_TTL_MS) {
    return cached.data as T;
  }

  const existingInFlight = inFlightRequests.get(endpoint);
  if (existingInFlight) {
    return (await existingInFlight) as T | null;
  }

  const pending = (async (): Promise<T | null> => {
    try {
      const result = await executeFetchJson<T>(endpoint);
      if (result.data !== null) {
        runtimeStaleCache.set(endpoint, { data: result.data, fetchedAt: Date.now() });
        return result.data;
      }
      if (result.notFound) {
        runtimeStaleCache.delete(endpoint);
        return null;
      }
      const fallbackCached = runtimeStaleCache.get(endpoint);
      if (fallbackCached) {
        return fallbackCached.data as T;
      }
      return null;
    } finally {
      inFlightRequests.delete(endpoint);
    }
  })();

  inFlightRequests.set(endpoint, pending);
  return pending;
}

export const getTours = cache(async (category?: string): Promise<TourListItem[]> => {
  const query =
    category && category !== "all"
      ? `?category=${encodeURIComponent(category)}`
      : "";
  const payload = await serverFetchJson<ApiCollectionResponse<TourListItem>>(
    `/tours${query}`
  );

  return payload?.data ?? [];
});

type FooterTour = Pick<TourListItem, "id" | "slug" | "title">;

export const getFooterTours = cache(async (): Promise<FooterTour[]> => {
  const payload = await serverFetchJson<ApiCollectionResponse<FooterTour>>("/tours?view=footer");
  return payload?.data.slice(0, 4) ?? [];
});

export const getTourBySlug = cache(
  async (slug: string): Promise<Tour | null> => {
    const payload = await serverFetchJson<ApiSingleResponse<Tour>>(
      `/tours/${encodeURIComponent(slug)}`
    );

    return payload?.data ?? null;
  }
);

export const getSettings = cache(async (): Promise<SiteSettings> => {
  const payload =
    await serverFetchJson<ApiSingleResponse<SiteSettings>>("/settings");

  return payload?.data ?? FALLBACK_SETTINGS;
});

export const getReviews = cache(
  async (tourId?: number): Promise<Review[]> => {
    const query =
      tourId !== undefined
        ? `?tour_id=${encodeURIComponent(String(tourId))}`
        : "";
    const payload = await serverFetchJson<ApiCollectionResponse<Review>>(
      `/reviews${query}`
    );

    return payload?.data ?? [];
  }
);

const getFaqsCached = cache(async (qs: string): Promise<Faq[]> => {
  const payload = await serverFetchJson<ApiCollectionResponse<Faq>>(
    `/faqs${qs ? `?${qs}` : ""}`
  );

  return payload?.data ?? [];
});

export async function getFaqs(options?: {
  page?: string;
  tourId?: number;
}): Promise<Faq[]> {
  const params = new URLSearchParams();
  if (options?.page) {
    params.set("page", options.page);
  }
  if (options?.tourId !== undefined) {
    params.set("tour_id", String(options.tourId));
  }
  return getFaqsCached(params.toString());
}

export const getVideos = cache(async (tourId?: number): Promise<Video[]> => {
  const query =
    tourId !== undefined
      ? `?tour_id=${encodeURIComponent(String(tourId))}`
      : "";
  const payload = await serverFetchJson<ApiCollectionResponse<Video>>(
    `/videos${query}`
  );

  return payload?.data ?? [];
});

export const getPosts = cache(async (category?: string): Promise<BlogPostListItem[]> => {
  const query =
    category && category !== "all"
      ? `?category=${encodeURIComponent(category)}`
      : "";
  const payload = await serverFetchJson<ApiCollectionResponse<BlogPostListItem>>(
    `/posts${query}`
  );

  return payload?.data ?? [];
});

export const getPostBySlug = cache(
  async (slug: string): Promise<BlogPost | null> => {
    const payload = await serverFetchJson<ApiSingleResponse<BlogPost>>(
      `/posts/${encodeURIComponent(slug)}`
    );

    return payload?.data ?? null;
  }
);
