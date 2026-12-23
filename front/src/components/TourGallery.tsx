"use client";

import { useEffect, useState } from "react";
import { CloseIcon } from "@/components/Icons";

interface TourGalleryProps {
  title: string;
  imageAlt?: string;
  mainImage: string | null;
  gallery: string[];
}

export function TourGallery({
  title,
  imageAlt,
  mainImage,
  gallery,
}: TourGalleryProps) {
  const images = Array.from(
    new Set([mainImage, ...gallery].filter((src): src is string => Boolean(src)))
  );
  const [lightboxIndex, setLightboxIndex] = useState<number | null>(null);

  useEffect(() => {
    if (lightboxIndex === null) return;
    function navigate(event: KeyboardEvent) {
      if (event.key === "Escape") setLightboxIndex(null);
      if (event.key === "ArrowRight" || event.key === "ArrowLeft") {
        const delta = event.key === "ArrowRight" ? 1 : -1;
        setLightboxIndex(i => i === null ? null : (i + delta + images.length) % images.length);
      }
    }
    window.addEventListener("keydown", navigate);
    return () => window.removeEventListener("keydown", navigate);
  }, [lightboxIndex, images.length]);

  if (images.length === 0) {
    return null;
  }

  const visibleImages = images.slice(0, 5);
  const remainingCount = images.length - visibleImages.length;

  return (
    <>
      <section
        aria-label="Фотогалерея тура"
        className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pb-14"
      >
        <div
          className={
            visibleImages.length === 1
              ? "grid grid-cols-1 gap-3 h-[340px] sm:h-[460px]"
              : "grid grid-cols-1 md:grid-cols-4 md:grid-rows-2 gap-3 md:h-[500px]"
          }
        >
          {visibleImages.map((src, index) => {
            const isHero = index === 0 && visibleImages.length > 1;
            const isLastWithMore =
              index === visibleImages.length - 1 && remainingCount > 0;

            return (
              <button
                key={`${src}-${index}`}
                type="button"
                onClick={() => setLightboxIndex(index)}
                className={`${
                  isHero
                    ? "md:col-span-2 md:row-span-2 h-72 md:h-full"
                    : "h-48 md:h-full"
                } relative group overflow-hidden rounded-2xl shadow-sm bg-surface-container text-left cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary`}
              >
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img loading="lazy" decoding="async"
                  src={src}
                  alt={
                    index === 0
                      ? imageAlt || title
                      : `${imageAlt || title} — фото ${index + 1}`
                  }
                  className="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-700 ease-out"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-inverse-surface/55 via-transparent to-transparent opacity-80 group-hover:opacity-60 transition-opacity" />

                {isHero && (
                  <div className="absolute bottom-5 left-5 right-5 flex flex-col gap-1.5">
                    <span className="px-3 py-1 bg-surface-container-lowest/90 backdrop-blur-md rounded-full text-on-surface text-xs font-semibold w-fit">
                      Главная панорама
                    </span>
                    <span className="font-display text-lg sm:text-xl font-semibold text-surface-bright line-clamp-1">
                      {title}
                    </span>
                  </div>
                )}

                {isLastWithMore && (
                  <div className="absolute inset-0 bg-inverse-surface/55 flex items-center justify-center">
                    <span className="px-4 py-2 rounded-full bg-surface-container-lowest/95 text-on-surface font-display text-base font-bold">
                      +{remainingCount} фото
                    </span>
                  </div>
                )}
              </button>
            );
          })}
        </div>
      </section>

      {lightboxIndex !== null && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label="Просмотр фотографии"
          className="fixed inset-0 z-50 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 sm:p-8"
          onClick={() => setLightboxIndex(null)}
        >
          <div
            className="relative max-w-5xl w-full flex flex-col items-center gap-4"
            onClick={(e) => e.stopPropagation()}
          >
            <button
              type="button"
              onClick={() => setLightboxIndex(null)}
              aria-label="Закрыть галерею"
              className="self-end w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors cursor-pointer"
            >
              <CloseIcon className="w-5 h-5" />
            </button>

            <div className="w-full max-h-[75vh] overflow-hidden rounded-2xl bg-black flex items-center justify-center">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={images[lightboxIndex]}
                alt={`${title} — фото ${lightboxIndex + 1}`}
                className="max-h-[75vh] w-auto object-contain"
              />
            </div>

            {images.length > 1 && (
              <div className="flex items-center gap-3">
                <button
                  type="button"
                  onClick={() =>
                    setLightboxIndex((prev) =>
                      prev === null
                        ? 0
                        : (prev - 1 + images.length) % images.length
                    )
                  }
                  className="px-4 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-sm font-medium cursor-pointer"
                >
                  Назад
                </button>
                <span className="text-white/80 text-sm">
                  {lightboxIndex + 1} / {images.length}
                </span>
                <button
                  type="button"
                  onClick={() =>
                    setLightboxIndex((prev) =>
                      prev === null ? 0 : (prev + 1) % images.length
                    )
                  }
                  className="px-4 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-sm font-medium cursor-pointer"
                >
                  Вперед
                </button>
              </div>
            )}
          </div>
        </div>
      )}
    </>
  );
}
