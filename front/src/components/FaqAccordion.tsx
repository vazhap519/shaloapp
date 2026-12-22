"use client";

import { useState } from "react";
import { ChevronDownIcon } from "@/components/Icons";

export interface FaqItem {
  question: string;
  answer: string;
}

interface FaqAccordionProps {
  items: FaqItem[];
}

export function FaqAccordion({ items }: FaqAccordionProps) {
  const [openIndex, setOpenIndex] = useState<number | null>(0);

  return (
    <div className="flex flex-col gap-3">
      {items.map((item, index) => {
        const isOpen = openIndex === index;
        return (
          <div
            key={item.question}
            className="bg-surface-container-lowest rounded-xl shadow-card overflow-hidden transition-all"
          >
            <button
              type="button"
              aria-expanded={isOpen}
              onClick={() => setOpenIndex(isOpen ? null : index)}
              className="w-full p-5 sm:p-6 text-left flex items-center justify-between gap-4 cursor-pointer focus:outline-none"
            >
              <span className="font-display text-base sm:text-lg font-semibold text-on-surface flex items-center gap-3">
                <span className="w-2.5 h-2.5 rounded-full bg-primary shrink-0" />
                <span>{item.question}</span>
              </span>
              <ChevronDownIcon
                className={`w-5 h-5 text-primary shrink-0 transition-transform duration-300 ${
                  isOpen ? "rotate-180" : ""
                }`}
              />
            </button>

            {isOpen && (
              <div className="px-5 sm:px-6 pb-6 pt-0 text-sm sm:text-base text-on-surface-variant leading-relaxed">
                {item.answer}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
}
