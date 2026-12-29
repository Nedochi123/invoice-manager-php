import styled from '@emotion/styled';
import { type FormEvent, useCallback, useState } from 'react';
import { api, type Invoice } from '../api';
import { formatDate } from '../dates';
import { useAction, useLoad } from '../hooks';
import { formatKobo, parseNaira } from '../money';
import { Button, ButtonLink, Buttons, Heading, Loading, MainButton, Problem, Quiet, StatusTag, Table, TextButton } from '../parts';
import { colors, onPhones } from '../theme';

export function InvoicePage({ id }: { id: number }) {
  const { data: invoice, setData, error } = useLoad(useCallback(() => api.invoice(id), [id]));

  if (error) return <Problem message={error} />;
  if (!invoice) return <Loading />;

  return (
    <>
      <a href="#/">All invoices</a>
      <Heading>
        <h1>{invoice.client.name}</h1>
        <StatusTag status={invoice.status} />
      </Heading>
      <Quiet>Invoice {invoice.id}, due {formatDate(invoice.dueOn)}</Quiet>
      <Lines invoice={invoice} />
      <Payments invoice={invoice} />
      <Actions invoice={invoice} onChange={setData} />
    </>
  );
}

function Lines({ invoice }: { invoice: Invoice }) {
  return (
    <LineTable>
      <thead>
        <tr>
          <th scope="col">Description</th>
          <th scope="col" className="number">Quantity</th>
          <th scope="col" className="number">Unit price</th>
          <th scope="col" className="number">Amount</th>
        </tr>
      </thead>
      <tbody>
        {invoice.lines.map((line, index) => (
          <tr key={index}>
            <td>{line.description}</td>
            <td className="number" data-label="Quantity">{line.quantity}</td>
            <td className="number" data-label="Unit price">{formatKobo(line.unitPrice)}</td>
            <td className="number" data-label="Amount">{formatKobo(line.total)}</td>
          </tr>
        ))}
      </tbody>
    </LineTable>
  );
}

function Payments({ invoice }: { invoice: Invoice }) {
  return (
    <Totals>
      <div>
        <dt>Total</dt>
        <dd>{formatKobo(invoice.total)}</dd>
      </div>
      {invoice.payments.map((payment, index) => (
        <div key={index} className="payment">
          <dt>Paid {formatDate(payment.paidOn)}</dt>
          <dd>−{formatKobo(payment.amount)}</dd>
        </div>
      ))}
      <div className="owed">
        <dt>Owed</dt>
        <dd>{formatKobo(invoice.owed)}</dd>
      </div>
    </Totals>
  );
}

function Actions({ invoice, onChange }: { invoice: Invoice; onChange: (invoice: Invoice) => void }) {
  const { busy, error, setError, run } = useAction();
  const [confirming, setConfirming] = useState(false);
  const { status } = invoice;
  const canPay = status === 'sent' || status === 'part-paid' || status === 'overdue';
  const canCancel = status !== 'cancelled' && invoice.payments.length === 0 && status !== 'paid';

  function pay(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const amount = parseNaira(String(new FormData(form).get('amount')));
    if (!amount) return setError('Enter an amount above zero, such as 25,000.');
    void run(async () => {
      onChange(await api.pay(invoice.id, amount));
      form.reset();
    });
  }

  return (
    <ActionArea>
      {status === 'draft' && (
        <Buttons>
          <MainButton disabled={busy} onClick={() => run(async () => onChange(await api.sendInvoice(invoice.id)))}>Mark as sent</MainButton>
          <ButtonLink href={`#/invoices/${invoice.id}/edit`}>Edit</ButtonLink>
        </Buttons>
      )}
      {status === 'draft' && <Quiet>This does not email the client. Once marked as sent, the invoice can no longer be edited.</Quiet>}
      {canPay && (
        <PaymentForm onSubmit={pay}>
          <label>
            Payment received (₦)
            <input name="amount" inputMode="decimal" autoComplete="off" required />
          </label>
          <MainButton disabled={busy}>Record payment</MainButton>
        </PaymentForm>
      )}
      <Problem message={error} />
      {canCancel && !confirming && <TextButton onClick={() => setConfirming(true)}>Cancel this invoice</TextButton>}
      {canCancel && confirming && (
        <Confirm>
          <p>Cancel this invoice? This cannot be undone.</p>
          <Buttons>
            <Button danger disabled={busy} onClick={() => run(async () => onChange(await api.cancelInvoice(invoice.id)))}>Yes, cancel it</Button>
            <Button autoFocus onClick={() => setConfirming(false)}>Keep it</Button>
          </Buttons>
        </Confirm>
      )}
    </ActionArea>
  );
}

const LineTable = styled(Table)`
  ${onPhones} {
    td:first-of-type { grid-column: 1 / -1; font-weight: 600; }
  }
`;

const Totals = styled.dl`
  justify-self: end;
  width: min(100%, 22rem);
  display: grid;
  gap: 0.4rem;
  padding: 0 1rem;

  div { display: flex; justify-content: space-between; gap: 1rem; }
  .payment { color: ${colors.quiet}; }
  .owed { padding-top: 0.5rem; border-top: 1px solid ${colors.field}; font-size: 1.25rem; font-weight: 700; }
`;

const ActionArea = styled.section`
  display: grid;
  gap: 1rem;
  justify-items: start;
  margin-top: 1rem;
  padding-top: 1.5rem;
  border-top: 1px solid ${colors.rule};
`;

const PaymentForm = styled.form`
  grid-template-columns: minmax(0, 14rem) auto;
  align-items: end;
`;

const Confirm = styled.div`
  display: grid;
  gap: 0.75rem;
`;
