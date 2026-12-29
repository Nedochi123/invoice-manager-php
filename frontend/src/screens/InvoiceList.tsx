import styled from '@emotion/styled';
import { api, type Invoice, type Summary } from '../api';
import { formatDate } from '../dates';
import { useLoad } from '../hooks';
import { formatKobo } from '../money';
import { Empty, Heading, Loading, MainButtonLink, Problem, Quiet, StatusTag, Table } from '../parts';
import { colors, onPhones } from '../theme';

const loadAll = () => Promise.all([api.summary(), api.invoices()]);

export function InvoiceList() {
  const { data, error } = useLoad(loadAll);

  if (error) return <Problem message={error} />;
  if (!data) return <Loading />;
  const [summary, invoices] = data;

  return (
    <>
      <SummaryStrip summary={summary} />
      <Heading>
        <h1>Invoices</h1>
        <MainButtonLink href="#/invoices/new">New invoice</MainButtonLink>
      </Heading>
      {invoices.length === 0 ? <Empty>No invoices yet. Make your first one to start keeping track of what you are owed.</Empty> : <InvoiceTable invoices={invoices} />}
      {invoices.length === 100 && <Quiet>Showing the latest 100 invoices.</Quiet>}
    </>
  );
}

function SummaryStrip({ summary }: { summary: Summary }) {
  return (
    <Amounts>
      <div>
        <dt>Owed to you</dt>
        <dd>{formatKobo(summary.owed)}</dd>
      </div>
      <div>
        <dt>Of that, overdue</dt>
        <dd style={{ color: summary.overdue > 0 ? colors.red : undefined }}>{formatKobo(summary.overdue)}</dd>
      </div>
      <div>
        <dt>Paid this month</dt>
        <dd>{formatKobo(summary.paidThisMonth)}</dd>
      </div>
    </Amounts>
  );
}

function InvoiceTable({ invoices }: { invoices: Invoice[] }) {
  return (
    <ClickableRows>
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
              <a href={`#/invoices/${invoice.id}`}>{invoice.client.name}</a> <Quiet as="span">No. {invoice.id}</Quiet>
            </th>
            <td><StatusTag status={invoice.status} /></td>
            <td data-label="Due">{formatDate(invoice.dueOn)}</td>
            <td data-label="Total" className="number">{formatKobo(invoice.total)}</td>
            <td data-label="Owed" className="number">{invoice.status === 'draft' ? 'Not sent' : formatKobo(invoice.owed)}</td>
          </tr>
        ))}
      </tbody>
    </ClickableRows>
  );
}

const Amounts = styled.dl`
  display: grid;
  grid-template-columns: 1.4fr 1fr 1fr;
  gap: 1rem 2rem;
  align-items: end;
  margin-bottom: 1.5rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid ${colors.rule};

  dt { color: ${colors.quiet}; }
  dd { font-size: 1.4rem; font-weight: 600; line-height: 1.2; overflow-wrap: anywhere; }
  div:first-of-type dd { font-size: clamp(2rem, 6vw, 2.75rem); letter-spacing: -0.02em; }

  ${onPhones} {
    grid-template-columns: 1fr 1fr;
    div:first-of-type { grid-column: 1 / -1; }
  }
`;

const ClickableRows = styled(Table)`
  tbody tr { position: relative; }
  tbody tr:hover { background: #f8faf7; }
  tbody a { font-weight: 600; }
  tbody a::after { content: ''; position: absolute; inset: 0; } /* the whole row opens the invoice */
`;
