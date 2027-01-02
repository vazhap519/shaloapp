export function getEmbedVideoUrl(
  url: string | null | undefined,
): string | null {
  if (!url) {
    return null;
  }

  const trimmed = url.trim();
  if (!trimmed) {
    return null;
  }

  try {
    const parsed = new URL(trimmed);
    if (!["http:", "https:"].includes(parsed.protocol)) return null;
    const host = parsed.hostname.replace(/^www\./, "").toLowerCase();

    if (
      [
        "youtube.com",
        "m.youtube.com",
        "music.youtube.com",
        "youtube-nocookie.com",
        "youtu.be",
      ].includes(host)
    ) {
      const parts = parsed.pathname.split("/").filter(Boolean);
      const id =
        host === "youtu.be"
          ? parts[0]
          : ["shorts", "embed", "live", "v"].includes(parts[0])
            ? parts[1]
            : parsed.searchParams.get("v");
      return id && /^[a-zA-Z0-9_-]{11}$/.test(id)
        ? `https://www.youtube.com/embed/${id}`
        : null;
    }

    if (host === "vimeo.com" || host === "player.vimeo.com") {
      if (host === "player.vimeo.com") {
        return trimmed;
      }
      const videoId = parsed.pathname.replace(/^\//, "").split("/")[0];
      return videoId ? `https://player.vimeo.com/video/${videoId}` : null;
    }

    return null;
  } catch {
    return null;
  }
}
