"use client";

import { useState } from "react";
import { CheckCircleIcon, ShareIcon } from "@/components/Icons";

interface ShareTourButtonProps {
  title: string;
  slug: string;
}

export function ShareTourButton({ title, slug }: ShareTourButtonProps) {
  const [copied, setCopied] = useState(false);

  async function handleShare() {
    const shareUrl =
      typeof window !== "undefined"
        ? `${window.location.origin}/tours/${slug}`
        : `/tours/${slug}`;

    if (typeof navigator !== "undefined" && typeof navigator.share === "function") {
      try {
        await navigator.share({
          title,
          text: `${title} — авторский тур по Грузии`,
          url: shareUrl,
        });
        return;
      } catch {
        // User cancelled or native share unsupported; fallback to clipboard copy
      }
    }

    if (typeof navigator !== "undefined" && navigator.clipboard) {
      try {
        await navigator.clipboard.writeText(shareUrl);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2500);
      } catch {
        // Ignore clipboard errors in restricted contexts
      }
    }
  }

  return (
    <button
      type="button"
      onClick={handleShare}
      aria-label="Поделиться туром"
      className="inline-flex items-center gap-2 px-4 py-3 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
    >
      {copied ? (
        <>
          <CheckCircleIcon className="w-4 h-4 text-secondary" />
          <span className="text-secondary">Ссылка скопирована</span>
        </>
      ) : (
        <>
          <ShareIcon className="w-4 h-4 text-primary" />
          <span>Поделиться</span>
        </>
      )}
    </button>
  );
}
