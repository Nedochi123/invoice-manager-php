import styled from '@emotion/styled';
import { useEffect, useState } from 'react';
import { api, SIGNED_OUT } from './api';
import { useRoute } from './hooks';
import { Loading, Main, Problem, TextButton } from './parts';
import { Clients } from './screens/Clients';
import { EditInvoice, NewInvoice } from './screens/InvoiceForm';
import { InvoiceList } from './screens/InvoiceList';
import { InvoicePage } from './screens/InvoicePage';
import { SignIn } from './screens/SignIn';
import { colors, onPhones, sidePadding } from './theme';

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

  if (checking) return <Main><Loading /></Main>;
  if (problem) return <Main><Problem message={problem} /></Main>;
  if (email === null) return <SignIn onSignedIn={setEmail} />;

  const onClients = route === '/clients';

  return (
    <>
      <Header>
        <Name href="#/">Invoice manager</Name>
        <nav>
          <a href="#/" aria-current={onClients ? undefined : 'page'}>Invoices</a>
          <a href="#/clients" aria-current={onClients ? 'page' : undefined}>Clients</a>
        </nav>
        <TextButton onClick={() => api.signOut().then(() => setEmail(null), () => setProblem('Could not sign out. Reload the page and try again.'))}>
          Sign out
        </TextButton>
      </Header>
      <Main>
        <Screen route={route} />
      </Main>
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

const Header = styled.header`
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem 2rem;
  padding: 0.75rem ${sidePadding};
  background: ${colors.green};

  a, button { color: #fff; }
  :focus-visible { outline-color: #fff; }
  nav { display: flex; gap: 1.25rem; margin-right: auto; }
  nav a { padding: 0.5rem 0; text-decoration: none; }
  nav a[aria-current] { box-shadow: inset 0 -2px #fff; }

  ${onPhones} {
    row-gap: 0;
    nav { order: 1; width: 100%; }
  }
`;

const Name = styled.a`
  font-weight: 700;
  text-decoration: none;

  ${onPhones} { margin-right: auto; }
`;
