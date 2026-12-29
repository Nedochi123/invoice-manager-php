import { useCallback, useEffect, useState } from 'react';

/** The part of the address after "#", such as "/invoices/2". */
export function useRoute(): string {
  const read = () => window.location.hash.slice(1) || '/';
  const [route, setRoute] = useState(read);

  useEffect(() => {
    const update = () => {
      setRoute(read());
      window.scrollTo(0, 0);
    };
    window.addEventListener('hashchange', update);
    return () => window.removeEventListener('hashchange', update);
  }, []);

  return route;
}

export function goTo(route: string): void {
  window.location.hash = route;
}

/** Loads something when a screen opens. `load` must not change between renders. */
export function useLoad<T>(load: () => Promise<T>) {
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let current = true; // ignore the answer if the person has already moved to another screen
    load().then(
      (answer) => current && setData(answer),
      (problem: Error) => current && setError(problem.message),
    );
    return () => {
      current = false;
    };
  }, [load]);

  return { data, setData, error };
}

/** Runs something the person asked for: one at a time, keeping the message if it is refused. */
export function useAction() {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const run = useCallback(async (action: () => Promise<void>) => {
    setBusy(true);
    setError(null);
    try {
      await action();
    } catch (problem) {
      setError((problem as Error).message);
    } finally {
      setBusy(false);
    }
  }, []);

  return { busy, error, setError, run };
}
