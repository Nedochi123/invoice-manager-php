/** Everything the screen asks the PHP server for. */

export type Status = 'draft' | 'sent' | 'part-paid' | 'paid' | 'overdue' | 'cancelled';

export interface Client {
  id: number;
  name: string;
  email: string;
  phone: string | null;
}

export interface LineInput {
  description: string;
  quantity: number;
  unitPrice: number;
}

export interface InvoiceInput {
  dueOn: string;
  lines: LineInput[];
}

export interface Invoice {
  id: number;
  client: { id: number; name: string };
  status: Status;
  dueOn: string;
  lines: (LineInput & { total: number })[];
  payments: { amount: number; paidOn: string }[];
  total: number;
  paid: number;
  owed: number;
}

export interface Summary {
  owed: number;
  overdue: number;
  paidThisMonth: number;
}

/** Sent to the whole screen when the server says nobody is signed in, for example after a long break. */
export const SIGNED_OUT = 'signed-out';

export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
  ) {
    super(message);
  }
}

async function call<T>(method: string, url: string, data?: unknown): Promise<T> {
  let response: Response;
  try {
    response = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: data === undefined ? undefined : JSON.stringify(data),
    });
  } catch {
    throw new ApiError(0, 'Could not reach the server. Check that it is running, then try again.');
  }

  const answer = await response.json().catch(() => null);
  if (!response.ok) {
    if (response.status === 401) window.dispatchEvent(new Event(SIGNED_OUT));
    throw new ApiError(response.status, messageFrom(answer));
  }

  return answer as T;
}

/** The server explains a refusal as {error} or as a list of fields that are wrong. */
function messageFrom(answer: { error?: string; violations?: { title: string }[] } | null): string {
  if (answer?.error === 'Invalid credentials.') return 'That email and password do not match. Please try again.';

  return answer?.error ?? answer?.violations?.map((problem) => problem.title).join(' ') ?? 'Something went wrong. Please try again.';
}

export const api = {
  me: () => call<{ email: string }>('GET', '/api/me'),
  signIn: (email: string, password: string) => call<{ email: string }>('POST', '/api/login', { email, password }),
  signOut: () => fetch('/api/logout', { method: 'POST' }),
  summary: () => call<Summary>('GET', '/api/summary'),
  clients: () => call<Client[]>('GET', '/api/clients'),
  addClient: (client: { name: string; email: string; phone: string | null }) => call<Client>('POST', '/api/clients', client),
  invoices: () => call<Invoice[]>('GET', '/api/invoices'),
  invoice: (id: number) => call<Invoice>('GET', `/api/invoices/${id}`),
  createInvoice: (clientId: number, invoice: InvoiceInput) => call<Invoice>('POST', `/api/clients/${clientId}/invoices`, invoice),
  editInvoice: (id: number, invoice: InvoiceInput) => call<Invoice>('PUT', `/api/invoices/${id}`, invoice),
  sendInvoice: (id: number) => call<Invoice>('POST', `/api/invoices/${id}/send`),
  cancelInvoice: (id: number) => call<Invoice>('POST', `/api/invoices/${id}/cancel`),
  pay: (id: number, amount: number) => call<Invoice>('POST', `/api/invoices/${id}/payments`, { amount }),
};
