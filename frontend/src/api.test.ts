import { AxiosError, type AxiosAdapter } from 'axios';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api, http, SIGNED_OUT } from './api';

/** Stands in for the server: gives one answer, and remembers what it was asked. */
function serverAnswers(status: number, data: unknown) {
  const adapter = vi.fn<AxiosAdapter>(async (config) => {
    const response = { status, data, statusText: '', headers: {}, config };
    if (status >= 400) throw new AxiosError('refused', undefined, config, null, response);
    return response;
  });
  http.defaults.adapter = adapter;

  return adapter;
}

describe('api', () => {
  const signedOut = vi.fn();

  beforeEach(() => {
    signedOut.mockClear();
    const page = new EventTarget();
    page.addEventListener(SIGNED_OUT, signedOut);
    vi.stubGlobal('window', page);
  });

  it('sends a payment and returns the updated invoice', async () => {
    const server = serverAnswers(201, { id: 3, owed: 0 });

    await expect(api.pay(3, 500_00)).resolves.toEqual({ id: 3, owed: 0 });

    const request = server.mock.calls[0]![0];
    expect(http.getUri(request)).toBe('/api/invoices/3/payments');
    expect([request.method, request.data]).toEqual(['post', '{"amount":50000}']);
  });

  it('shows the reason the server gives', async () => {
    serverAnswers(409, { error: 'Only a draft can be edited.' });

    await expect(api.sendInvoice(1)).rejects.toMatchObject({ status: 409, message: 'Only a draft can be edited.' });
    expect(signedOut).not.toHaveBeenCalled();
  });

  it('joins the reasons when several fields are wrong', async () => {
    serverAnswers(422, { violations: [{ title: 'This value should not be blank.' }, { title: 'This value is not a valid email address.' }] });

    await expect(api.addClient({ name: '', email: '', phone: null })).rejects.toThrow('This value should not be blank. This value is not a valid email address.');
  });

  it('tells the app when nobody is signed in', async () => {
    serverAnswers(401, '<html>not JSON</html>');

    await expect(api.clients()).rejects.toThrow('Something went wrong. Please try again.');
    expect(signedOut).toHaveBeenCalledOnce();
  });

  it('explains a wrong password in plain words', async () => {
    serverAnswers(401, { error: 'Invalid credentials.' });

    await expect(api.signIn('me@example.com', 'wrong')).rejects.toThrow('That email and password do not match. Please try again.');
  });

  it('says so when the server cannot be reached', async () => {
    http.defaults.adapter = async (config) => {
      throw new AxiosError('Network Error', 'ERR_NETWORK', config);
    };

    await expect(api.summary()).rejects.toMatchObject({ status: 0, message: expect.stringContaining('Could not reach the server') });
  });
});
