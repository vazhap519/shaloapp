"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { CloseIcon, PlayIcon } from "@/components/Icons";
import { getEmbedVideoUrl } from "@/lib/video";
import type { Video } from "@/types/api";

interface VideoSectionProps {
  videos: Video[];
  mode?: "home" | "archive" | "tour";
}

export function VideoSection({ videos, mode = "home" }: VideoSectionProps) {
  const tour = mode === "tour";
  const Heading = mode === "archive" ? "h1" : "h2";
  const [activeVideo, setActiveVideo] = useState<Video | null>(null);

  useEffect(() => {
    if (!activeVideo) {
      return;
    }

    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === "Escape") {
        setActiveVideo(null);
      }
    }

    window.addEventListener("keydown", handleKeyDown);
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", handleKeyDown);
    };
  }, [activeVideo]);

  if (videos.length === 0) {
    return null;
  }

  const embedUrl = activeVideo ? getEmbedVideoUrl(activeVideo.video_url) : null;
  const youtube =
    embedUrl?.startsWith("https://www.youtube.com/embed/") &&
    !activeVideo?.video_file_url;
  const iframeSrc = embedUrl
    ? `${embedUrl}${embedUrl.includes("?") ? "&" : "?"}autoplay=1&rel=0&modestbranding=1`
    : null;

  return (
    <>
      <section
        id="videos"
        className={
          tour
            ? "w-full min-w-0"
            : "w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16 lg:py-20"
        }
      >
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
          <div>
            <div className="inline-flex items-center gap-2 text-primary text-[11px] font-bold uppercase tracking-[0.08em] mb-2">
              <span className="w-2.5 h-2.5 rounded-full bg-primary" />
              <span>Живые кадры из Грузии</span>
            </div>
            <Heading className="font-display text-3xl sm:text-[40px] font-bold leading-tight tracking-[-0.02em] text-on-surface">
              {tour ? "Видео об этом туре" : "Видео из наших путешествий"}
            </Heading>
            {!tour && (
              <p className="text-base text-on-surface-variant mt-2 max-w-xl">
                Почувствуйте атмосферу горных перевалов, семейных виноделен и
                утренних рассветов Казбека еще до вылета.
              </p>
            )}
          </div>
          {mode === "home" && (
            <Link
              href="/videos"
              className="font-semibold text-primary hover:underline"
            >
              Все видео →
            </Link>
          )}
        </div>

        <div
          className={
            tour ? "grid gap-5" : "grid grid-cols-1 md:grid-cols-3 gap-6"
          }
        >
          {(mode === "home" ? videos.slice(0, 3) : videos).map((video) => {
            const embed = getEmbedVideoUrl(video.video_url);
            const thumbnail =
              video.thumbnail ||
              (!video.video_file_url &&
              embed?.startsWith("https://www.youtube.com/embed/")
                ? `https://i.ytimg.com/vi/${embed.split("/").pop()}/hqdefault.jpg`
                : null);
            return (
              <article
                key={video.id}
                className="group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-card hover:shadow-card-hover transition-all duration-300 flex flex-col"
              >
                <button
                  type="button"
                  onClick={() => setActiveVideo(video)}
                  aria-label={`Смотреть видео: ${video.title}`}
                  className="relative aspect-video w-full overflow-hidden bg-[#171c23] text-left cursor-pointer focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
                >
                  {thumbnail ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={thumbnail}
                      onError={(event) => {
                        event.currentTarget.hidden = true;
                      }}
                      alt={video.title}
                      loading="lazy"
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 opacity-90"
                    />
                  ) : (
                    <div className="w-full h-full bg-gradient-to-br from-primary/40 to-secondary/40" />
                  )}

                  <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent" />

                  <div className="absolute inset-0 flex items-center justify-center">
                    <span className="w-14 h-14 rounded-full bg-surface-container-lowest/95 text-primary shadow-floating flex items-center justify-center group-hover:scale-110 transition-transform">
                      <PlayIcon className="w-6 h-6 ml-0.5" />
                    </span>
                  </div>

                  {video.duration_label && (
                    <span className="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-black/75 backdrop-blur-sm text-white text-[11px] font-bold">
                      {video.duration_label}
                    </span>
                  )}
                </button>

                <div className="p-5 flex flex-col flex-1 justify-between gap-3">
                  <div className="flex flex-col gap-1.5">
                    <h3 className="font-display text-lg font-semibold text-on-surface leading-snug">
                      {video.title}
                    </h3>
                    {video.description && (
                      <p className="text-sm text-on-surface-variant line-clamp-2 leading-relaxed">
                        {video.description}
                      </p>
                    )}
                  </div>

                  {!tour && video.tour_slug && video.tour_title && (
                    <Link
                      href={`/tours/${video.tour_slug}`}
                      className="text-xs font-semibold text-primary hover:underline pt-1 w-fit"
                    >
                      Тур: {video.tour_title} →
                    </Link>
                  )}
                </div>
              </article>
            );
          })}
        </div>
      </section>

      {activeVideo && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={activeVideo.title}
          onClick={() => setActiveVideo(null)}
          className="fixed inset-0 z-[100] bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 sm:p-8"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-4xl flex flex-col gap-3"
          >
            <div className="flex items-center justify-between gap-4 text-white">
              <h3 className="font-display text-lg sm:text-xl font-semibold line-clamp-1">
                {activeVideo.title}
              </h3>
              <button
                type="button"
                onClick={() => setActiveVideo(null)}
                aria-label="Закрыть видео"
                className="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer"
              >
                <CloseIcon className="w-5 h-5" />
              </button>
            </div>

            <div className="relative w-full aspect-video rounded-2xl overflow-hidden bg-black shadow-floating">
              {activeVideo.video_file_url ? (
                <video
                  src={activeVideo.video_file_url}
                  poster={activeVideo.thumbnail ?? undefined}
                  controls
                  autoPlay
                  playsInline
                  className="absolute inset-0 w-full h-full object-contain border-0"
                />
              ) : iframeSrc ? (
                <iframe
                  src={iframeSrc}
                  referrerPolicy="strict-origin-when-cross-origin"
                  title={activeVideo.title}
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                  allowFullScreen
                  className="absolute inset-0 w-full h-full border-0"
                />
              ) : activeVideo.video_url ? (
                <video
                  src={activeVideo.video_url}
                  poster={activeVideo.thumbnail ?? undefined}
                  controls
                  autoPlay
                  playsInline
                  className="absolute inset-0 w-full h-full object-contain border-0"
                />
              ) : null}
            </div>
            {youtube && (
              <a
                href={`https://www.youtube.com/watch?v=${embedUrl?.split("/").pop()}`}
                target="_blank"
                rel="noopener noreferrer"
                className="self-end text-sm font-semibold text-white underline"
              >
                Открыть на YouTube ↗
              </a>
            )}
          </div>
        </div>
      )}
    </>
  );
}
