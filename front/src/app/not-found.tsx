import Link from "next/link";
import { ArrowRightIcon } from "@/components/Icons";

export default function NotFound() {
  return (
    <section className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 py-24 flex flex-col items-center text-center gap-5">
      <span className="px-4 py-1.5 rounded-full bg-primary-fixed text-primary text-xs font-bold uppercase tracking-[0.08em]">
        Ошибка 404
      </span>
      <h1 className="font-display text-4xl sm:text-5xl font-bold text-on-surface">
        Страница не найдена
      </h1>
      <p className="text-base text-on-surface-variant max-w-md leading-relaxed">
        Возможно, этот тур был обновлен или ссылка устарела. Вернитесь на
        главную страницу, чтобы выбрать актуальный маршрут по Грузии.
      </p>
      <Link
        href="/"
        className="mt-2 inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-primary text-on-primary font-display text-sm font-semibold hover:bg-primary-container transition-colors shadow-md"
      >
        <span>Вернуться на главную</span>
        <ArrowRightIcon className="w-4 h-4" />
      </Link>
      <Link className="underline" href="/#tours">Посмотреть туры</Link>
    </section>
  );
}
