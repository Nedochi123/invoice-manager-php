import styled from '@emotion/styled';
import type { FormEvent } from 'react';
import { api } from '../api';
import { useAction, useLoad } from '../hooks';
import { Empty, Loading, MainButton, Problem } from '../parts';
import { colors, onPhones } from '../theme';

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
        <Empty>No clients yet. Add one below, then you can invoice them.</Empty>
      ) : (
        <ClientList>
          {clients.map((client) => (
            <li key={client.id}>
              <strong>{client.name}</strong>
              <span>{client.email}</span>
              <span>{client.phone}</span>
            </li>
          ))}
        </ClientList>
      )}
      <h2>Add a client</h2>
      <AddForm onSubmit={add}>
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
        <MainButton disabled={adding.busy}>Add client</MainButton>
      </AddForm>
    </>
  );
}

const ClientList = styled.ul`
  list-style: none;
  border-top: 1px solid ${colors.rule};

  li {
    display: grid;
    grid-template-columns: 1.2fr 1.5fr 1fr;
    gap: 0 1rem;
    padding: 0.8rem 0;
    border-bottom: 1px solid ${colors.rule};
    overflow-wrap: anywhere;
  }

  ${onPhones} {
    li { grid-template-columns: 1fr; }
  }
`;

const AddForm = styled.form`
  max-width: 26rem;
`;
