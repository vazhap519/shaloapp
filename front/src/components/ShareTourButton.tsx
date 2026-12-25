"use client";
import { useRef, useState } from "react";
import {
  CloseIcon,
  ShareIcon,
  WhatsAppIcon,
  TelegramIcon,
} from "@/components/Icons";

export function ShareTourButton({
  title,
  slug,
}: {
  title: string;
  slug: string;
}) {
  const dialog = useRef<HTMLDialogElement>(null);
  const [url, setUrl] = useState("");
  const [status, setStatus] = useState("");
  const [native, setNative] = useState(false);
  const u = encodeURIComponent(url);
  const text = encodeURIComponent(title);
  const links = [
    [
      "WhatsApp",
      "https://wa.me/?text=" + encodeURIComponent(title + "\n" + url),
      <WhatsAppIcon key="wa" className="size-5" />,
    ],
    [
      "Telegram",
      "https://t.me/share/url?url=" + u + "&text=" + text,
      <TelegramIcon key="tg" className="size-5" />,
    ],
    ["Facebook", "https://www.facebook.com/sharer/sharer.php?u=" + u, "f"],
    ["VK", "https://vk.com/share.php?url=" + u + "&title=" + text, "VK"],
  ] as const;
  const action =
    "flex min-h-12 gap-2 items-center justify-center bg-surface-container-low hover:bg-surface-container rounded-2xl text-sm font-semibold cursor-pointer";
  return (
    <>
      <button
        type="button"
        aria-label="Поделиться туром"
        aria-haspopup="dialog"
        className="inline-flex items-center gap-2 px-4 min-h-11 rounded-full bg-surface-container-low hover:bg-surface-container text-sm font-semibold cursor-pointer"
        onClick={() => {
          setUrl(
            new URL(
              "/tours/" + encodeURIComponent(slug),
              window.location.origin,
            ).href,
          );
          setNative(typeof navigator.share === "function");
          setStatus("");
          dialog.current?.showModal();
        }}
      >
        <ShareIcon className="size-5 text-primary" />
        Поделиться
      </button>
      <dialog
        aria-label="Поделиться туром"
        className="m-auto w-[min(26rem,92vw)] max-h-[85dvh] rounded-3xl shadow-card-hover bg-surface-container-lowest text-on-surface backdrop:bg-black/55"
        ref={dialog}
        onClick={(e) => {
          if (e.target === e.currentTarget) dialog.current?.close();
        }}
      >
        <div className="p-5 sm:p-6">
          <div className="flex justify-between items-center">
            <h2 className="font-display text-xl font-bold">Поделиться туром</h2>
            <button
              type="button"
              aria-label="Закрыть"
              className="grid size-11 place-items-center rounded-full bg-surface-container-low cursor-pointer"
              onClick={() => dialog.current?.close()}
            >
              <CloseIcon className="size-5" />
            </button>
          </div>
          <p className="mt-2 mb-5 text-sm text-on-surface-variant break-words">
            {title}
          </p>
          <div className="grid grid-cols-2 gap-2">
            {links.map(([name, href, icon]) => (
              <a
                key={name}
                href={href}
                target="_blank"
                rel="noopener noreferrer"
                className={action}
              >
                <span aria-hidden className="font-bold text-secondary">
                  {icon}
                </span>
                {name}
              </a>
            ))}
          </div>
          <button
            type="button"
            className="mt-4 min-h-12 w-full rounded-full bg-primary text-on-primary cursor-pointer text-sm font-semibold"
            onClick={async () => {
              try {
                await navigator.clipboard.writeText(url);
                setStatus("Ссылка скопирована");
              } catch {
                setStatus("Скопируйте ссылку вручную");
              }
            }}
          >
            Скопировать ссылку
          </button>
          {native && (
            <button
              type="button"
              className={action + " mt-2 w-full"}
              onClick={async () => {
                try {
                  await navigator.share({ title, text: title, url });
                  dialog.current?.close();
                } catch (e) {
                  if (!(e instanceof Error && e.name === "AbortError"))
                    setStatus("Скопируйте ссылку вручную");
                }
              }}
            >
              Ещё варианты
            </button>
          )}
          <p role="status" className="text-center text-sm text-secondary mt-2">
            {status}
          </p>
          {status.includes("вручную") && (
            <input
              className="w-full p-2 bg-surface-container-low"
              aria-label="Ссылка на тур"
              readOnly
              value={url}
              onFocus={(e) => e.target.select()}
            />
          )}
        </div>
      </dialog>
    </>
  );
}
