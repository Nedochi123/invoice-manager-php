import type { FormEvent } from 'react';
import { api } from '../api';
import { useAction, useLoad } from '../hooks';
import { Loading, Problem } from '../parts';

export function Clients() {
  const { data: clients, setData, error } = useLoad(api.clients);
  const adding = useAction();

  if (error) return <Problem message={error} />;
  if (!clients) return <Loading />;

  function add(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const typed = new FormData(form);
    void adding.run(async () => {
      await api.addClient({ name: String(typed.get('name')), email: String(typed.get('email')), phone: String(typed.get('phone')) || null });
      setData(await api.clients());
      form.reset();
    });
  }

  return (
    <>
      <h1>Clients</h1>
      {clients.length === 0 ? (
        <p className="empty">No clients yet. Add one below, then you can invoice them.</p>
      ) : (
        <ul className="clients">
          {clients.map((client) => (
            <li key={client.id}>
              <strong>{client.name}</strong>
              <span>{client.email}</span>
              <span>{client.phone}</span>
            </li>
          ))}
        </ul>
      )}
      <h2>Add a client</h2>
      <form className="add-client" onSubmit={add}>
        <label>
          Name
          <input name="name" maxLength={120} required />
        </label>
        <label>
          Email
          <input name="email" type="email" maxLength={180} required />
        </label>
        <label>
          Phone (optional)
          <input name="phone" type="tel" maxLength={40} />
        </label>
        <Problem message={adding.error} />
        <button className="main-button" disabled={adding.busy}>Add client</button>
      </form>
    </>
  );
}
