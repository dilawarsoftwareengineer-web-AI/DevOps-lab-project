# Data dictionary

| Column | Type | Description |
| --- | --- | --- |
| `Time` | float | Seconds elapsed between this transaction and the first transaction in the dataset (0 - 172,792). |
| `V1` ... `V28` | float | Principal components obtained by PCA of the original (confidential) transaction features. No further semantics are published. |
| `Amount` | float | Transaction amount (>= 0). Currency not stated by the publisher. |
| `Class` | int | Target. `1` = fraud, `0` = legitimate. Not an input at inference time. |

Model input = the 30 columns `Time, V1..V28, Amount` in that exact order (stored in the model bundle as `feature_names`).
Model output = `prediction` (0/1), `label` (`fraud`/`non_fraud`), `probability` of fraud.
