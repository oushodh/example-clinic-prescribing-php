# Oushodh example: clinic prescribing (PHP)

This example is a small server with one HTML page and SQLite. A doctor types a brand name, picks one row (one brand in
one strength and form), adds their own dose and directions, and saves. The server stores the patient reference, and
per line the medicine `uuid`, the product name as shown that day, and the doctor's words.

It is an example, not production software. It has no login and no audit trail. The prescriber decides: the app only
lists medicines, and it is not medical advice. Use made-up patient references, never real patient data.

## Rules it shows

- The key stays on the server: read from `OUSHODH_API_KEY`. The page calls this server's `GET /search`, never the API.
- Search waits about 250 ms after typing stops and needs 2 or more letters, so it makes few requests.
- Store IDs, not API answers: search rows are answered and dropped. A prescription is the clinic's own record, so a
  line keeps the `uuid`, the `product_name` as shown, and the doctor's words.
- Errors: when search fails, the page says so and the doctor can try again. The error is logged. The SDK retries
  `429 rate_limited` itself, and waits for `Retry-After`. A used-up daily or monthly limit is not retried.
- No bulk collection: the page only searches, with limit 10.

## Setup

PHP 8.2 or newer, Composer, and the `pdo_sqlite` extension.

```sh
composer install
cp .env.example .env     # then put your key after OUSHODH_API_KEY=
```

Use a test key from the member portal (https://app.oushodh.dev) while you try it. A new account starts on the free
tier: one test key and 300 requests a month, enough to try this example. Sign up at https://app.oushodh.dev/sign-up.

| Variable | What it does |
|---|---|
| `OUSHODH_API_KEY` | Your API key. Required. Keep it on the server. |
| `OUSHODH_BASE_URL` | Optional. Default `https://api.oushodh.dev`. |
| `CLINIC_DB` | Optional. Path of the SQLite file. Default `data/clinic.sqlite`. |

## Run

```sh
php -S localhost:8080 public/index.php
```

Open http://localhost:8080.

| Route | What it does |
|---|---|
| `GET /` | The page. |
| `GET /search?q=` | At least 2 characters. SDK search, limit 10. Returns `uuid`, `product_name`, `generic_name`, `strength`, `dosage_form`, `manufacturer`. |
| `POST /prescriptions` | `{"patient_ref":"PT-0001","lines":[{"uuid":"...","product_name":"...","dose":"...","directions":"..."}]}`. Returns `{"id":1}`. |
| `GET /prescriptions/:id` | The saved prescription. |

Tests run with no network and no key:

```sh
composer test
```

## Files

- `public/index.php`: the router for the built-in server.
- `public/page.html`: the page and its small script.
- `src/Clinic.php`: the routes.
- `src/Db.php`: the tables.
- `src/Env.php`: reads `.env` and makes the client.

## Links

- Integration guide: https://oushodh.dev/docs/integration
- This example's page: https://oushodh.dev/docs/integration/prescribing
- Terms of use: https://oushodh.dev/terms-of-use

Licence: MIT.
