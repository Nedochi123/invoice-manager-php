import { describe, expect, it } from 'vitest';
import { formatKobo, parseNaira } from './money';

describe('parseNaira', () => {
  it.each([
    ['1250', 125_000],
    ['1,250.50', 125_050],
    ['₦80 000', 8_000_000],
    ['0.5', 50],
    // 1.15 * 100 is 114.99999999999999 with ordinary decimals, so this would lose a kobo.
    ['1.15', 115],
  ])('reads %s as %i kobo', (typed, kobo) => expect(parseNaira(typed)).toBe(kobo));

  it.each(['', 'abc', '-5', '1.234', '1.2.3', '9'.repeat(20)])('refuses "%s"', (typed) => expect(parseNaira(typed)).toBeNull());
});

describe('formatKobo', () => {
  it('shows naira, with kobo only when there are any', () => {
    expect(formatKobo(31_000_000)).toBe('₦310,000');
    expect(formatKobo(125_050)).toBe('₦1,250.50');
  });
});
