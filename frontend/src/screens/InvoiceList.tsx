import { api, type Invoice, type Summary } from '../api';
import { formatDate } from '../dates';
import { useLoad } from '../hooks';
import { formatKobo } from '../money';
import { Loading, Problem, StatusTag } from '../parts';

const loadAll = () => Promise.all([api.summary(), api.invoices()]);

export function InvoiceList() {
  const { data, error } = useLoad(loadAll);

  if (error) return <Problem message={error} />;
  if (!data) return <Loading />;
  const [summary, invoices] = data;

  return (
    <>
      <SummaryStrip summary={summary} />
      <div className="heading">
        <h1>Invoices</h1>
        <a className="main-button" href="#/invoices/new">New invoice</a>
      </div>
      {invoices.length === 0 ? <p className="empty">No invoices yet. Make your first one to start keeping track of what you are owed.</p> : <Table invoices={invoices} />}
      {invoices.length === 100 && <p className="quiet">Showing the latest 100 invoices.</p>}
    </>
  );
}

function SummaryStrip({ summary }: { summary: Summary }) {
  return (
    <dl className="summary">
      <div>
        <dt>Owed to you</dt>
        <dd>{formatKobo(summary.owed)}</dd>
      </div>
      <div className={summary.overdue > 0 ? 'late' : undefined}>
        <dt>Of that, overdue</dt>
        <dd>{formatKobo(summary.overdue)}</dd>
      </div>
      <div>
        <dt>Paid this month</dt>
        <dd>{formatKobo(summary.paidThisMonth)}</dd>
      </div>
    </dl>
  );
}

function Table({ invoices }: { invoices: Invoice[] }) {
  return (
    <table className="invoices">
      <thead>
        <tr>
          <th scope="col">Client</th>
          <th scope="col">Status</th>
          <th scope="col">Due</th>
          <th scope="col" className="number">Total</th>
          <th scope="col" className="number">Owed</th>
        </tr>
      </thead>
      <tbody>
        {invoices.map((invoice) => (
          <tr key={invoice.id}>
            <th scope="row">
              <a href={`#/invoices/${invoice.id}`}>{invoice.client.name}</a> <span className="quiet">No. {invoice.id}</span>
            </th>
            <td><StatusTag status={invoice.status} /></td>
            <td data-label="Due">{formatDate(invoice.dueOn)}</td>
            <td data-label="Total" className="number">{formatKobo(invoice.total)}</td>
            <td data-label="Owed" className="number">{invoice.status === 'draft' ? 'Not sent' : formatKobo(invoice.owed)}</td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}
