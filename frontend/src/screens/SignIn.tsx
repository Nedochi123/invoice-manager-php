import styled from '@emotion/styled';
import type { FormEvent } from 'react';
import { api } from '../api';
import { useAction } from '../hooks';
import { Main, MainButton, Problem, Quiet } from '../parts';

export function SignIn({ onSignedIn }: { onSignedIn: (email: string) => void }) {
  const { busy, error, run } = useAction();

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    void run(async () => {
      const me = await api.signIn(String(form.get('email')), String(form.get('password')));
      onSignedIn(me.email);
    });
  }

  return (
    <Page>
      <h1>Invoice manager</h1>
      <Quiet>Sign in to see your clients and invoices.</Quiet>
      <form onSubmit={submit}>
        <label>
          Email
          <input name="email" type="email" autoComplete="username" required autoFocus />
        </label>
        <label>
          Password
          <input name="password" type="password" autoComplete="current-password" required />
        </label>
        <Problem message={error} />
        <MainButton disabled={busy}>{busy ? 'Signing in…' : 'Sign in'}</MainButton>
      </form>
    </Page>
  );
}

const Page = styled(Main)`
  max-width: 24rem;
  padding-top: 14vh;
`;
