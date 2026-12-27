# AGENTS.md

A clinic prescription form in plain PHP on the Oushodh API, through the SDK `oushodh/oushodh-php` (https://oushodh.dev/docs/sdks).

## Rules

- The key is read in `src/Env.php` only. Never send it to a browser, write it in a file under git, or log it.
- Never call the SDK's `medicines()` or `manufacturers()`: they read the whole list, which the terms do not allow.
- A line saves the `uuid`, the name the prescriber saw, and their own words. Save or cache nothing else from an answer.
  When an answer has another `uuid` than the one asked for, save the returned one and keep the name.
- Leave out a `null`. Never show 0 or "N/A" for it.
- Never show, suggest or compute a dose: the prescriber writes it.
- A page must open when the API is down or the key is missing.
- No real patient data in tests, seeds or docs.
- Escape every value: `$e()` in a view, `textContent` in JavaScript.
- Do not invent a field: https://oushodh.dev/docs/medicine lists them.

## Commands

- `composer setup`: packages and `.env`
- `composer start`: start on http://localhost:8080
- `composer test`: tests, no network
- `composer types`: type check
