# AI Usage Log – BoxReward

This log summarizes representative prompts used during development. It should be edited to accurately reflect the prompts and assistance actually used by the developer.

## Key Prompts / Assistance (summary)
1. Help plan the PHP/MySQL customer loyalty reward-code system and its database tables.
2. Explain how to set up the project locally with Windows, XAMPP, and phpMyAdmin.
3. Help implement customer registration and login with password hashing.
4. Help implement session checks and customer dashboard navigation.
5. Help implement admin authentication and an admin dashboard.
6. Help create unique product reward codes, store their hashes, and export codes to CSV.
7. Help implement customer reward-code redemption with validation, one-time use, points updates, and attempt logging.
8. Help implement a rewards catalogue and reward-claim flow using points.
9. Help debug why a generated code was rejected and verify its hash against the database.
10. Help organize documentation and manual testing for the assignment.

## Mistakes Identified and Corrected
### Mistake 1: Confusing batch number with reward code
During troubleshooting, a batch label (for example, `BOX-2046-KA`) was confused with an individual reward code. The individual code uses the `BR-XXXX-XXXX-XXXX` pattern. The distinction was clarified: batch numbers are metadata, while the individual code is the one entered for redemption.

### Mistake 2: A code displayed in the CSV was not found by its hash
A generated code was entered in the redemption form, but a SQL query using `SHA2(code, 256)` returned no matching row. This showed that the displayed code and stored hash were not verified as matching. The generator was reviewed and replaced with a version that hashes the exact generated code, checks for duplicates, inserts inside a transaction, and retains plaintext only for the download session. A newly generated code must be tested to confirm the fix.

## Developer Verification
The developer should replace these summaries with exact prompt excerpts if the assignment requires verbatim prompts, and should record any additional mistakes actually encountered. Do not claim tests passed unless they were personally run and observed.
