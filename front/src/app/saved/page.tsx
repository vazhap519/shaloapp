import { getTours } from "@/lib/api";
import { SavedTours } from "./SavedTours";

export const metadata = {
  title: "Избранное и история",
  robots: { index: false, follow: false },
};
export const revalidate = 60;

export default async function SavedPage() {
  return (
    <div className="mx-auto max-w-[1280px] px-5 sm:px-6 lg:px-12 pt-12 pb-36">
      <h1 className="font-display font-bold text-3xl sm:text-5xl">
        Избранное и история
      </h1>
      <p className="mt-3 text-on-surface-variant">
        Списки хранятся только в этом браузере.
      </p>
      <SavedTours tours={await getTours()} />
    </div>
  );
}
