import { PlayIcon } from "@/components/Icons";
import { getEmbedVideoUrl } from "@/lib/video";

interface TourVideoPlayerProps {
  title: string;
  videoUrl: string | null;
  videoFileUrl: string | null;
  poster?: string | null;
}

export function TourVideoPlayer({
  title,
  videoUrl,
  videoFileUrl,
  poster,
}: TourVideoPlayerProps) {
  if (!videoUrl && !videoFileUrl) {
    return null;
  }

  const embedUrl = getEmbedVideoUrl(videoUrl);

  return (
    <section className="flex flex-col gap-4">
      <div className="flex flex-col gap-1">
        <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-primary flex items-center gap-1.5">
          <PlayIcon className="w-3.5 h-3.5" />
          <span>Видео-обзор маршрута</span>
        </span>
        <h2 className="font-display text-2xl sm:text-[28px] font-bold text-on-surface">
          Атмосфера путешествия в движении
        </h2>
      </div>

      <div className="w-full aspect-video rounded-2xl overflow-hidden bg-[#171c23] shadow-card">
        {videoFileUrl ? (
          <video
            src={videoFileUrl}
            poster={poster ?? undefined}
            controls
            playsInline
            preload="metadata"
            className="w-full h-full object-cover"
          />
        ) : embedUrl ? (
          <iframe
            src={embedUrl}
            title={`Видео маршрута: ${title}`}
            allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowFullScreen
            loading="lazy"
            className="w-full h-full border-0"
          />
        ) : videoUrl ? (
          <video
            src={videoUrl}
            poster={poster ?? undefined}
            controls
            playsInline
            preload="metadata"
            className="w-full h-full object-cover"
          />
        ) : null}
      </div>
    </section>
  );
}
