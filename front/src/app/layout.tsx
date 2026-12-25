import type { Metadata } from "next";
import { Inter, Plus_Jakarta_Sans } from "next/font/google";
import Script from "next/script";
import { Footer } from "@/components/Footer";
import { Navbar } from "@/components/Navbar";
import { StickyMessengers } from "@/components/StickyMessengers";
import { MessengerProvider } from "@/context/MessengerContext";
import { getSettings, getFooterTours } from "@/lib/api";
import { SITE_URL } from "@/lib/env";
import "./globals.css";

const plusJakartaSans = Plus_Jakarta_Sans({
  subsets: ["latin", "cyrillic-ext"],
  weight: ["600", "700"],
  variable: "--font-plus-jakarta",
  display: "swap",
});

const inter = Inter({
  subsets: ["latin", "cyrillic"],
  weight: ["400", "500", "600", "700"],
  variable: "--font-inter",
  display: "swap",
});

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const title =
    settings.seo.default_meta_title ??
    `${settings.site_name} — Авторские туры по Грузии`;
  const description =
    settings.seo.default_meta_description ??
    "Авторские групповые и индивидуальные туры по Грузии на русском языке.";

  const verification: Metadata["verification"] = {};
  if (settings.analytics?.google_site_verification) {
    verification.google = settings.analytics.google_site_verification;
  }
  if (settings.analytics?.yandex_verification) {
    verification.yandex = settings.analytics.yandex_verification;
  }

  return {
    metadataBase: new URL(SITE_URL),
    icons: settings.favicon
      ? { icon: settings.favicon, apple: settings.favicon }
      : { icon: "/icon.svg" },
    title: {
      default: title,
      template: `%s | ${settings.site_name}`,
    },
    description,
    verification: Object.keys(verification).length > 0 ? verification : undefined,
    openGraph: {
      type: "website",
      locale: "ru_RU",
      siteName: `${settings.site_name} ${settings.site_tagline}`,
      title,
      description,
      images: settings.hero.image ? [{ url: settings.hero.image }] : undefined,
    },
  };
}

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const [settings, tours] = await Promise.all([getSettings(), getFooterTours()]);

  const gaId = settings.analytics?.ga_measurement_id?.trim() ?? "";
  const hasValidGa = /^G-[A-Z0-9]+$/i.test(gaId);

  const ymId = settings.analytics?.yandex_metrika_id?.trim() ?? "";
  const hasValidYm = /^\d+$/.test(ymId);

  return (
    <html
      lang="ru"
      data-scroll-behavior="smooth"
      className={`${plusJakartaSans.variable} ${inter.variable}`}
    >
      <body className="min-h-screen flex flex-col bg-surface text-on-surface antialiased">
        <MessengerProvider>
          <Navbar settings={settings} />
          <main className="flex-1 w-full pt-20">{children}</main>
          <Footer settings={settings} tours={tours} />
          <StickyMessengers messengers={settings.messengers} />
        </MessengerProvider>

        {hasValidGa && (
          <>
            <Script
              src={`https://www.googletagmanager.com/gtag/js?id=${gaId}`}
              strategy="afterInteractive"
            />
            <Script id="ga4-init" strategy="afterInteractive">
              {`window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', '${gaId}');`}
            </Script>
          </>
        )}

        {hasValidYm && (
          <Script id="yandex-metrika-init" strategy="afterInteractive">
            {`window.__GEOTOURS_YM_ID=${ymId};(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)}; m[i].l=1*new Date(); for (var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}} k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,"script","https://mc.yandex.ru/metrika/tag.js","ym"); ym(${ymId},"init",{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:true});`}
          </Script>
        )}
      </body>
    </html>
  );
}
