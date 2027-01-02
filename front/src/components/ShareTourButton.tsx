"use client";
import { useRef, useState } from "react";
import { CloseIcon, ShareIcon, WhatsAppIcon, TelegramIcon, CopyIcon } from "@/components/Icons";
import { SITE_URL } from "@/lib/env";

type Props = { title: string; slug: string };
function shareUrl(slug: string) {
  return new URL("/tours/" + encodeURIComponent(slug), SITE_URL).href;
}
function linksFor(title: string, url: string) {
  const u = encodeURIComponent(url), text = encodeURIComponent(title);
  const message = encodeURIComponent(title + "\n" + url);
  return [
    ["WhatsApp", "https://wa.me/?text=" + message, "#08654B", <WhatsAppIcon key="wa" className="size-5" />],
    ["Telegram", "https://t.me/share/url?url=" + u + "&text=" + text, "#005B89", <TelegramIcon key="tg" className="size-5" />],
    ["Facebook", "https://www.facebook.com/sharer/sharer.php?u=" + u, "#155EC4", "f"],
    ["ВКонтакте", "https://vk.com/share.php?url=" + u + "&title=" + text, "#005ABB", "VK"],
    ["Одноклассники", "https://connect.ok.ru/offer?url=" + u, "#B95700", "OK"],
    ["Viber", "viber://forward?text=" + message, "#7360F2", "V"],
    ["X (Twitter)", "https://twitter.com/intent/tweet?url=" + u + "&text=" + text, "#171717", "𝕏"],
  ] as const;
}
function ShareActions({ title, slug }: Props) {
  const url = shareUrl(slug);
  const [status, setStatus] = useState("");
  return <>
    <div className="flex flex-wrap gap-2 sm:gap-3">
      {linksFor(title, url).map(([name, href, color, icon]) => (
        <a key={name} href={href} target={name === "Viber" ? undefined : "_blank"} rel="noopener noreferrer" className="inline-flex items-center gap-2 min-h-11 px-3 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-xs sm:text-sm font-semibold transition-colors">
          <span aria-hidden="true" style={{ backgroundColor: color }} className="grid size-8 shrink-0 place-items-center rounded-full text-white font-bold">{icon}</span>{name}
        </a>
      ))}
      <button type="button" className="inline-flex items-center gap-2 min-h-11 px-3 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-sm font-semibold cursor-pointer" onClick={async () => {
        try { await navigator.clipboard.writeText(url); setStatus("Ссылка скопирована"); }
        catch { setStatus("Скопируйте ссылку вручную"); }
      }}><CopyIcon className="size-5" /> Скопировать ссылку</button>
    </div>
    <p role="status" className="text-sm text-secondary">{status}</p>
    {status.includes("вручную") && <input aria-label="Ссылка на тур" readOnly value={url} onFocus={e => e.target.select()} className="w-full min-w-0 p-2 rounded-lg bg-surface-container-low" />}
  </>;
}
export function TourShareBar(props: Props) {
  return <section aria-label="Поделиться туром с друзьями" className="w-full max-w-[1280px] mx-auto px-5 sm:px-6 lg:px-12 pb-8">
    <div className="rounded-2xl bg-surface-container-lowest shadow-card p-4 sm:p-5 flex flex-col gap-3">
      <h2 className="font-display text-lg font-bold">Поделиться туром с друзьями</h2>
      <ShareActions {...props} />
    </div>
  </section>;
}
export function ShareTourButton(props: Props) {
  const dialog = useRef<HTMLDialogElement>(null);
  const [native, setNative] = useState(false);
  return <>
    <button type="button" aria-label="Поделиться туром" aria-haspopup="dialog" className="inline-flex items-center gap-2 px-4 min-h-11 rounded-full bg-surface-container-low hover:bg-surface-container text-sm font-semibold cursor-pointer" onClick={() => { setNative(typeof navigator.share === "function"); dialog.current?.showModal(); }}><ShareIcon className="size-5 text-primary" /> Поделиться</button>
    <dialog ref={dialog} aria-label="Поделиться туром" className="m-auto w-[min(30rem,92vw)] max-h-[85dvh] overflow-y-auto rounded-3xl shadow-card-hover bg-surface-container-lowest text-on-surface backdrop:bg-black/55" onClick={e => { if (e.target === e.currentTarget) dialog.current?.close(); }}>
      <div className="p-5 sm:p-6 flex flex-col gap-4">
        <div className="flex justify-between items-center gap-2"><h2 className="font-display text-xl font-bold">Поделиться туром</h2><button type="button" aria-label="Закрыть" className="grid size-11 place-items-center rounded-full bg-surface-container-low cursor-pointer" onClick={() => dialog.current?.close()}><CloseIcon className="size-5" /></button></div>
        <p className="text-sm text-on-surface-variant break-words">{props.title}</p>
        <ShareActions {...props} />
        {native && <button type="button" className="min-h-12 rounded-xl bg-surface-container-low cursor-pointer" onClick={async () => { try { await navigator.share({ title: props.title, text: props.title, url: shareUrl(props.slug) }); dialog.current?.close(); } catch { /* Copy and direct links remain available. */ } }}>Ещё варианты</button>}
      </div>
    </dialog>
  </>;
}
