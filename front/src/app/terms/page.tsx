import type { Metadata } from "next";
import Link from "next/link";
import { getSettings } from "@/lib/api";

export const revalidate = 60;

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const title = "Условия бронирования и соглашение";
  const description = `Условия бронирования авторских и групповых туров по Грузии на сайте ${settings.site_name}: оплата в лари (₾), перенос и отмена поездки.`;
  return {
    title,
    description,
    alternates: { canonical: "/terms" },
    openGraph: { title, description, url: "/terms", type: "website", locale: "ru_RU" },
  };
}

export default async function TermsPage() {
  const settings = await getSettings();

  return (
    <div className="w-full [overflow-wrap:anywhere] max-w-[920px] mx-auto px-5 sm:px-6 lg:px-8 py-12">
      <nav
        aria-label="Хлебные крошки"
        className="flex items-center gap-2 text-xs font-semibold text-on-surface-variant mb-6"
      >
        <Link href="/" className="hover:text-primary transition-colors">
          Главная
        </Link>
        <span className="text-outline-variant">/</span>
        <span className="text-primary">Условия бронирования</span>
      </nav>

      <h1 className="font-display text-[clamp(1.55rem,7.5vw,1.875rem)] sm:text-4xl font-bold text-on-surface tracking-tight mb-8">
        Пользовательское соглашение и условия бронирования
      </h1>

      <div className="bg-surface-container-lowest rounded-2xl p-6 sm:p-10 shadow-card flex flex-col gap-7 text-sm sm:text-base text-on-surface-variant leading-relaxed">
        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            1. Порядок бронирования туров
          </h2>
          <p>
            Отправка формы на сайте{" "}
            <strong className="text-on-surface">{settings.site_name}</strong>{" "}
            является предварительной заявкой и не обязывает вас к мгновенной
            оплате. Координатор проверяет наличие мест на выбранную дату и
            подтверждает детали маршрута в WhatsApp, Telegram или по телефону.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            2. Стоимость и оплата в грузинских лари (₾)
          </h2>
          <p>
            Все актуальные цены на сайте указаны в национальной валюте Грузии —
            лари (₾), без скрытых комиссий и сервисных сборов. Пункты,
            включенные и не включенные в стоимость (например, обеды или входные
            билеты), всегда подробно перечислены в карточке каждого маршрута.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            3. Бесплатная отмена и перенос даты
          </h2>
          <p>
            Для большинства однодневных и групповых программ действует
            бесплатная отмена или перенос поездки не позднее чем за 48 часов до
            старта. Для индивидуальных многодневных туров с бронированием отелей
            условия согласуются персонально до подтверждения заказа.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            4. Безопасность и погодные условия
          </h2>
          <p>
            На высокогорных маршрутах (Казбеги, Крестовый перевал, Сванетия)
            порядок посещения локаций может корректироваться гидом ради
            безопасности гостей при неблагоприятных погодных условиях.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            5. Контактная информация
          </h2>
          <p>
            Онлайн-поддержка работает ежедневно ({settings.contacts.working_hours || "Пн — Вс, 09:00 — 20:00"}):{" "}
            <a
              href={`mailto:${settings.contacts.email}`}
              className="text-primary font-semibold hover:underline"
            >
              {settings.contacts.email}
            </a>{" "}
            |{" "}
            <span className="font-semibold text-on-surface">
              {settings.contacts.phone}
            </span>
            .
          </p>
        </section>
      </div>
    </div>
  );
}
