"use client";

import { useMemo, useState, type FormEvent } from "react";
import {
  ArrowRightIcon,
  ClockIcon,
  MapPinIcon,
  ShieldCheckIcon,
  StarIcon,
  UsersIcon,
} from "@/components/Icons";
import { TourCard } from "@/components/TourCard";
import type { HeroSettings, TourListItem } from "@/types/api";

interface HomeHeroAndToursProps {
  hero: HeroSettings;
  tours: TourListItem[];
}

interface FilterOption {
  key: string;
  label: string;
}

const CATEGORY_PILLS: FilterOption[] = [
  { key: "all", label: "Все туры" },
  { key: "oneday", label: "Однодневные" },
  { key: "multiday", label: "Многодневные" },
  { key: "wine", label: "Винные" },
  { key: "mountain", label: "Горы и трекинг" },
];

function isOneDayTour(tour: TourListItem): boolean {
  return /^1\s+день(?=\s|$)/u.test(tour.duration_days.trim().toLowerCase());
}

function matchesSearch(
  tour: TourListItem,
  categoryPill: string,
  destination: string,
  duration: string,
  format: string,
): boolean {
  if (categoryPill !== "all") {
    if (categoryPill === "oneday" && !isOneDayTour(tour)) return false;
    if (categoryPill === "multiday" && isOneDayTour(tour)) return false;
    if (
      categoryPill !== "oneday" &&
      categoryPill !== "multiday" &&
      tour.category !== categoryPill
    ) {
      return false;
    }
  }

  const haystack =
    `${tour.title} ${tour.region ?? ""} ${tour.route_summary ?? ""} ${tour.short_description} ${tour.category}`.toLowerCase();

  if (destination === "kazbegi" && !haystack.includes("казбек")) return false;
  if (destination === "kakheti" && !haystack.includes("кахет")) return false;
  if (destination === "svaneti" && !haystack.includes("сванет")) return false;
  if (
    destination === "tbilisi" &&
    !haystack.includes("тбилиси") &&
    !haystack.includes("вардз")
  ) {
    return false;
  }

  if (duration === "1day" && !isOneDayTour(tour)) return false;
  if (duration === "multiday" && isOneDayTour(tour)) return false;

  if (format === "wine" && tour.category !== "wine") return false;
  if (format === "mountain" && tour.category !== "mountain") return false;
  if (
    format === "private" &&
    !`${tour.group_size ?? ""} ${tour.title}`.toLowerCase().includes("индивид")
  ) {
    return false;
  }

  return true;
}

