import { useEffect, useState } from 'react';
import { api, SIGNED_OUT } from './api';
import { useRoute } from './hooks';
import { Loading, Problem } from './parts';
import { Clients } from './screens/Clients';
import { EditInvoice, NewInvoice } from './screens/InvoiceForm';
import { InvoiceList } from './screens/InvoiceList';
import { InvoicePage } from './screens/InvoicePage';
import { SignIn } from './screens/SignIn';

export function App() {
  const [email, setEmail] = useState<string | null>(null);
  const [checking, setChecking] = useState(true);
  const [problem, setProblem] = useState<string | null>(null);
  const route = useRoute();

  useEffect(() => {
    const signedOut = () => setEmail(null);
    window.addEventListener(SIGNED_OUT, signedOut);
    api
      .me()
      .then((me) => setEmail(me.email))
      .catch((error) => error.status !== 401 && setProblem(error.message))
      .finally(() => setChecking(false));
    return () => window.removeEventListener(SIGNED_OUT, signedOut);
  }, []);

  if (checking) return <Loading />;
  if (problem) return <Problem message={problem} />;
  if (email === null) return <SignIn onSignedIn={setEmail} />;

  const onClients = route === '/clients';

  return (
    <>
      <header className="top">
        <a className="name" href="#/">Invoice manager</a>
        <nav>
          <a href="#/" aria-current={onClients ? undefined : 'page'}>Invoices</a>
          <a href="#/clients" aria-current={onClients ? 'page' : undefined}>Clients</a>
        </nav>
        <button className="link" onClick={() => api.signOut().then(() => setEmail(null), () => setProblem('Could not sign out. Reload the page and try again.'))}>
          Sign out
        </button>
      </header>
      <main>
        <Screen route={route} />
      </main>
    </>
  );
}

function Screen({ route }: { route: string }) {
  const [, id, edit] = /^\/invoices\/(\d+)(\/edit)?$/.exec(route) ?? [];

  // The key makes React start afresh for each invoice, so one never shows another's details.
  if (id && edit) return <EditInvoice key={id} id={Number(id)} />;
  if (id) return <InvoicePage key={id} id={Number(id)} />;
  if (route === '/clients') return <Clients />;
  if (route === '/invoices/new') return <NewInvoice />;
  if (route === '/') return <InvoiceList />;

  return <p>This page does not exist. <a href="#/">Go to your invoices</a></p>;
}
