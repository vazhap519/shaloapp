"use client";

import { useEffect, useRef, useState, type ReactNode } from "react";
import { ArrowRightIcon, CloseIcon } from "@/components/Icons";

type Photo = { src: string; alt?: string; caption?: string };
type Props = {
  photos: Photo[];
  title: string;
  mode: "about" | "tour" | "contacts";
  children?: ReactNode;
};

function tileSize(index: number, total: number) {
  const left = total - index;
  const mobile = left === 1 && index % 2 === 0 ? "col-span-2" : "col-span-1";
  // Balance the last row instead of leaving a single thumbnail on its own.
  const desktop =
    total === 1
      ? "md:col-span-12"
      : (total % 3 === 1 && left <= 4) || (total % 3 === 2 && left <= 2)
        ? "md:col-span-6"
        : "md:col-span-4";
  return mobile + " " + desktop;
}

export function PhotoGallery({ photos, title, mode, children }: Props) {
  const dialog = useRef<HTMLDialogElement>(null);
  const touch = useRef<{ x: number; y: number } | null>(null);
  const [index, setIndex] = useState<number | null>(null);
  const current = index === null ? undefined : photos[index];
  const count = photos.length;
  const open = !!current;
  useEffect(() => {
    if (!open) return;
    const el = dialog.current!;
    const previous = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    el.showModal();
    return () => {
      el.close();
      document.body.style.overflow = previous;
    };
  }, [open]);

  function move(delta: number) {
    setIndex((i) => (i === null ? null : (i + delta + count) % count));
  }
  function alt(i: number) {
    return photos[i].alt || photos[i].caption || title + " — фото " + (i + 1);
  }

  function tile(i: number, classes: string) {
    const photo = photos[i];
    return (
      <button
        key={i}
        type="button"
        aria-label={"Увеличить: " + alt(i)}
        onClick={() => setIndex(i)}
        className={
          "group relative overflow-hidden rounded-2xl bg-surface-container shadow-card cursor-zoom-in text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary " +
          classes
        }
      >
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={photo.src}
          alt={alt(i)}
          loading={mode === "tour" && !i ? "eager" : "lazy"}
          decoding="async"
          className="absolute inset-0 w-full h-full object-cover motion-safe:transition-transform duration-500 group-hover:scale-105"
        />
        {((i === 0 && mode === "tour") || photo.caption) && (
          <span className="absolute inset-x-0 bottom-0 pt-12 p-4 sm:p-6 bg-gradient-to-t from-black/80 to-transparent text-white font-display font-semibold text-sm sm:text-lg">
            {photo.caption || title}
          </span>
        )}
        <span
          aria-hidden="true"
          className="absolute right-3 top-3 p-2 rounded-full bg-black/45 text-white transition-colors group-hover:bg-primary"
        >
          <svg
            width="16"
            height="16"
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
          >
            <path d="M3 8V3h5m4 0h5v5M3 12v5h5m4 0h5v-5" />
          </svg>
        </span>
      </button>
    );
  }
  if (!count) return children ?? null;
  const about = mode === "about";
  const mosaic = mode === "tour" && count >= 5;
  const start = about ? 1 : mosaic ? 5 : 0;
  return (
    <>
      <section
        aria-label={mode === "tour" ? "Фотогалерея тура" : "Фотогалерея"}
        className="w-full min-w-0"
      >
        {about && (
          <div className="grid gap-6 lg:grid-cols-2 lg:gap-12 items-stretch">
            {children}
            {tile(0, "w-full min-h-64 sm:min-h-96 lg:min-h-[420px]")}
          </div>
        )}
        {mosaic && (
          <div className="grid grid-cols-2 md:grid-cols-4 gap-3 auto-rows-[130px] sm:auto-rows-[210px] lg:auto-rows-[235px]">
            {tile(0, "col-span-2 row-span-2")}
            {[1, 2, 3, 4].map((i) => tile(i, ""))}
          </div>
        )}
        {count > start && (
          <div
            className={
              "grid grid-cols-2 md:grid-cols-12 gap-3 sm:gap-4 auto-rows-[150px] sm:auto-rows-[230px] lg:auto-rows-[280px] " +
              (start ? "mt-4" : "")
            }
          >
            {photos.map((_, i) =>
              i < start
                ? null
                : tile(
                    i,
                    tileSize(i - start, count - start) +
                      (count - start === 1 ? " row-span-2" : ""),
                  ),
            )}
          </div>
        )}
      </section>
      <dialog
        ref={dialog}
        aria-label="Просмотр фотографии"
        onCancel={() => setIndex(null)}
        onKeyDown={(e) => {
          if (e.key === "ArrowRight") move(1);
          if (e.key === "ArrowLeft") move(-1);
        }}
        onClick={(e) => {
          if (e.target === e.currentTarget) setIndex(null);
        }}
        className="m-auto w-full h-full max-h-none max-w-none bg-transparent backdrop:bg-black/95 text-white open:flex flex-col justify-center items-center gap-3 p-4"
      >
        {current && (
          <>
            <div className="flex items-center justify-between gap-3 w-full max-w-6xl">
              <span className="line-clamp-2 text-sm sm:text-base">
                {current.caption || title}
              </span>
              <button
                type="button"
                aria-label="Закрыть галерею"
                onClick={() => setIndex(null)}
                className="shrink-0 grid place-items-center size-11 rounded-full bg-white/15 hover:bg-white/25 cursor-pointer"
              >
                <CloseIcon className="size-5" />
              </button>
            </div>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              key={index}
              src={current.src}
              alt={alt(index!)}
              className="min-h-0 max-h-[76dvh] max-w-full rounded-xl object-contain"
              onTouchStart={(e) => {
                const t = e.touches[0];
                touch.current =
                  e.touches.length === 1
                    ? { x: t.clientX, y: t.clientY }
                    : null;
              }}
              onTouchEnd={(e) => {
                const p = touch.current;
                touch.current = null;
                if (!p) return;
                const t = e.changedTouches[0];
                const dx = t.clientX - p.x;
                if (
                  Math.abs(dx) > 48 &&
                  Math.abs(dx) > Math.abs(t.clientY - p.y)
                )
                  move(dx < 0 ? 1 : -1);
              }}
            />
            {count > 1 && (
              <div className="flex gap-5 items-center">
                <button
                  type="button"
                  aria-label="Назад"
                  className="size-11 grid place-items-center rounded-full bg-white/15 hover:bg-white/25 cursor-pointer"
                  onClick={() => move(-1)}
                >
                  <ArrowRightIcon className="size-5 rotate-180" />
                </button>
                <span className="text-sm tabular-nums" aria-live="polite">
                  {index! + 1} / {count}
                </span>
                <button
                  type="button"
                  aria-label="Вперед"
                  className="size-11 grid place-items-center rounded-full bg-white/15 hover:bg-white/25 cursor-pointer"
                  onClick={() => move(1)}
                >
                  <ArrowRightIcon className="size-5" />
                </button>
              </div>
            )}
          </>
        )}
      </dialog>
    </>
  );
}
