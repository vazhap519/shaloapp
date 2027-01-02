import type { MetadataRoute } from "next";
import { getPosts, getTours } from "@/lib/api";
import { DIRECTIONS } from "@/lib/directions";
import { SITE_URL } from "@/lib/env";
import { parseRobotsDirective } from "@/lib/seo";

export const revalidate = 60;

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [tours, posts] = await Promise.all([getTours(), getPosts()]);

  const staticRoutes: MetadataRoute.Sitemap = [
    {
      url: SITE_URL,
      changeFrequency: "daily",
      priority: 1.0,
    },
    {
      url: `${SITE_URL}/videos`,
      changeFrequency: "weekly",
      priority: 0.6,
    },
    {
      url: `${SITE_URL}/blog`,
      changeFrequency: "weekly",
      priority: 0.8,
    },
    {
      url: `${SITE_URL}/about`,
      changeFrequency: "weekly",
      priority: 0.8,
    },
    {
      url: `${SITE_URL}/contacts`,
      changeFrequency: "monthly",
      priority: 0.7,
    },
    {
      url: `${SITE_URL}/privacy`,
      changeFrequency: "yearly",
      priority: 0.3,
    },
    {
      url: `${SITE_URL}/terms`,
      changeFrequency: "yearly",
      priority: 0.3,
    },
  ];

  const tourRoutes: MetadataRoute.Sitemap = tours.filter((tour) => {
    if (!parseRobotsDirective(tour.robots || "index, follow").index) return false;
    if (!tour.canonical_url) return true;
    try {
      return new URL(tour.canonical_url, SITE_URL).href === `${SITE_URL}/tours/${tour.slug}`;
    } catch {
      return false;
    }
  }).map((tour) => ({
    url: `${SITE_URL}/tours/${tour.slug}`,
    lastModified: tour.updated_at ? new Date(tour.updated_at) : undefined,
    changeFrequency: "weekly",
    priority: 0.9,
    images: tour.main_image ? [tour.main_image] : undefined,
  }));

  const directionRoutes: MetadataRoute.Sitemap = DIRECTIONS.map((dir) => ({
    url: `${SITE_URL}/directions/${dir.slug}`,
    changeFrequency: "weekly",
    priority: 0.85,
  }));

  const postRoutes: MetadataRoute.Sitemap = posts.map((post) => ({
    url: `${SITE_URL}/blog/${post.slug}`,
    lastModified: post.updated_at ? new Date(post.updated_at) : undefined,
    changeFrequency: "monthly",
    priority: 0.75,
    images: post.cover_image ? [post.cover_image] : undefined,
  }));

  return [...staticRoutes, ...tourRoutes, ...directionRoutes, ...postRoutes];
}
