export function formatSeoTitle(
  rawTitle: string,
  siteName: string
): string | { absolute: string } {
  const trimmed = rawTitle.trim();
  const brand = siteName.trim();

  if (brand.length > 0 && trimmed.toLowerCase().includes(brand.toLowerCase())) {
    return { absolute: trimmed };
  }

  return trimmed;
}

export function parseRobotsDirective(robotsValue: string): {
  index: boolean;
  follow: boolean;
} {
  const normalized = robotsValue.toLowerCase();
  return {
    index: !normalized.includes("noindex"),
    follow: !normalized.includes("nofollow"),
  };
}
