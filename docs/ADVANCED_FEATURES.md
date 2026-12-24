# Advanced research features

MarketSense enriches stored articles with a transparent rule-based topic taxonomy, a 0–1 company-relevance score and a normalized-title novelty hash. These metadata complement—not replace—FinBERT sentiment. Dashboard filters operate on the analysed records already loaded for the selected period.

The **Why this result?** disclosure shows all three FinBERT probabilities, model identity, analysis time and a warning below 60% confidence. Administrators can assign independent human labels in **Evaluation**; accuracy and per-class precision, recall and F1 are calculated only from saved labels. No UAT or evaluation results are fabricated.

**Compare** summarizes 30-day news sentiment for favourite companies without ranking or recommending them. **Alerts** monitors favourite companies for negative news or a user keyword and creates in-app notifications. **Export CSV** provides article metadata and probabilities for reproducible analysis.

Topic and relevance rules are intentionally explainable prototype methods. They should be evaluated against a manually labelled dataset before being characterized as accurate. Alerts are generated during a monitored-company refresh rather than by a continuously running production worker.
