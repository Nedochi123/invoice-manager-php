import type { Status } from './api';

const LABELS: Record<Status, string> = {
  draft: 'Draft',
  sent: 'Sent',
  'part-paid': 'Part-paid',
  paid: 'Paid',
  overdue: 'Overdue',
  cancelled: 'Cancelled',
};

export function StatusTag({ status }: { status: Status }) {
  return <span className={`status status-${status}`}>{LABELS[status]}</span>;
}

export function Problem({ message }: { message: string | null }) {
  return message && <p className="problem" role="alert">{message}</p>;
}

export function Loading() {
  return <p className="quiet" role="status">Loading…</p>;
}
