# Client and invoice manager: design

Approved by Nedochi on 28 December 2026.

**Why:** learn PHP and Symfony by building something real, and have an honest project to show employers such as Motu Novu.

**What it does:** sign in; keep clients; make invoices from lines; record full or part-payments; see what is owed, overdue and paid this month.

**Rules**
- Money is whole kobo (integers), never decimals. Naira only.
- A payment cannot be more than what is owed.
- A sent invoice cannot be edited, only cancelled.
- Statuses: draft, sent, part-paid, paid, overdue, cancelled. Part-paid, paid and overdue are worked out, not typed in.
- Nobody can open another person's data, and a test proves it.

**Decided while building (29 December 2026)**
- An invoice with a payment on it cannot be cancelled, so received money never disappears.
- Only a sent invoice can be paid. "Mark as sent" does not email anyone.
- No public sign-up: accounts are made with `app:set-password`.
- Someone else's invoice answers "not found", so nobody learns that it exists.
- "Today" and "this month" follow Nigerian time.
- Payments lock the invoice first, so two at the same moment cannot overpay it.

**Approaches considered:** Symfony (picked: Motu Novu uses it), Laravel (easier, but a weaker match), plain PHP (simplest, but employers value it less).

**Built with:** PHP 8.4, Symfony, SQLite, PHPUnit; React and TypeScript for the screen.

**Left out for now:** real payments, emails, PDF invoices, real client data.

**Steps:** 1 PHP basics, 2 Symfony routes, 3 database, 4 sign-in, 5 screen (steps 1-5 done), 6 publish (only when Nedochi says so).
