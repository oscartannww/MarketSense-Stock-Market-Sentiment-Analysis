# MarketSense — Stock Market Sentiment Analysis System

MarketSense is a web application for exploring news sentiment around US-listed companies. It retrieves financial headlines and descriptions, classifies them with FinBERT, and shows both aggregate trends and the underlying articles.

## Main features

- Search US-listed companies by ticker or name.
- Retrieve financial news and classify it as positive, neutral, or negative.
- Review company dashboards, historical sentiment, price charts, and article-level probabilities.
- Save favourites, compare companies across time ranges, and set in-app sentiment or keyword alerts.
- Register, sign in, manage your profile, and reset your password.
- Evaluate model predictions against human labels as an administrator and export results as CSV.

## Stack and architecture

Apache serves an HTML, CSS, and JavaScript interface backed by PHP 8. PHP uses PDO to read and write MySQL or MariaDB, and starts a Python process to classify article text. Python loads `ProsusAI/finbert` through Hugging Face Transformers and PyTorch, then returns predictions to PHP as JSON. The browser renders data with Chart.js and uses a bundled Three.js build for the homepage.

```text
Browser → PHP pages and JSON endpoints → MySQL / MariaDB
                   ├─→ Nasdaq Trader symbol files, NewsAPI, Yahoo Finance
                   └─→ Python → Transformers / PyTorch → FinBERT
```

## Local setup

1. Install XAMPP or an equivalent Apache/PHP and MySQL/MariaDB stack. Use PHP 8.1+ with `pdo_mysql`, `mbstring`, `curl`, and sessions enabled, and allow PHP to use `proc_open`. Start Apache and the database server.
2. With access to the private repository, run the following from the Apache document root, or clone elsewhere and point a virtual host at the checkout:

   ```sh
   git clone https://github.com/oscartannww/MarketSense-Stock-Market-Sentiment-Analysis.git stock_market_sentiment
   cd stock_market_sentiment
   ```

   Enable the project's `.htaccess` rules for the site directory (`AllowOverride Options AuthConfig`) and set `APP_URL` to the matching URL without a trailing slash. The default XAMPP path serves the application at `http://localhost/stock_market_sentiment`.
3. From the repository root, import the schema using a database account with schema creation privileges:

   ```sh
   mysql -u YOUR_DB_ADMIN -p < database/stock_market_sentiment.sql
   ```

   This creates the `stock_market_sentiment` database and nine empty tables. Set up a separate application user with SELECT, INSERT, UPDATE, and DELETE permissions on that database.

4. Install a supported Python interpreter with the same architecture as its PyTorch packages. Python 3.11 is a reasonable starting point. Create the virtual environment and cache directory:

   ```sh
   python3.11 -m venv finbert/.venv
   finbert/.venv/bin/python -m pip install -r finbert/requirements.txt
   mkdir -p finbert/cache
   ```

   The Apache/PHP account needs permission to execute the launcher and read the virtual environment, and write to `finbert/cache`. The first model download needs access to Hugging Face and can take longer than the application timeout. To warm the cache before using the browser:

   ```sh
   printf '%s' '{"texts":["The company reported higher quarterly revenue."]}' |
     env HF_HOME="$PWD/finbert/cache" TRANSFORMERS_CACHE="$PWD/finbert/cache" \
     ./finbert/python_runner.sh finbert/sentiment_service.py
   ```

   Run this with a cache accessible to the web server. A successful run prints a JSON prediction. For an alternate virtual environment, set `PYTHON_BIN` to its Python executable.

5. Use [the Apache configuration template](config/apache-env.example.conf) to set the environment in your local Apache configuration outside the checkout. Set `APP_URL` and the `DB_*` values, enable Apache `mod_env`, then restart Apache. For the command-line smoke test, export the same database variables in your shell.

## External data and first run

- Set `NEWS_API_KEY` to your own NewsAPI key for live news. With the key empty, the app uses clearly labelled sample articles and still runs FinBERT. No key is needed for the Nasdaq Trader directory or Yahoo Finance chart endpoint.
- Chart.js loads from jsDelivr. Some company icons use an external favicon service.
- Open your configured `APP_URL`, register, sign in, search for a company, and select **Retrieve & analyse news** on its dashboard.
- The schema has no pre-created accounts. If you need the admin tools locally, register a dedicated account and promote it using a trusted database administrator account.
- `DEMO_MODE` controls whether the password-reset link is shown inline for local testing. For a deployed instance set it to `false`, use HTTPS and configure mail delivery for PHP's `mail()`.

Verify the database and PHP setup with `php tests/smoke.php`. See [the manual checklist](tests/TESTING_CHECKLIST.md) for browser checks and [the research notes](docs/ADVANCED_FEATURES.md) for implementation context.

## Limitations

- Sentiment reflects the retrieved headlines and descriptions. Small samples, duplicate reporting, and ambiguous language can affect results.
- Sentiment is intended for research. It does not forecast prices or provide investment advice.
- News and price availability depends on upstream services and their usage limits. Historical quotes can be delayed or unavailable.
- Alerts are generated when a monitored company is opened. The repository includes no continuous monitoring worker.

Third-party dependency notice: [bundled Three.js licence notice](THIRD_PARTY_NOTICES.md).
