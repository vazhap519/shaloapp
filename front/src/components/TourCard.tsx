import { formatPrice, priceUnit } from "@/lib/price";
import { Favorite } from "./TourLibrary";
import Link from "next/link";
import {
  ArrowRightIcon,
  UsersIcon,
  MapPinIcon,
  MountainIcon,
  ClockIcon,
  StarIcon,
} from "@/components/Icons";
import type { TourListItem } from "@/types/api";

interface TourCardProps {
  tour: TourListItem;
}

export function TourCard({ tour }: TourCardProps) {
  const formattedPrice = formatPrice(tour.price);

  return (
    <article className="group min-w-0 break-words flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-card hover:shadow-card-hover transition-all duration-300 transform hover:-translate-y-1">
      <div className="relative">
      <Link
        href={`/tours/${tour.slug}`}
        className="relative aspect-[16/9] overflow-hidden block bg-surface-container"
      >
        {tour.thumb_image || tour.main_image ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={tour.thumb_image || tour.main_image || ""}
            alt={tour.image_alt || tour.title}
            loading="lazy"
            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
          />
        ) : (
          <div className="w-full h-full bg-gradient-to-br from-primary/20 via-secondary/20 to-tertiary/20 flex items-center justify-center text-on-surface-variant text-sm font-medium">
            <MountainIcon className="w-16 h-16 text-secondary" />
          </div>
        )}

        {(tour.badge || tour.secondary_badge) && (
          <div className="absolute top-4 left-4 right-16 flex flex-wrap gap-2">
            {tour.badge && (
              <span className="px-3 py-1 rounded-full bg-primary text-on-primary text-[11px] font-bold uppercase tracking-[0.06em] shadow-sm">
                {tour.badge}
              </span>
            )}
            {tour.secondary_badge && (
              <span className="px-3 py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-sm text-secondary text-[11px] font-bold uppercase tracking-[0.06em] shadow-sm">
                {tour.secondary_badge}
              </span>
            )}
          </div>
        )}

        <div className="absolute bottom-3 right-4 px-3 py-1 rounded-full bg-surface-container-lowest/95 backdrop-blur-sm text-xs font-semibold text-on-surface flex items-center gap-1.5 shadow-sm">
          <ClockIcon className="w-3.5 h-3.5 text-secondary" />
          <span>{tour.duration_days}</span>
        </div>
      </Link>
      <Favorite compact id={tour.id} title={tour.title} />
      </div>

      <div className="p-6 flex flex-col flex-1 justify-between gap-5">
        <div className="flex flex-col gap-2.5">
          <div className="flex flex-wrap gap-2 text-xs font-semibold text-secondary">
            {tour.region && (
              <span className="inline-flex items-center gap-1">
                <MapPinIcon className="w-4 h-4 shrink-0" />
                {tour.region}
              </span>
            )}
            {tour.group_size && (
              <span className="inline-flex items-center gap-1">
                <UsersIcon className="w-4 h-4 shrink-0" />
                {tour.group_size}
              </span>
            )}
          </div>
          {tour.reviews_count > 0 && (
            <div className="flex items-center gap-1.5 text-xs">
              <StarIcon className="w-4 h-4 text-amber-500" />
              <span className="font-bold text-on-surface">
                {tour.rating.toFixed(2)}
              </span>

              <span className="text-on-surface-variant">
                ({tour.reviews_count} отзывов)
              </span>
            </div>
          )}

          <Link href={`/tours/${tour.slug}`}>
            <h3 className="font-display text-[21px] font-semibold leading-snug text-on-surface group-hover:text-primary transition-colors">
              {tour.title}
            </h3>
          </Link>

          {tour.route_summary && tour.route_summary !== tour.title && (
            <p className="text-sm font-medium line-clamp-2">
              {tour.route_summary}
            </p>
          )}
          <p className="text-sm text-on-surface-variant leading-relaxed line-clamp-3">
            {tour.short_description}
          </p>
        </div>

        <div className="bg-surface-container-low -mx-6 -mb-6 px-4 py-3 rounded-b-2xl grid grid-cols-2 items-center gap-2">
          <div className="col-span-2 flex flex-wrap items-center justify-between gap-1">
            <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-on-surface-variant">
              Стоимость
            </span>
            <div className="flex flex-wrap items-baseline gap-1">
              <span className="font-display text-[22px] font-bold text-primary">
                от {tour.currency}
                {formattedPrice}
              </span>
              <span className="text-xs text-on-surface-variant">{priceUnit(tour.price_type)}</span>
            </div>
          </div>

          <Link
            className="text-primary text-center font-semibold text-xs sm:text-sm py-3 hover:underline"
            href={`/tours/${tour.slug}#booking-card`}
          >
            Забронировать
          </Link>
          <Link
            href={`/tours/${tour.slug}`}
            className="inline-flex items-center justify-center gap-1 px-1 py-3 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition-colors shadow-sm shrink-0"
          >
            <span>Подробнее</span>
            <ArrowRightIcon className="w-4 h-4" />
          </Link>
        </div>
      </div>
    </article>
  );
}