export function HomeHeroAndTours({ hero, tours }: HomeHeroAndToursProps) {
  const [categoryPill, setCategoryPill] = useState<string>("all");
  const [destination, setDestination] = useState<string>("all");
  const [duration, setDuration] = useState<string>("any");
  const [format, setFormat] = useState<string>("all");

  const [query, setQuery] = useState("");
  const [region, setRegion] = useState("");
  const [limit, setLimit] = useState("");
  const regions = [
    ...new Set(tours.flatMap((t) => (t.region ? [t.region] : []))),
  ].sort();
  const currency =
    new Set(tours.map((t) => t.currency)).size === 1 ? tours[0].currency : "";
  const filteredTours = useMemo(
    () =>
      tours.filter(
        (tour) =>
          (!region || tour.region === region) &&
          (!currency || !limit || tour.price <= Number(limit)) &&
          [tour.title, tour.region, tour.route_summary, tour.short_description]
            .join(" ")
            .toLowerCase()
            .includes(query.trim().toLowerCase()) &&
          matchesSearch(tour, categoryPill, destination, duration, format),
      ),
    [
      tours,
      query,
      region,
      currency,
      limit,
      categoryPill,
      destination,
      duration,
      format,
    ],
  );

  function handleHeroSearchSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const target = document.getElementById("tours");
    target?.scrollIntoView({ behavior: "smooth" });
  }

  function resetAllFilters() {
    setQuery("");
    setRegion("");
    setLimit("");
    setCategoryPill("all");
    setDestination("all");
    setDuration("any");
    setFormat("all");
  }

  return (
    <>
      <section className="bg-[#171c23] bg-gradient-to-br from-secondary/50 to-transparent text-surface">
        <div className="mx-auto max-w-[1280px] px-5 py-8 sm:px-6 lg:px-12 lg:py-14">
          <div
            className={
              hero.image
                ? "grid items-center gap-6 lg:grid-cols-[5fr_6fr] lg:gap-10"
                : "max-w-3xl mx-auto text-center"
            }
          >
            <div className="min-w-0 break-words">
              {hero.badge && (
                <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-surface-container-lowest/20 backdrop-blur-md text-surface mb-6 shadow-sm">
                  <span className="w-2 h-2 rounded-full bg-primary-fixed-dim" />
                  <span className="text-[11px] font-bold uppercase tracking-[0.08em]">
                    {hero.badge}
                  </span>
                </div>
              )}

              <h1 className="font-display text-[30px] sm:text-[40px] xl:text-[46px] text-balance font-bold text-surface max-w-4xl tracking-[-0.02em] leading-[1.12]">
                {hero.title}
              </h1>

              <p className="text-base sm:text-lg text-surface-container-low mt-4 leading-relaxed">
                {hero.subtitle}
              </p>

              {!tours.length && (
                <a
                  href="#request"
                  className="inline-flex items-center gap-2 rounded-full bg-primary px-6 py-3 mt-6 font-semibold text-on-primary hover:bg-primary-container"
                >
                  Подобрать маршрут <ArrowRightIcon className="w-5 h-5" />
                </a>
              )}
            </div>
            {hero.image && (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={hero.image}
                alt=""
                fetchPriority="high"
                decoding="async"
                className="w-full max-h-[440px] object-contain rounded-2xl shadow-card"
              />
            )}
          </div>

          {tours.length > 0 && (
            <div className="w-full mx-auto mt-8 bg-surface-container-lowest rounded-2xl shadow-floating p-3 md:p-4 text-left">
              <form
                onSubmit={handleHeroSearchSubmit}
                className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-stretch"
              >
                <label className="flex flex-col px-3.5 py-2.5 bg-surface-container-low rounded-xl cursor-pointer">
                  <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant flex items-center gap-1.5">
                    <MapPinIcon className="w-3.5 h-3.5 text-primary" />
                    Направление
                  </span>
                  <select
                    value={destination}
                    onChange={(e) => setDestination(e.target.value)}
                    className="bg-transparent font-display text-[15px] text-on-surface outline-none cursor-pointer mt-1 font-semibold pr-2"
                  >
                    <option value="all">Все регионы</option>
                    <option value="kazbegi">Казбеги и горы</option>
                    <option value="kakheti">Кахетия (Винный край)</option>
                    <option value="svaneti">Сванетия (Башни)</option>
                    <option value="tbilisi">Тбилиси и древние города</option>
                  </select>
                </label>

                <label className="flex flex-col px-3.5 py-2.5 bg-surface-container-low rounded-xl cursor-pointer">
                  <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant flex items-center gap-1.5">
                    <ClockIcon className="w-3.5 h-3.5 text-secondary" />
                    Длительность
                  </span>
                  <select
                    value={duration}
                    onChange={(e) => setDuration(e.target.value)}
                    className="bg-transparent font-display text-[15px] text-on-surface outline-none cursor-pointer mt-1 font-semibold pr-2"
                  >
                    <option value="any">Любая</option>
                    <option value="1day">1 день (без ночевки)</option>
                    <option value="multiday">Многодневные</option>
                  </select>
                </label>

                <label className="flex flex-col px-3.5 py-2.5 bg-surface-container-low rounded-xl cursor-pointer">
                  <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant flex items-center gap-1.5">
                    <UsersIcon className="w-3.5 h-3.5 text-tertiary" />
                    Формат поездки
                  </span>
                  <select
                    value={format}
                    onChange={(e) => setFormat(e.target.value)}
                    className="bg-transparent font-display text-[15px] text-on-surface outline-none cursor-pointer mt-1 font-semibold pr-2"
                  >
                    <option value="all">Любой формат</option>
                    <option value="mountain">Горы и экспедиции</option>
                    <option value="wine">Винный и гастро</option>
                    <option value="private">Индивидуальный тур</option>
                  </select>
                </label>

                <button
                  type="submit"
                  className="min-h-[54px] px-6 rounded-xl bg-primary text-on-primary font-display text-base font-semibold flex items-center justify-center gap-2 hover:bg-primary-container shadow-md transition-all transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer"
                >
                  <span>Найти тур</span>
                </button>
              </form>
            </div>
          )}

          {/* Dynamic Trust Badges Strip */}
          {hero.trust_badges.length > 0 && (
            <div className="flex flex-wrap items-center justify-center gap-3 sm:gap-5 mt-8 text-xs font-semibold text-on-surface">
              {hero.trust_badges.map((badge, idx) => (
                <div
                  key={`${badge}-${idx}`}
                  className="flex items-center gap-2 px-4 py-2 rounded-full bg-surface-container-lowest/90 backdrop-blur-md shadow-sm"
                >
                  {idx === 0 ? (
                    <StarIcon className="w-4 h-4 text-amber-500" />
                  ) : idx === 1 ? (
                    <UsersIcon className="w-4 h-4 text-secondary" />
                  ) : (
                    <ShieldCheckIcon className="w-4 h-4 text-primary" />
                  )}
                  <span>{badge}</span>
                </div>
              ))}
            </div>
          )}
        </div>
      </section>

      {tours.length === 0 ? (
        <section
          id="tours"
          className="scroll-mt-20 mx-auto w-full max-w-[1280px] px-5 py-10 sm:px-6 lg:px-12 lg:py-14"
        >
          <div className="rounded-3xl bg-surface-container-lowest p-6 sm:p-10 shadow-card flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div className="max-w-2xl">
              <h2 className="font-display text-2xl sm:text-3xl font-bold tracking-tight">
                Путешествие по вашему плану
              </h2>
              <p className="mt-3 text-on-surface-variant leading-relaxed">
                Горы Казбеги, виноградники Кахетии или прогулка по Тбилиси?
                Расскажите, что вам интересно, сколько вас и когда вы планируете
                поездку.
              </p>
            </div>
            <a
              href="#request"
              className="inline-flex items-center gap-2 font-semibold text-primary shrink-0 py-3 hover:underline"
            >
              Обсудить поездку <ArrowRightIcon className="w-5 h-5" />
            </a>
          </div>
        </section>
      ) : (
        <section
          id="tours"
          className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-16 lg:py-24 scroll-mt-20"
        >
          <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
            <div className="flex flex-col gap-2">
              <div className="flex items-center gap-2 text-primary text-[11px] font-bold uppercase tracking-[0.08em]">
                <span className="w-2.5 h-2.5 rounded-full bg-primary" />
                <span>Маршруты по Сакартвело</span>
              </div>
              <h2 className="font-display text-3xl sm:text-[40px] font-bold leading-tight tracking-[-0.02em] text-on-surface">
                Популярные туры по Грузии
              </h2>
              <p className="text-base text-on-surface-variant max-w-xl leading-relaxed">
                Сбалансированные программы: без спешки, с остановками на лучших
                видовых площадках и традиционными застольями.
              </p>
            </div>

            <div
              role="group"
              aria-label="Фильтр туров по категориям"
              className="flex flex-wrap items-center gap-2 p-1.5 bg-surface-container-low rounded-2xl lg:rounded-full"
            >
              {CATEGORY_PILLS.map((option) => {
                const isSelected = categoryPill === option.key;
                return (
                  <button
                    key={option.key}
                    type="button"
                    aria-pressed={isSelected}
                    onClick={() => setCategoryPill(option.key)}
                    className={
                      isSelected
                        ? "px-4 py-2 rounded-full text-xs font-semibold bg-primary text-on-primary shadow-sm transition-all cursor-pointer"
                        : "px-4 py-2 rounded-full text-xs font-semibold text-on-surface-variant hover:text-on-surface transition-all cursor-pointer"
                    }
                  >
                    {option.label}
                  </button>
                );
              })}
            </div>
          </div>

          <div className="flex flex-wrap gap-3 mb-6 items-center">
            <input
              className="min-w-0 flex-auto border rounded-xl p-3"
              type="search"
              aria-label="Поиск туров"
              placeholder="Поиск туров"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
            />
            {!!regions.length && (
              <select
                className="max-w-full border rounded-xl p-3"
                aria-label="Регион"
                value={region}
                onChange={(e) => setRegion(e.target.value)}
              >
                <option value="">Все регионы</option>
                {regions.map((r) => (
                  <option key={r}>{r}</option>
                ))}
              </select>
            )}
            {currency && (
              <input
                type="number"
                min="0"
                step="0.01"
                className="max-w-full border rounded-xl p-3"
                aria-label="Максимальная цена"
                placeholder={`Цена до (${currency})`}
                value={limit}
                onChange={(e) => setLimit(e.target.value)}
              />
            )}
            <span aria-live="polite">Найдено: {filteredTours.length}</span>
            <button type="button" onClick={resetAllFilters}>
              Сбросить
            </button>
          </div>
          {filteredTours.length > 0 ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
              {filteredTours.map((tour) => (
                <TourCard key={tour.id} tour={tour} />
              ))}
            </div>
          ) : (
            <div className="rounded-2xl bg-surface-container-low p-10 text-center flex flex-col items-center gap-3">
              <p className="font-display text-xl font-semibold text-on-surface">
                По выбранным параметрам туры не найдены
              </p>
              <p className="text-sm text-on-surface-variant max-w-md">
                Сбросьте фильтры, чтобы увидеть все актуальные маршруты по
                Грузии.
              </p>
              <button
                type="button"
                onClick={resetAllFilters}
                className="mt-2 px-5 py-2.5 rounded-full bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition-colors cursor-pointer"
              >
                Показать все туры
              </button>
            </div>
          )}
        </section>
      )}
    </>
  );
}
