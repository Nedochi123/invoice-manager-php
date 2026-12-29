import { css } from '@emotion/react';
import styled from '@emotion/styled';
import type { Status } from './api';
import { colors, onPhones, sidePadding } from './theme';

const STATUSES: Record<Status, { label: string; background: string; color: string }> = {
  draft: { label: 'Draft', background: '#e6eae6', color: '#414c45' },
  sent: { label: 'Sent', background: '#dfe9f5', color: '#1f4c7c' },
  'part-paid': { label: 'Part-paid', background: '#fbeccb', color: '#6d4a00' },
  paid: { label: 'Paid', background: '#d8eee2', color: '#0f4e38' },
  overdue: { label: 'Overdue', background: '#f9dfd9', color: '#8c2516' },
  cancelled: { label: 'Cancelled', background: '#e6eae6', color: '#414c45' },
};

const Tag = styled.span<{ status: Status }>`
  display: inline-block;
  padding: 0.1rem 0.6rem;
  border-radius: 4px;
  font-size: 0.875rem;
  font-weight: 600;
  white-space: nowrap;
  background: ${({ status }) => STATUSES[status].background};
  color: ${({ status }) => STATUSES[status].color};
  text-decoration: ${({ status }) => (status === 'cancelled' ? 'line-through' : 'none')};
`;

export function StatusTag({ status }: { status: Status }) {
  return <Tag status={status}>{STATUSES[status].label}</Tag>;
}

const ProblemText = styled.p`
  color: ${colors.red};
  font-weight: 600;
`;

export function Problem({ message }: { message: string | null }) {
  return message && <ProblemText role="alert">{message}</ProblemText>;
}

export const Quiet = styled.p`
  color: ${colors.quiet};
`;

export function Loading() {
  return <Quiet role="status">Loading…</Quiet>;
}

export const Empty = styled.p`
  padding: 2rem 0;
  max-width: 45ch;
`;

export const Main = styled.main`
  max-width: 60rem;
  margin: 0 auto;
  padding: 2rem ${sidePadding} 5rem;
  display: grid;
  gap: 1rem;

  > a { justify-self: start; }
`;

export const Heading = styled.div`
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
`;

/* Buttons. The same looks are used for links that act like buttons. */

const buttonLook = css`
  display: inline-block;
  min-height: 2.75rem;
  padding: 0.5rem 1.1rem;
  border: 1px solid ${colors.field};
  border-radius: 6px;
  background: ${colors.paper};
  color: ${colors.ink};
  text-decoration: none;
  cursor: pointer;

  &:hover { border-color: ${colors.ink}; }
`;

const mainLook = css`
  ${buttonLook}
  background: ${colors.green};
  border-color: ${colors.green};
  color: #fff;
  font-weight: 600;

  &:hover { background: ${colors.greenDark}; border-color: ${colors.greenDark}; }
`;

export const Button = styled.button<{ danger?: boolean }>`
  ${buttonLook}
  ${({ danger }) => danger && `color: ${colors.red};`}
`;
export const ButtonLink = styled.a(buttonLook);
export const MainButton = styled.button(mainLook);
export const MainButtonLink = styled.a(mainLook);

export const TextButton = styled.button`
  min-height: 2.75rem;
  padding: 0;
  border: 0;
  background: none;
  color: ${colors.red};
  text-decoration: underline;
  text-underline-offset: 0.2em;
  cursor: pointer;
`;

export const Buttons = styled.div`
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
`;

/** On phones each row becomes a small block, and cells show their data-label beside the value. */
export const Table = styled.table`
  width: 100%;
  border-collapse: collapse;
  background: ${colors.paper};
  border: 1px solid ${colors.rule};
  border-radius: 6px;

  th, td { padding: 0.8rem 1rem; text-align: left; font-weight: 400; overflow-wrap: anywhere; }
  thead th { color: ${colors.quiet}; font-size: 0.875rem; }
  tbody tr { border-top: 1px solid ${colors.rule}; }
  .number { text-align: right; }

  ${onPhones} {
    &, tbody { display: block; }
    thead { position: absolute; clip-path: inset(50%); width: 1px; height: 1px; overflow: hidden; }
    tbody tr { display: grid; grid-template-columns: 1fr auto; gap: 0.15rem 1rem; padding: 0.9rem 1rem; }
    tbody tr:first-of-type { border-top: 0; }
    tbody th, tbody td { padding: 0; text-align: left; }
    [data-label] { grid-column: 1 / -1; display: flex; justify-content: space-between; }
    [data-label]::before { content: attr(data-label); color: ${colors.quiet}; }
  }
`;
