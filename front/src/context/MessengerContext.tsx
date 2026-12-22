"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";

interface MessengerContextValue {
  activeTourTitle: string | null;
  activeTourId: number | null;
  setActiveTour: (title: string | null, tourId?: number | null) => void;
}

const MessengerContext = createContext<MessengerContextValue>({
  activeTourTitle: null,
  activeTourId: null,
  setActiveTour: () => {},
});

export function MessengerProvider({ children }: { children: ReactNode }) {
  const [activeTourTitle, setActiveTourTitle] = useState<string | null>(null);
  const [activeTourId, setActiveTourId] = useState<number | null>(null);

  const setActiveTour = useCallback(
    (title: string | null, tourId?: number | null) => {
      setActiveTourTitle(title);
      setActiveTourId(tourId ?? null);
    },
    []
  );

  const value = useMemo(
    () => ({
      activeTourTitle,
      activeTourId,
      setActiveTour,
    }),
    [activeTourTitle, activeTourId, setActiveTour]
  );

  return (
    <MessengerContext.Provider value={value}>
      {children}
    </MessengerContext.Provider>
  );
}

export function useMessengerContext(): MessengerContextValue {
  return useContext(MessengerContext);
}

export function TourMessengerBridge({
  tourTitle,
  tourId,
}: {
  tourTitle: string;
  tourId?: number;
}) {
  const { setActiveTour } = useMessengerContext();

  useEffect(() => {
    setActiveTour(tourTitle, tourId ?? null);
    return () => {
      setActiveTour(null, null);
    };
  }, [tourTitle, tourId, setActiveTour]);

  return null;
}
