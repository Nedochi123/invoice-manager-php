import { type FormEvent, useCallback, useRef, useState } from 'react';
import { api, type Client, type Invoice, type InvoiceInput } from '../api';
import { daysFromNow } from '../dates';
import { goTo, useAction, useLoad } from '../hooks';
import { formatKobo, parseNaira } from '../money';
import { Loading, Problem } from '../parts';

/** A line while it is being typed: still text, because "12." is not a number yet. */
interface TypedLine {
  key: number;
  description: string;
  quantity: string;
  price: string;
}

export function NewInvoice() {
  const { data: clients, error } = useLoad(api.clients);
  const clientId = useRef<HTMLSelectElement>(null);

  if (error) return <Problem message={error} />;
  if (!clients) return <Loading />;
  if (clients.length === 0) return <p className="empty">An invoice needs a client. <a href="#/clients">Add your first client</a></p>;

  return (
    <>
      <h1>New invoice</h1>
      <Form dueOn={daysFromNow(14)} lines={[]} save={(invoice) => api.createInvoice(Number(clientId.current!.value), invoice)}>
        <label>
          Client
          <select ref={clientId}>
            {clients.map((client: Client) => <option key={client.id} value={client.id}>{client.name}</option>)}
          </select>
        </label>
      </Form>
    </>
  );
}

export function EditInvoice({ id }: { id: number }) {
  const { data: invoice, error } = useLoad(useCallback(() => api.invoice(id), [id]));

  if (error) return <Problem message={error} />;
  if (!invoice) return <Loading />;
  if (invoice.status !== 'draft') return <p>Only a draft can be edited. <a href={`#/invoices/${id}`}>Back to the invoice</a></p>;

  return (
    <>
      <h1>Edit invoice {id} for {invoice.client.name}</h1>
      <Form dueOn={invoice.dueOn} lines={invoice.lines} save={(changed) => api.editInvoice(id, changed)} />
    </>
  );
}

interface FormProps extends InvoiceInput {
  save: (invoice: InvoiceInput) => Promise<Invoice>;
  children?: React.ReactNode;
}

function Form({ dueOn, lines: savedLines, save, children }: FormProps) {
  const nextKey = useRef(savedLines.length + 1);
  const [lines, setLines] = useState<TypedLine[]>(() =>
    savedLines.length === 0
      ? [blankLine(0)]
      : savedLines.map((line, key) => ({ key, description: line.description, quantity: String(line.quantity), price: formatKobo(line.unitPrice).slice(1) })),
  );
  const { busy, error, setError, run } = useAction();
  const total = lines.reduce((sum, line) => sum + (Number(line.quantity) || 0) * (parseNaira(line.price) ?? 0), 0);

  const change = (key: number, field: Partial<TypedLine>) => setLines(lines.map((line) => (line.key === key ? { ...line, ...field } : line)));

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const badPrice = lines.findIndex((line) => parseNaira(line.price) === null);
    if (badPrice !== -1) return setError(`Check the price on line ${badPrice + 1}. Type it like 25,000 or 25,000.50.`);

    const invoice = {
      dueOn: String(new FormData(event.currentTarget).get('dueOn')),
      lines: lines.map((line) => ({ description: line.description, quantity: Number(line.quantity), unitPrice: parseNaira(line.price)! })),
    };
    void run(async () => goTo(`/invoices/${(await save(invoice)).id}`));
  }

  return (
    <form className="invoice-form" onSubmit={submit}>
      <div className="fields">
        {children}
        <label>
          Due date
          <input name="dueOn" type="date" defaultValue={dueOn} required />
        </label>
      </div>
      {lines.map((line, index) => (
        <fieldset key={line.key} className="line">
          <legend>Line {index + 1}</legend>
          <label>
            Description
            <input value={line.description} maxLength={200} required onChange={(event) => change(line.key, { description: event.target.value })} />
          </label>
          <label>
            Quantity
            <input type="number" min={1} max={100000} value={line.quantity} required onChange={(event) => change(line.key, { quantity: event.target.value })} />
          </label>
          <label>
            Unit price (₦)
            <input inputMode="decimal" value={line.price} required onChange={(event) => change(line.key, { price: event.target.value })} />
          </label>
          {lines.length > 1 && (
            <button type="button" className="link danger" aria-label={`Remove line ${index + 1}`} onClick={() => setLines(lines.filter((other) => other.key !== line.key))}>
              Remove
            </button>
          )}
        </fieldset>
      ))}
      <button type="button" className="button" disabled={lines.length >= 100} onClick={() => setLines([...lines, blankLine(nextKey.current++)])}>Add a line</button>
      <p className="form-total">Total <strong>{formatKobo(total)}</strong></p>
      <Problem message={error} />
      <button className="main-button" disabled={busy}>{busy ? 'Saving…' : 'Save as draft'}</button>
    </form>
  );
}

function blankLine(key: number): TypedLine {
  return { key, description: '', quantity: '1', price: '' };
}
