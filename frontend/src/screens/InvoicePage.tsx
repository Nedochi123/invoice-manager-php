import { type FormEvent, useCallback, useState } from 'react';
import { api, type Invoice } from '../api';
import { formatDate } from '../dates';
import { useAction, useLoad } from '../hooks';
import { formatKobo, parseNaira } from '../money';
import { Loading, Problem, StatusTag } from '../parts';

export function InvoicePage({ id }: { id: number }) {
  const { data: invoice, setData, error } = useLoad(useCallback(() => api.invoice(id), [id]));

  if (error) return <Problem message={error} />;
  if (!invoice) return <Loading />;

  return (
    <>
      <a href="#/">All invoices</a>
      <div className="heading">
        <h1>{invoice.client.name}</h1>
        <StatusTag status={invoice.status} />
      </div>
      <p className="quiet">Invoice {invoice.id}, due {formatDate(invoice.dueOn)}</p>
      <Lines invoice={invoice} />
      <Payments invoice={invoice} />
      <Actions invoice={invoice} onChange={setData} />
    </>
  );
}

function Lines({ invoice }: { invoice: Invoice }) {
  return (
    <table className="lines">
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
    </table>
  );
}

function Payments({ invoice }: { invoice: Invoice }) {
  return (
    <dl className="totals">
      <div>
        <dt>Total</dt>
        <dd>{formatKobo(invoice.total)}</dd>
      </div>
      {invoice.payments.map((payment, index) => (
        <div key={index} className="quiet">
          <dt>Paid {formatDate(payment.paidOn)}</dt>
          <dd>−{formatKobo(payment.amount)}</dd>
        </div>
      ))}
      <div className="owed">
        <dt>Owed</dt>
        <dd>{formatKobo(invoice.owed)}</dd>
      </div>
    </dl>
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
    <section className="actions">
      {status === 'draft' && (
        <div className="buttons">
          <button className="main-button" disabled={busy} onClick={() => run(async () => onChange(await api.sendInvoice(invoice.id)))}>Mark as sent</button>
          <a className="button" href={`#/invoices/${invoice.id}/edit`}>Edit</a>
        </div>
      )}
      {status === 'draft' && <p className="quiet">This does not email the client. Once marked as sent, the invoice can no longer be edited.</p>}
      {canPay && (
        <form className="pay" onSubmit={pay}>
          <label>
            Payment received (₦)
            <input name="amount" inputMode="decimal" autoComplete="off" required />
          </label>
          <button className="main-button" disabled={busy}>Record payment</button>
        </form>
      )}
      <Problem message={error} />
      {canCancel && !confirming && <button className="link danger" onClick={() => setConfirming(true)}>Cancel this invoice</button>}
      {canCancel && confirming && (
        <div className="confirm">
          <p>Cancel this invoice? This cannot be undone.</p>
          <div className="buttons">
            <button className="button danger" disabled={busy} onClick={() => run(async () => onChange(await api.cancelInvoice(invoice.id)))}>Yes, cancel it</button>
            <button className="button" autoFocus onClick={() => setConfirming(false)}>Keep it</button>
          </div>
        </div>
      )}
    </section>
  );
}
