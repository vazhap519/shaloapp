import type { Metadata } from "next";
import Link from "next/link";
import { getSettings } from "@/lib/api";

export const revalidate = 60;

export async function generateMetadata(): Promise<Metadata> {
  const settings = await getSettings();
  const title = "Политика конфиденциальности";
  const description = `Политика обработки персональных данных сервиса ${settings.site_name}. Защита контактов туристов при бронировании туров по Грузии.`;
  return {
    title,
    description,
    alternates: { canonical: "/privacy" },
    openGraph: { title, description, url: "/privacy", type: "website", locale: "ru_RU" },
  };
}

export default async function PrivacyPolicyPage() {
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
        <span className="text-primary">Политика конфиденциальности</span>
      </nav>

      <h1 className="font-display text-[clamp(1.55rem,7.5vw,1.875rem)] sm:text-4xl font-bold text-on-surface tracking-tight mb-8">
        Политика конфиденциальности
      </h1>

      <div className="bg-surface-container-lowest rounded-2xl p-6 sm:p-10 shadow-card flex flex-col gap-7 text-sm sm:text-base text-on-surface-variant leading-relaxed">
        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            1. Общие положения
          </h2>
          <p>
            Настоящая Политика конфиденциальности описывает порядок сбора,
            использования и защиты персональных данных пользователей сайта{" "}
            <strong className="text-on-surface">{settings.site_name}</strong>{" "}
            {settings.contacts.legal_info ? `(${settings.contacts.legal_info})` : ""}.
            Отправляя заявку на сайте, вы подтверждаете согласие с данными
            условиями.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            2. Какие данные мы собираем
          </h2>
          <p>Мы запрашиваем только минимальные контактные данные, необходимые для связи и организации поездки:</p>
          <ul className="list-disc pl-6 flex flex-col gap-1.5">
            <li>Ваше имя или обращение;</li>
            <li>Контакт для обратной связи (номер телефона, WhatsApp или имя пользователя Telegram);</li>
            <li>Выбранный маршрут, ориентировочная дата поездки, количество гостей и комментарии.</li>
          </ul>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            3. Цели обработки персональных данных
          </h2>
          <ul className="list-disc pl-6 flex flex-col gap-1.5">
            <li>Консультация по турам, расчет стоимости и подтверждение бронирования;</li>
            <li>Оперативная связь гида или координатора в удобном для вас мессенджере;</li>
            <li>Организация трансфера и согласование деталей маршрута.</li>
          </ul>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            4. Передача третьим лицам и защита данных
          </h2>
          <p>
            Мы не продаем, не публикуем и не передаем ваши контактные данные
            третьим лицам для рекламных рассылок. Доступ к заявкам имеет только
            команда координаторов и закрепленный за вашим туром гид.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            5. Хранение и удаление данных
          </h2>
          <p>
            Данные хранятся ровно столько, сколько необходимо для выполнения
            бронирования и поддержки путешественника. Вы можете в любой момент
            запросить уточнение или полное удаление ваших контактов.
          </p>
        </section>

        <section className="flex flex-col gap-2">
          <h2 className="font-display text-xl font-semibold text-on-surface">
            6. Контакты для обращений
          </h2>
          <p>
            По всем вопросам, связанным с обработкой персональных данных, пишите
            на{" "}
            <a
              href={`mailto:${settings.contacts.email}`}
              className="text-primary font-semibold hover:underline"
            >
              {settings.contacts.email}
            </a>{" "}
            или звоните по номеру{" "}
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
