import { VideoSection } from "@/components/VideoSection";
import { getVideos } from "@/lib/api";
import Link from "next/link";

export const revalidate = 60;
const title = "Видео из путешествий по Грузии";
const description = "Видео о путешествиях по Грузии. Посмотрите, как проходят экскурсии, и выберите маршрут для следующей поездки.";
export const metadata = {
  title,
  description,
  alternates: { canonical: "/videos" },
  openGraph: { title, description, url: "/videos", type: "website", locale: "ru_RU" },
};

export default async function VideosPage() {
  const videos = await getVideos();
  return videos.length ? (
    <VideoSection videos={videos} mode="archive" />
  ) : (
    <section className="mx-auto max-w-3xl px-5 py-24 text-center">
      <h1 className="font-display text-3xl font-bold">
        Видео из наших путешествий
      </h1>
      <p className="my-5">Пока нет доступных видео.</p>
      <Link className="font-semibold text-primary" href="/#tours">
        Посмотреть туры
      </Link>
    </section>
  );
}
