/** Money is always whole kobo inside the app. These two functions are the only places that know about naira. */

/** Reads what someone typed, such as "1,250.50". Returns null if it is not a valid amount. */
export function parseNaira(typed: string): number | null {
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(typed.replace(/[₦,\s]/g, ''));
  if (!match) return null;

  // Joining the digits ("1" and "15" become "115") avoids decimal sums, which can lose a kobo.
  const kobo = Number(match[1] + (match[2] ?? '').padEnd(2, '0'));

  return Number.isSafeInteger(kobo) ? kobo : null;
}

export function formatKobo(kobo: number): string {
  const naira = (kobo / 100).toLocaleString('en-NG', { minimumFractionDigits: kobo % 100 === 0 ? 0 : 2 });

  return `₦${naira}`;
}
