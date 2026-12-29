import { css, Global } from '@emotion/react';
import { colors } from './theme';

const styles = css`
  :root {
    color: ${colors.ink};
    background: ${colors.page};
    font: 1rem/1.5 'Segoe UI Variable Text', 'Segoe UI', system-ui, sans-serif;
    font-variant-numeric: tabular-nums;
  }

  *, *::before, *::after { box-sizing: border-box; }
  body { margin: 0; }
  h1, h2, p, dl, dd, ul, fieldset, legend { margin: 0; padding: 0; }
  h1 { font-size: 1.75rem; line-height: 1.2; text-wrap: balance; overflow-wrap: anywhere; }
  h2 { font-size: 1.2rem; margin-top: 2.5rem; }
  a { color: ${colors.green}; text-underline-offset: 0.2em; }
  :focus-visible { outline: 3px solid ${colors.green}; outline-offset: 2px; }

  button, input, select { font: inherit; color: inherit; }
  button:disabled { opacity: 0.6; cursor: default; }
  label { display: grid; gap: 0.25rem; font-weight: 600; font-size: 0.925rem; }
  input, select {
    width: 100%;
    min-height: 2.75rem;
    padding: 0.4rem 0.7rem;
    border: 1px solid ${colors.field};
    border-radius: 6px;
    background: ${colors.paper};
    font-weight: 400;
    font-size: 1rem;
  }
  form { display: grid; gap: 1rem; justify-items: start; }
  form label { width: 100%; }
`;

export function GlobalStyles() {
  return <Global styles={styles} />;
}
