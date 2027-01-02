import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ArrowRightIcon, ClockIcon } from "@/components/Icons";
import { TourCard } from "@/components/TourCard";
import { getPostBySlug, getPosts, getSettings, getTours } from "@/lib/api";
import { SITE_URL } from "@/lib/env";
import { formatSeoTitle } from "@/lib/seo";

export const revalidate = 60;

interface BlogPostPageProps {
  params: Promise<{ slug: string }>;
}

const CATEGORY_LABELS: Record<string, string> = {
  guides: "Путеводители",
  tips: "Советы туристам",
  food: "Кухня и вино",
  routes: "Маршруты",
};

export async function generateStaticParams(): Promise<Array<{ slug: string }>> {
  const posts = await getPosts();
  return posts.map((post) => ({ slug: post.slug }));
}

export async function generateMetadata({
  params,
}: BlogPostPageProps): Promise<Metadata> {
  const { slug } = await params;
  const [post, settings] = await Promise.all([getPostBySlug(slug), getSettings()]);

  if (!post) {
    return {
      title: "Статья не найдена",
      robots: { index: false, follow: false },
    };
  }

  const title = post.meta_title || post.title;
  const description = post.meta_description || post.excerpt;

  return {
    title: formatSeoTitle(title, settings.site_name),
    description,
    keywords: post.seo_keywords.length > 0 ? post.seo_keywords : undefined,
    alternates: { canonical: `/blog/${post.slug}` },
    openGraph: {
      title,
      description,
      url: `/blog/${post.slug}`,
      type: "article",
      locale: "ru_RU",
      images: post.cover_image
        ? [{ url: post.cover_image, alt: post.image_alt || post.title }]
        : undefined,
    },
  };
}

export default async function BlogPostPage({ params }: BlogPostPageProps) {
  const { slug } = await params;
  const [post, settings, tours] = await Promise.all([
    getPostBySlug(slug),
    getSettings(),
    getTours(),
  ]);

  if (!post) {
    notFound();
  }

  const categoryLabel = CATEGORY_LABELS[post.category] ?? post.category;
  const canonicalUrl = `${SITE_URL}/blog/${post.slug}`;
  const relatedTours = tours.slice(0, 3);

  const jsonLd = {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Article",
        headline: post.title,
        description: post.meta_description || post.excerpt,
        image: post.cover_image ? [post.cover_image] : undefined,
        datePublished: post.published_at ?? post.updated_at ?? undefined,
        dateModified: post.updated_at ?? post.published_at ?? undefined,
        inLanguage: "ru",
        author: {
          "@type": "Person",
          name: post.author_name || settings.site_name,
        },
        publisher: {
          "@type": "Organization",
          name: settings.site_name,
          url: SITE_URL,
        },
        mainEntityOfPage: canonicalUrl,
      },
      {
        "@type": "BreadcrumbList",
        itemListElement: [
          { "@type": "ListItem", position: 1, name: "Главная", item: SITE_URL },
          {
            "@type": "ListItem",
            position: 2,
            name: "Блог",
            item: `${SITE_URL}/blog`,
          },
          {
            "@type": "ListItem",
            position: 3,
            name: post.title,
            item: canonicalUrl,
          },
        ],
      },
    ],
  };

  return (
    <article className="flex flex-col w-full bg-surface">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replaceAll("<", "\\u003c") }}
      />

      <div className="w-full max-w-[960px] mx-auto px-5 sm:px-6 lg:px-8 pt-8 pb-6">
        <nav
          aria-label="Хлебные крошки"
          className="flex flex-wrap items-center gap-2 text-xs font-semibold text-on-surface-variant mb-6"
        >
          <Link href="/" className="hover:text-primary transition-colors">
            Главная
          </Link>
          <span className="text-outline-variant">/</span>
          <Link href="/blog" className="hover:text-primary transition-colors">
            Блог
          </Link>
          <span className="text-outline-variant">/</span>
          <span className="text-primary line-clamp-1">{post.title}</span>
        </nav>

        <div className="flex flex-wrap items-center gap-3 mb-4">
          <span className="px-3 py-1 rounded-full bg-primary/10 text-primary text-[11px] font-bold uppercase tracking-[0.06em]">
            {categoryLabel}
          </span>
          <span className="inline-flex items-center gap-1.5 text-xs font-medium text-on-surface-variant">
            <ClockIcon className="w-4 h-4 text-primary" />
            <span>{post.reading_time_minutes} мин чтения</span>
          </span>
          {post.author_name && (
            <span className="text-xs font-medium text-on-surface-variant">
              Автор: {post.author_name}
            </span>
          )}
        </div>

        <h1 className="font-display text-3xl sm:text-4xl lg:text-[42px] font-bold text-on-surface tracking-[-0.02em] leading-tight">
          {post.title}
        </h1>

        <p className="text-base sm:text-lg text-on-surface-variant mt-4 leading-relaxed">
          {post.excerpt}
        </p>

        {post.cover_image && (
          <div className="mt-8 rounded-2xl overflow-hidden shadow-card-hover aspect-[16/9] bg-surface-container">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={post.cover_image}
              alt={post.image_alt || post.title}
              className="w-full h-full object-cover"
            />
          </div>
        )}
      </div>

      <div className="w-full max-w-[960px] mx-auto px-5 sm:px-6 lg:px-8 pb-16">
        <div
          className="prose-tour text-base sm:text-[17px] leading-relaxed"
          dangerouslySetInnerHTML={{ __html: post.content }}
        />

        <div className="mt-12 p-7 sm:p-9 rounded-2xl bg-secondary text-surface flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
          <div className="flex flex-col gap-2">
            <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-secondary-fixed">
              Индивидуальный маршрут
            </span>
            <h2 className="font-display text-2xl font-bold text-surface">
              Хотите увидеть эти места вживую?
            </h2>
            <p className="text-sm text-surface-container-low max-w-xl">
              Напишите нам ваши даты — подберем комфортный тур или составим
              индивидуальную программу под ваши интересы.
            </p>
          </div>
          <Link
            href="/contacts"
            className="px-6 py-3.5 rounded-full bg-surface text-secondary font-display font-semibold text-sm hover:bg-primary-fixed transition-colors inline-flex items-center gap-2 shrink-0"
          >
            <span>Подобрать тур</span>
            <ArrowRightIcon className="w-4 h-4" />
          </Link>
        </div>
      </div>

      {relatedTours.length > 0 && (
        <section className="w-full py-16 bg-surface-container-low/70">
          <div className="max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12">
            <h2 className="font-display text-2xl sm:text-3xl font-bold text-on-surface mb-8">
              Популярные туры по теме
            </h2>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
              {relatedTours.map((tour) => (
                <TourCard key={tour.id} tour={tour} />
              ))}
            </div>
          </div>
        </section>
      )}
    </article>
  );
}
