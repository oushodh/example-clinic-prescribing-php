# Oushodh example: a clinic prescription form (PHP)

A small plain-PHP app for a clinic: a prescriber picks medicines from the [Oushodh API](https://oushodh.dev/docs)
through its PHP SDK, writes the dose and the directions in their own words, and saves the record.

## Start in 3 steps

You need PHP 8.2 or newer with `pdo_sqlite` and `mbstring`, and Composer.

1. Clone it and set it up. This installs the packages and makes `.env`.

   ```sh
   git clone https://github.com/oushodh/example-clinic-prescribing-php.git
   cd example-clinic-prescribing-php
   composer setup
   ```

2. Get a free key at https://app.oushodh.dev/keys and put it in `.env`:

   ```
   OUSHODH_API_KEY=your-key
   ```

3. Start it, then open http://localhost:8080.

   ```sh
   composer start
   ```

The first request creates a SQLite database with one prescription. With no key the app still starts, and its pages say
what to do.

Use made-up patient references while you try it, never real patient data.

## What you get

| Route | What it does |
|---|---|
| `GET /` | The last 20 prescriptions. No API call. |
| `GET /new` | The form. A search box adds a medicine, with a dose and directions for each. |
| `GET /search?q=` | At least 3 letters. At most 10 rows, as JSON. |
| `POST /prescriptions` | `{"patient_ref":"PT-0002","lines":[{"uuid":"...","product_name":"...","dose":"...","directions":"..."}]}`. Saves the record. |
| `GET /prescriptions/{id}` | The saved record, as JSON. No API call. |
| `GET /prescriptions/{id}/page` | The saved record on a page you can print, with each medicine's details read live. |

There is no login, no interaction check and no dose check.

## How it works

- **The SDK.** The app calls the API with [`oushodh/oushodh-php`](https://oushodh.dev/docs/sdks). `src/Env.php` makes
  the client, and `src/Clinic.php` uses it.
- **The key** stays on the server, in `OUSHODH_API_KEY`. The browser talks only to this app.
- **The prescriber decides.** The app never shows, suggests or computes a dose. The dose and the directions are the
  prescriber's own words, saved as typed.
- **IDs, not answers.** A line holds the `uuid` and the medicine's name as the prescriber saw it, because that name is
  part of the record. Nothing else from an answer is saved. When two records are merged, the answer carries the `uuid`
  to keep. The app saves it, and leaves the name as it was.
- **Live details.** The prescription page looks up its medicines each time it opens, 10 in one call. A `null` is left
  out, never shown as "N/A".
- **Errors.** A page opens even when the API does not answer: it shows your own record and "Medicine details are not
  available right now." The SDK tries a `5xx`, a network error and `rate_limited` up to two more times, and never
  repeats `quota_exceeded` or a daily limit. One try takes 8 seconds at most.
- **No long waits.** The SDK waits as long as `Retry-After` says, which can be a minute. A patient in the room should
  not wait that long, so `src/PageClient.php` turns a wait of more than 5 seconds into an error.
- PHP's error log gets the status, the error code and the `X-Request-Id`, never the key.
- A request sent from another site is refused (`src/Csrf.php`).

## Where to change things

| I want to… | File |
|---|---|
| change the timeout or the retries | `src/PageClient.php` |
| add a route, or a field to a prescription | `src/Clinic.php` |
| show another field of a medicine | `src/Medicine.php` |
| add a column | `src/Db.php` |
| change a page or the clinic's name | `views/` |
| change the form | `views/new.php`, `public/prescription.js` |
| change the look | `public/app.css` |
| change the search box | `public/search.js` |

## Tests

```sh
composer test      # no key and no network
composer types     # type check, with PHPStan
```

## Put it online

1. Set these on the server, or in `.env`:

   | Variable | What it is |
   |---|---|
   | `OUSHODH_API_KEY` | Your key. A live site needs a production key, which needs a plan. |
   | `OUSHODH_BASE_URL` | Optional. Default `https://api.oushodh.dev`. |
   | `CLINIC_DB` | Optional. Path of the SQLite file. Default `data/clinic.sqlite`. |

2. Run `composer install --no-dev --optimize-autoloader`.
3. Point the web server at `public/`, and send every address that is not a file there to `public/index.php`. PHP must
   be able to write to the folder of the SQLite file. `composer start` is for your own computer only.
4. Put a login in front of the whole app first. Without one, anybody can read and write prescriptions. Before you
   save real patient data, check the law and your clinic's own rules.

## Limits

- [Limits and quota](https://oushodh.dev/docs/rate-limits): a free account has 300 requests a month, 10 a minute, and 30 searches a minute.
  Each search is one request. A prescription page uses one request for each medicine on it.
- [What you may store](https://oushodh.dev/docs/what-you-may-store): IDs and your own records, not a copy of the answers.

## Links

- This example's page: https://oushodh.dev/docs/integration/prescribing
- SDKs: https://oushodh.dev/docs/sdks
- Terms of use: https://oushodh.dev/terms-of-use

Not medical advice: the data describes medicines.

Licence: MIT.
