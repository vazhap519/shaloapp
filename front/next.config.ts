import type { NextConfig } from "next";

type RemotePattern = NonNullable<
  NonNullable<NextConfig["images"]>["remotePatterns"]
>[number];

const remotePatterns: RemotePattern[] = [
  {
    protocol: "http",
    hostname: "localhost",
    port: "8000",
    pathname: "/storage/**",
  },
  {
    protocol: "http",
    hostname: "127.0.0.1",
    port: "8000",
    pathname: "/storage/**",
  },
];

const apiUrl = process.env.NEXT_PUBLIC_API_URL;
if (apiUrl) {
  try {
    const parsed = new URL(apiUrl);
    const protocol =
      parsed.protocol === "https:" || parsed.protocol === "http:"
        ? (parsed.protocol.slice(0, -1) as "http" | "https")
        : "https";

    remotePatterns.push({
      protocol,
      hostname: parsed.hostname,
      port: parsed.port || undefined,
      pathname: "/storage/**",
    });
  } catch {
    // Ignore malformed build-time URL
  }
}

const nextConfig: NextConfig = {
  poweredByHeader: false,
  // Keep compression enabled when Next.js runs without the Compose proxy.
  compress: process.env.NGINX_COMPRESSION !== "1",
  staticPageGenerationTimeout: 180,
  experimental: {
    cpus: 2,
    staticGenerationMaxConcurrency: 2,
  },
  images: {
    formats: ["image/avif", "image/webp"],
    unoptimized: process.env.NODE_ENV !== "production",
    remotePatterns,
  },
  async redirects() {
    return [{ source: "/tours", destination: "/#tours", permanent: true }];
  },
  async headers() {
    return [
      {
        source: "/(.*)",
        headers: [
          { key: "X-Frame-Options", value: "SAMEORIGIN" },
          { key: "X-Content-Type-Options", value: "nosniff" },
          { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
          {
            key: "Permissions-Policy",
            value: "camera=(), microphone=(), geolocation=()",
          },
          { key: "X-DNS-Prefetch-Control", value: "on" },
        ],
      },
    ];
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
