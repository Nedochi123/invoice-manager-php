import type { FormEvent } from 'react';
import { api } from '../api';
import { useAction } from '../hooks';
import { Problem } from '../parts';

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
    <main className="sign-in">
      <h1>Invoice manager</h1>
      <p className="quiet">Sign in to see your clients and invoices.</p>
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
        <button className="main-button" disabled={busy}>{busy ? 'Signing in…' : 'Sign in'}</button>
      </form>
    </main>
  );
}
