"use client";
import { createContext, useContext, useState, type ReactNode } from "react";
type ActiveTour = {
  activeTourTitle: string;
  activeTourId: number;
  activeWhatsApp: string;
};
const MessengerContext = createContext<{
  activeTourTitle: string | null;
  activeTourId: number | null;
  activeWhatsApp: string | null;
  setActiveTour: (value: ActiveTour | null) => void;
}>({
  activeTourTitle: null,
  activeTourId: null,
  activeWhatsApp: null,
  setActiveTour: () => {},
});
export function MessengerProvider({ children }: { children: ReactNode }) {
  const [tour, setActiveTour] = useState<ActiveTour | null>(null);
  return (
    <MessengerContext.Provider
      value={{
        activeTourTitle: tour?.activeTourTitle ?? null,
        activeTourId: tour?.activeTourId ?? null,
        activeWhatsApp: tour?.activeWhatsApp ?? null,
        setActiveTour,
      }}
    >
      {children}
    </MessengerContext.Provider>
  );
}
export function useMessengerContext() {
  return useContext(MessengerContext);
}
export function WhatsAppLink({ href, ...props }: React.ComponentProps<"a">) {
  const { activeWhatsApp } = useMessengerContext();
  return <a {...props} href={activeWhatsApp || href} />;
}
