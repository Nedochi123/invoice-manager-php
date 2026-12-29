# Client and invoice manager

A practice project for learning PHP and Symfony. Keep clients, make invoices, record payments, and see what is owed, overdue and paid this month. All data in it is made up.

**Built with:** PHP 8.4, Symfony, Doctrine and SQLite; React and TypeScript for the screen, with Axios and Emotion.

**Built with AI help:** Claude Code wrote most of the code. I chose the project and its rules, and worked through how the code works and why.

## Run it

```
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:set-password you@example.com
cd frontend && npm install && npm run build && cd ..
composer start
```

Then open http://127.0.0.1:8000.

## Test it

```
composer test
cd frontend && npm test
```

## Worth a look

- `src/Repository/InvoiceRepository.php`: `change()` locks an invoice, so two payments at the same moment cannot overpay it.
- `tests/Controller/PrivateDataTest.php`: proves nobody can open another person's data.
- `src/Migrations`: the migrations keep data that was there before clients and accounts existed.
- `docs/DESIGN.md`: the rules and the decisions behind them.
