"use client";
import Link from "next/link";
import { TourCard } from "@/components/TourCard";
import { ClearHistory, useTourIds } from "@/components/TourLibrary";
import type { TourListItem } from "@/types/api";
export function SavedTours({ tours }: { tours: TourListItem[] }) {
  const favorites = useTourIds("favorites");
  const recent = useTourIds("recent");
  const lookup = new Map(tours.map((t) => [t.id, t]));
  return (
    <>
      {[favorites, recent].map((list, i) => {
        const items = list?.flatMap((id) => lookup.get(id) ?? []);
        return (
          <section key={i} className="mt-10">
            <div className="flex flex-wrap justify-between items-center gap-2 mb-5">
              <h2 className="text-2xl font-display font-bold">
                {i ? "Недавно просмотренные" : "Избранные туры"}
              </h2>
              {i === 1 && !!list?.length && <ClearHistory />}
            </div>
            {!items ? (
              <p>Загрузка…</p>
            ) : items.length ? (
              <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                {items.map((t) => (
                  <TourCard tour={t} key={t.id} />
                ))}
              </div>
            ) : (
              <div className="rounded-2xl p-6 bg-surface-container-low">
                <p>
                  {i
                    ? "Здесь появятся последние 12 просмотренных туров."
                    : "Нажмите на сердечко на карточке тура, чтобы сохранить его здесь."}
                </p>
                <Link
                  href="/#tours"
                  className="mt-3 inline-block text-primary font-semibold"
                >
                  Выбрать тур →
                </Link>
              </div>
            )}
          </section>
        );
      })}
    </>
  );
}
