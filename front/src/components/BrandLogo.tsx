import Link from "next/link";
import { MountainIcon } from "@/components/Icons";

interface BrandLogoProps {
  siteName: string;
  tagline: string;
  logoUrl?: string | null;
}

export function BrandLogo({ siteName, tagline, logoUrl }: BrandLogoProps) {
  return (
    <Link
      href="/"
      className="flex items-center gap-3 shrink-0 group focus:outline-none"
    >
      {logoUrl ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={logoUrl}
          alt={siteName}
          className="h-11 sm:h-14 w-auto max-w-[min(50vw,220px)] object-contain object-left mix-blend-multiply"
        />
      ) : (
        <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-primary to-primary-container flex items-center justify-center text-on-primary shadow-sm group-hover:scale-105 transition-transform">
          <MountainIcon className="w-5 h-5" />
        </div>
      )}
      {!logoUrl && (
        <div className="flex flex-col">
          <span className="font-display text-lg font-bold tracking-tight text-on-surface leading-tight">
            {siteName}
          </span>
          {tagline.trim().toLowerCase() !== siteName.trim().toLowerCase() && (
            <span className="text-[11px] font-bold uppercase text-primary tracking-[0.08em] leading-tight">
              {tagline}
            </span>
          )}
        </div>
      )}
    </Link>
  );
}
