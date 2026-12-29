/** Everything the screen asks the PHP server for. */

import axios, { type AxiosError } from 'axios';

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

export const http = axios.create({ baseURL: '/api', headers: { Accept: 'application/json' } });

// Every answer passes through here, so each refusal is turned into a clear message in one place.
http.interceptors.response.use(undefined, (problem: AxiosError<Refusal>) => {
  const response = problem.response;
  if (!response) throw new ApiError(0, 'Could not reach the server. Check that it is running, then try again.');
  if (response.status === 401) window.dispatchEvent(new Event(SIGNED_OUT));
  throw new ApiError(response.status, messageFrom(response.data));
});

/** The server explains a refusal as {error} or as a list of fields that are wrong. */
interface Refusal {
  error?: string;
  violations?: { title: string }[];
}

function messageFrom(answer: Refusal | null): string {
  if (answer?.error === 'Invalid credentials.') return 'That email and password do not match. Please try again.';

  return answer?.error ?? answer?.violations?.map((problem) => problem.title).join(' ') ?? 'Something went wrong. Please try again.';
}

const get = async <T>(url: string) => (await http.get<T>(url)).data;
const post = async <T>(url: string, data?: unknown) => (await http.post<T>(url, data)).data;
const put = async <T>(url: string, data: unknown) => (await http.put<T>(url, data)).data;

export const api = {
  me: () => get<{ email: string }>('/me'),
  signIn: (email: string, password: string) => post<{ email: string }>('/login', { email, password }),
  signOut: () => post<unknown>('/logout'),
  summary: () => get<Summary>('/summary'),
  clients: () => get<Client[]>('/clients'),
  addClient: (client: { name: string; email: string; phone: string | null }) => post<Client>('/clients', client),
  invoices: () => get<Invoice[]>('/invoices'),
  invoice: (id: number) => get<Invoice>(`/invoices/${id}`),
  createInvoice: (clientId: number, invoice: InvoiceInput) => post<Invoice>(`/clients/${clientId}/invoices`, invoice),
  editInvoice: (id: number, invoice: InvoiceInput) => put<Invoice>(`/invoices/${id}`, invoice),
  sendInvoice: (id: number) => post<Invoice>(`/invoices/${id}/send`),
  cancelInvoice: (id: number) => post<Invoice>(`/invoices/${id}/cancel`),
  pay: (id: number, amount: number) => post<Invoice>(`/invoices/${id}/payments`, { amount }),
};
