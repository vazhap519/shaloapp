"use client";

import { useState } from "react";
import { ChevronDownIcon } from "@/components/Icons";
import type { ItineraryItem } from "@/types/api";

interface ItineraryAccordionProps {
  items: ItineraryItem[];
}

const BORDER_ACCENTS = [
  "border-primary",
  "border-secondary",
  "border-tertiary",
];

const BADGE_ACCENTS = [
  "bg-primary/10 text-primary",
  "bg-secondary-container text-on-secondary-container",
  "bg-tertiary-fixed text-on-tertiary-fixed",
];

export function ItineraryAccordion({ items }: ItineraryAccordionProps) {
  const [openIndices, setOpenIndices] = useState<number[]>(() =>
    items.map((_, idx) => idx)
  );

  function toggleIndex(index: number) {
    setOpenIndices((prev) =>
      prev.includes(index)
        ? prev.filter((item) => item !== index)
        : [...prev, index]
    );
  }

  if (items.length === 0) {
    return null;
  }

  return (
    <div className="flex flex-col gap-3">
      {items.map((item, index) => {
        const isOpen = openIndices.includes(index);
        const borderClass = BORDER_ACCENTS[index % BORDER_ACCENTS.length];
        const badgeClass = BADGE_ACCENTS[index % BADGE_ACCENTS.length];

        return (
          <div
            key={`${item.day_number}-${index}`}
            className={`bg-surface-container-lowest rounded-2xl p-5 shadow-card transition-all border-l-4 ${borderClass}`}
          >
            <button
              type="button"
              aria-expanded={isOpen}
              onClick={() => toggleIndex(index)}
              className="w-full flex items-center justify-between gap-4 text-left cursor-pointer focus:outline-none"
            >
              <div className="flex flex-wrap sm:flex-nowrap items-center gap-3 sm:gap-4">
                <span
                  className={`text-[11px] font-bold uppercase tracking-[0.06em] px-3 py-1 rounded-lg shrink-0 ${badgeClass}`}
                >
                  {item.day_number}
                </span>
                <h3 className="font-display text-base sm:text-lg font-semibold text-on-surface">
                  {item.title}
                </h3>
              </div>
              <ChevronDownIcon
                className={`w-5 h-5 text-on-surface-variant shrink-0 transition-transform duration-300 ${
                  isOpen ? "rotate-180" : ""
                }`}
              />
            </button>

            {isOpen && (
              <div className="pt-4 sm:pl-20 text-sm sm:text-base text-on-surface-variant leading-relaxed">
                {item.description}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
}
