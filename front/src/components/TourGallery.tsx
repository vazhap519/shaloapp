import { PhotoGallery } from "@/components/PhotoGallery";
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
    new Set(
      [mainImage, ...gallery].filter((src): src is string => Boolean(src)),
    ),
  );
  if (!images.length) return null;
  return (
    <div className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pb-14">
      <PhotoGallery
        mode="tour"
        title={title}
        photos={images.map((src, index) => ({
          src,
          alt: index === 0 ? imageAlt : undefined,
        }))}
      />
    </div>
  );
}
