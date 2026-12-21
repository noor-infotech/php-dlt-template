# Contributing to php-dlt-template

Thank you for considering a contribution. This project is maintained by
Noor Infotech & Software Solutions, and contributions that make offline
DLT template rendering and segment counting more correct are welcome.

## How to contribute

1. Fork the repository and create a branch for your change.
2. Make the change, with tests for any new or changed behaviour.
3. Run the test suite: `composer test` (or `vendor/bin/phpunit`).
4. Open a pull request against `main`, describing what changed and why.

## Rules for this project

- **Offline only.** No SMS sending, no gateway SDKs, no network calls,
  no credentials. This library renders and validates locally; sending
  belongs to the user's own provider integration.
- **Format-only validation.** Sender ID, PE ID, template ID and category
  checks verify shape, never registration or approval. Docs must never
  imply TRAI/operator compliance — rules vary by operator and
  aggregator and change over time.
- **Zero runtime dependencies.** Framework adapters belong in separate
  packages, never in `require`.
- **Strict placeholders.** Malformed `{#...#}` syntax is rejected, never
  guessed or silently passed through.
- **Immutable value objects.** New types follow the existing pattern:
  private constructor or `readonly`, named static factories, typed
  exceptions for invalid input.
- **No real business data.** Examples and tests must use fictional
  schools, names, sender IDs, PE IDs and template IDs.
