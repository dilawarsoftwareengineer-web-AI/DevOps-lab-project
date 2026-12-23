# Dataset

**File:** `creditcard.csv` (stored with Git LFS, ~150 MB, 284,807 rows x 31 columns).
**Source:** the public ULB / Worldline credit-card fraud dataset (European cardholders, September 2013, two days), the same dataset used by the baseline paper (arXiv:2503.11273).
**Licence / attribution:** see the original dataset publisher; not redistributed beyond this academic repository. No personal data (features V1-V28 are PCA components).

Verified properties (from `results/` and `research/PROJECT_PLAN.md`): 284,807 rows, target `Class`, 492 frauds (0.17%), 284,315 legitimate, no missing values, 1,081 exact duplicate rows.

| Path | Purpose |
| --- | --- |
| `creditcard.csv` | full dataset (Git LFS) |
| `samples/sample_transactions.json` | 9 real rows (5 legitimate, 4 fraud) used as test/E2E fixtures, with the model's prediction recorded when sampled |
| `preprocessing/README.md` | description of the preprocessing pipeline |
| `data_dictionary.md` | column descriptions |

Split used for all reported results: 80/20 stratified, `random_state=42`.
