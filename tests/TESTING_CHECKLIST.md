# Testing checklist

Record date, environment, tester, expected result, actual result, evidence and pass/fail for every case. Do not enter UAT outcomes until real participants complete them.

## Functional tests

- Register with valid data; verify login session and hashed database value.
- Reject invalid/duplicate email and passwords shorter than eight characters.
- Login succeeds with correct credentials and fails generically with incorrect credentials.
- Logout destroys access; protected URLs redirect to login.
- Search by partial company name and ticker; verify empty state.
- Retrieve news; verify title, description, source, URL and timestamps.
- Verify malformed/missing descriptions do not interrupt processing.
- Confirm every result is positive, neutral or negative and probabilities are stored.
- Switch 7-day, 30-day and all-history filters; manually reconcile counts.
- Open source article in a new tab and verify output escaping.

## Integration tests

- PHP to NewsAPI: success, invalid key, rate limit, no results and network failure.
- PHP to Python: valid text, empty text, missing virtual environment and model load failure.
- Python to FinBERT: compare labels/probabilities with direct model output.
- PHP to MySQL: repeat retrieval and confirm URL/result upserts prevent duplication.
- End to end: register, select company, retrieve, classify, store, aggregate and display.

Run `php tests/smoke.php` after importing the schema. For model verification, pipe `{"text":"Profit increased strongly."}` into `finbert/.venv/bin/python finbert/sentiment_service.py`.

## UAT template (results intentionally blank)

Ask representative retail investors to complete company search, interpret the dashboard, change the period and locate an original article. Collect task completion, time, errors, a 1–5 clarity rating and qualitative comments. Explain that the output is news sentiment—not advice or a forecast—and ask participants to confirm that distinction.

