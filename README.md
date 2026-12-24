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

When a user requests analysis, PHP queries NewsAPI using the company name and ticker. If the API key is empty, PHP supplies three labelled demo articles. It stores article metadata in MySQL and sends the cleaned headline and description of each article awaiting analysis to Python. FinBERT returns positive, neutral and negative probabilities, and the highest probability determines the label. PHP stores the label and probabilities and reuses results already linked to an article. The dashboard shows label counts, article-level confidence and a daily trend based on the mean of positive probability minus negative probability. Yahoo Finance provides a separate historical price view.

## User guide

1. **Find a company.** Create an account or sign in, then open **Companies** and search by company name or ticker, such as NVIDIA or NVDA.
2. **Analyse news.** Open a company dashboard and select **Retrieve & analyse news**. Choose a date range, review the sentiment charts and filter the article list. Use **Why this result?** for the model probabilities or **Open** to read the source.
3. **Compare companies.** Save at least two companies with the favourite star. Open **Compare**, choose the companies and a shared time range, and review the scores alongside their article counts.
4. **Set alerts.** Open **Alerts** to set positive, negative or headline-keyword preferences for saved companies and view matching in-app notifications.
5. **Review model predictions.** Administrators can use **Admin → Evaluation** to label articles independently and view agreement metrics and a confusion matrix.

## System Screenshots

**Homepage and project overview**

![MarketSense homepage](docs/screenshots/homepage.jpg)

**Company search by ticker**

![Company search results for NVDA](docs/screenshots/company-search.jpg)

**Sentiment dashboard with analysed demo news**

![NVIDIA sentiment dashboard with article counts and sentiment charts](docs/screenshots/sentiment-dashboard.jpg)

**Comparison of saved companies**

![Sentiment comparison of two companies using demo news](docs/screenshots/company-comparison.jpg)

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

Verify the database and PHP setup from the project directory:

```sh
php tests/smoke.php
```

See [the manual checklist](tests/TESTING_CHECKLIST.md) for browser checks and [the research notes](docs/ADVANCED_FEATURES.md) for implementation context.

## Model and system evaluation

**Model evaluation.** The CP2 test ran the project's FinBERT bridge on a fixed sample of 300 human-labelled sentences from [Financial PhraseBank](https://huggingface.co/datasets/takala/financial_phrasebank), using its unanimous-agreement subset with 100 sentences per class.

| Metric | Result |
| --- | ---: |
| Accuracy | 96.67% (290/300) |
| Macro precision | 96.73% |
| Macro recall | 96.67% |
| Macro F1 | 96.68% |

[FinBERT was fine-tuned using Financial PhraseBank](https://huggingface.co/ProsusAI/finbert), so the result may overestimate performance on unseen news. Model confidence is the highest of the three probabilities for a given input. Accuracy measures agreement with human labels across the test sample.

**System evaluation.** The CP2 functional and browser checks recorded 30 passes, one failure and one blocked case across 32 planned checks. The demo-news workflow ran the real FinBERT model and stored its results. Chart.js failed to load from its CDN in that browser run, and the live NewsAPI check was blocked by the absence of an API key in the test environment.

A separate automated persona run completed 27 of 28 tasks (96.43%). The new-analysis request returned HTTP 503. A follow-up PHP-to-FinBERT bridge test returned three classifications after the Python launcher was corrected for the local PyTorch architecture. Both CP2 runs used isolated local environments and scripted checks. Live coverage, production load and student feedback were outside the measured results.

## Project structure

```text
*.php       Pages and user-facing workflows
api/        JSON endpoints for search, news, favourites and prices
assets/     Site styles, browser scripts and the bundled Three.js build
config/     PHP configuration and the Apache environment template
database/   MySQL/MariaDB schema
finbert/    Python launcher, inference script and dependency list
includes/   Shared layout, authentication and helper functions
tests/      Smoke test and manual test checklist
docs/       Implementation notes and README screenshots
```

## Limitations

- Sentiment reflects the retrieved headlines and descriptions. Small samples, duplicate reporting, and ambiguous language can affect results.
- Sentiment is intended for research. It does not forecast prices or provide investment advice.
- News and price availability depends on upstream services and their usage limits. Historical quotes can be delayed or unavailable.
- Alerts are generated when a monitored company is opened. The repository includes no continuous monitoring worker.

Third-party dependency notice: [bundled Three.js licence notice](THIRD_PARTY_NOTICES.md).
