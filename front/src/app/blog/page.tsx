import type { Metadata } from "next";
import Link from "next/link";
import { ArrowRightIcon, ClockIcon } from "@/components/Icons";
import { getPosts, getSettings } from "@/lib/api";

export const revalidate = 60;

const CATEGORY_LABELS: Record<string, string> = {
  guides: "Путеводители",
  tips: "Советы туристам",
  food: "Кухня и вино",
  routes: "Маршруты",
};

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  return {
    title: "Блог и гид по Грузии — статьи для путешественников",
    description:
      "Полезные статьи о Грузии на русском языке: когда лучше ехать, что посмотреть в Казбеги, Сванетии и Тбилиси, винный гид по Кахетии и советы от местных гидов.",
    alternates: { canonical: "/blog" },
    openGraph: {
      title: `Журнал и гид по Грузии | ${settings.site_name}`,
      description:
        "Практические гиды и советы по путешествиям в Грузию от команды локальных гидов.",
      url: "/blog",
      type: "website",
      locale: "ru_RU",
    },
  };
}

export default async function BlogIndexPage() {
  const [posts, settings] = await Promise.all([getPosts(), getSettings()]);

  return (
    <div className="flex flex-col w-full bg-surface">
      <section className="relative w-full overflow-hidden">
        <div className="absolute -top-32 left-1/2 -translate-x-1/2 w-[900px] h-[340px] bg-gradient-to-b from-primary-fixed/40 via-secondary-fixed/20 to-transparent blur-3xl pointer-events-none" />

        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pt-8 pb-10 relative z-10">
          <nav
            aria-label="Хлебные крошки"
            className="flex items-center gap-2 text-xs font-semibold text-on-surface-variant mb-6"
          >
            <Link href="/" className="hover:text-primary transition-colors">
              Главная
            </Link>
            <span className="text-outline-variant">/</span>
            <span className="text-primary">Блог</span>
          </nav>

          <div className="max-w-3xl">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold uppercase tracking-[0.06em] mb-3">
              <span className="w-1.5 h-1.5 rounded-full bg-secondary" />
              <span>Журнал {settings.site_name}</span>
            </div>
            <h1 className="font-display text-3xl sm:text-4xl lg:text-[44px] font-bold text-on-surface tracking-[-0.02em]">
              Полезные гиды и маршруты по Грузии
            </h1>
            <p className="text-base sm:text-lg text-on-surface-variant mt-4 leading-relaxed">
              Честные советы от наших гидов: как спланировать идеальную поездку,
              что взять с собой в горы, где искать вкуснейшие хинкали и когда
              приезжать на праздник вина Ртвели.
            </p>
          </div>
        </div>
      </section>

      <section className="w-full pb-20">
        <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
          {posts.length === 0 ? (
            <div className="bg-surface-container-low rounded-2xl p-12 text-center">
              <p className="font-display text-xl font-semibold text-on-surface">
                Скоро здесь появятся новые статьи о Грузии
              </p>
              <Link
                href="/#tours"
                className="inline-flex items-center gap-2 mt-5 px-6 py-3 rounded-full bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition-colors"
              >
                <span>Посмотреть все туры</span>
                <ArrowRightIcon className="w-4 h-4" />
              </Link>
            </div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
              {posts.map((post, index) => {
                const categoryLabel =
                  CATEGORY_LABELS[post.category] ?? post.category;

                return (
                  <article
                    key={post.id}
                    className="group bg-surface-container-lowest rounded-2xl overflow-hidden shadow-card hover:shadow-card-hover transition-all duration-300 flex flex-col"
                  >
                    <Link
                      href={`/blog/${post.slug}`}
                      className="relative h-56 block overflow-hidden bg-surface-container"
                    >
                      {post.thumb_image || post.cover_image ? (
                        // eslint-disable-next-line @next/next/no-img-element
                        <img
                          src={post.thumb_image || post.cover_image || ""}
                          alt={post.image_alt || post.title}
                          loading={index === 0 ? "eager" : "lazy"}
                          fetchPriority={index === 0 ? "high" : undefined}
                          className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        />
                      ) : (
                        <div className="w-full h-full bg-gradient-to-br from-primary/20 via-secondary/20 to-tertiary/20" />
                      )}
                      <span className="absolute top-3.5 left-3.5 px-3 py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-[11px] font-bold uppercase tracking-[0.06em] text-primary shadow-sm">
                        {categoryLabel}
                      </span>
                    </Link>

                    <div className="p-6 flex-1 flex flex-col justify-between gap-4">
                      <div className="flex flex-col gap-3">
                        <div className="flex items-center gap-3 text-xs text-on-surface-variant font-medium">
                          <span className="inline-flex items-center gap-1">
                            <ClockIcon className="w-3.5 h-3.5 text-primary" />
                            <span>{post.reading_time_minutes} мин чтения</span>
                          </span>
                          {post.author_name && (
                            <>
                              <span>•</span>
                              <span>{post.author_name}</span>
                            </>
                          )}
                        </div>

                        <Link href={`/blog/${post.slug}`}>
                          <h2 className="font-display text-xl font-bold text-on-surface group-hover:text-primary transition-colors leading-snug">
                            {post.title}
                          </h2>
                        </Link>

                        <p className="text-sm text-on-surface-variant leading-relaxed line-clamp-3">
                          {post.excerpt}
                        </p>
                      </div>

                      <Link
                        href={`/blog/${post.slug}`}
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline w-fit"
                      >
                        <span>Читать статью</span>
                        <ArrowRightIcon className="w-4 h-4" />
                      </Link>
                    </div>
                  </article>
                );
              })}
            </div>
          )}
        </div>
      </section>
    </div>
  );
}
