"use client";
import Link from "next/link";
import { useEffect, useSyncExternalStore } from "react";

type List = "favorites" | "recent";
const key = (list: List) => "shalo:" + list;
const memory = new Map<string, string>();
function read(list: List) {
  const name = key(list);
  if (memory.has(name)) return memory.get(name)!;
  try {
    return localStorage.getItem(name) ?? "[]";
  } catch {
    return "[]";
  }
}
function ids(raw: string): number[] {
  try {
    const arr = JSON.parse(raw);
    if (Array.isArray(arr))
      return [...new Set<number>(arr.filter(Number.isSafeInteger))];
  } catch {}
  return [];
}
function subscribe(fn: () => void) {
  window.addEventListener("storage", fn);
  window.addEventListener("shalo:library", fn);
  return () => {
    window.removeEventListener("storage", fn);
    window.removeEventListener("shalo:library", fn);
  };
}
export function useTourIds(list: List) {
  const raw = useSyncExternalStore(
    subscribe,
    () => read(list),
    () => null,
  );
  return raw === null ? null : ids(raw);
}
function save(list: List, items: number[]) {
  const name = key(list),
    value = JSON.stringify(items);
  try {
    localStorage.setItem(name, value);
    memory.delete(name);
  } catch {
    memory.set(name, value);
  }
  window.dispatchEvent(new Event("shalo:library"));
}
export function RememberTour({ id }: { id: number }) {
  useEffect(() => {
    const previous = ids(read("recent"));
    if (previous[0] !== id)
      save("recent", [id, ...previous.filter((i) => i !== id)].slice(0, 12));
  }, [id]);
  return null;
}
function Heart({ filled }: { filled: boolean }) {
  return (
    <svg
      aria-hidden="true"
      className="size-5"
      viewBox="0 0 24 24"
      fill={filled ? "currentColor" : "none"}
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinejoin="round"
    >
      <path d="M20.5 5.7a5.6 5.6 0 0 0-8 .1L12 6.4l-.6-.6a5.6 5.6 0 0 0-8 7.9L12 22l8.5-8.3a5.7 5.7 0 0 0 0-8Z" />
    </svg>
  );
}
export function LibraryLink() {
  const count = useTourIds("favorites")?.length ?? 0;
  return (
    <Link
      prefetch={false}
      href="/saved"
      title="Избранное и история"
      aria-label={"Избранное и история, сохранено: " + count}
      className="relative flex items-center justify-center size-10 rounded-full text-primary bg-surface-container-low hover:bg-surface-container"
    >
      <Heart filled={!!count} />
      {count > 0 && (
        <span className="absolute -top-1 -right-1 rounded-full bg-primary text-on-primary text-[10px] font-bold min-w-4 px-1 text-center">
          {count}
        </span>
      )}
    </Link>
  );
}
export function Favorite({
  id,
  title,
  compact = false,
}: {
  id: number;
  title: string;
  compact?: boolean;
}) {
  const active = useTourIds("favorites")?.includes(id) ?? false;
  const label = active ? "Убрать из избранного" : "В избранное";
  return (
    <button
      type="button"
      aria-label={label + ": " + title}
      title={label}
      aria-pressed={active}
      onClick={() => {
        const items = ids(read("favorites"));
        save(
          "favorites",
          items.includes(id) ? items.filter((i) => i !== id) : [id, ...items],
        );
      }}
      className={
        "cursor-pointer flex items-center justify-center gap-2 rounded-full text-sm font-semibold text-primary hover:bg-surface-container " +
        (compact
          ? "absolute right-3 top-3 size-11 shadow-sm bg-surface-container-lowest"
          : "px-4 min-h-11 bg-surface-container-low")
      }
    >
      <Heart filled={active} />
      {!compact && (active ? "В избранном" : "В избранное")}
    </button>
  );
}
export function ClearHistory() {
  return (
    <button
      type="button"
      className="text-sm text-primary font-semibold underline cursor-pointer py-3"
      onClick={() => save("recent", [])}
    >
      Очистить историю
    </button>
  );
}
