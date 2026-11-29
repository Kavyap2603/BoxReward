# BoxReward – Customer Loyalty Rewards System

## Project Overview
BoxReward is a customer loyalty rewards system for products sold in physical packaging. Customers enter a unique reward code found inside/on a product box to earn points. They can use accumulated points to claim rewards. Administrators manage product reward codes and oversee reward claims.

## Main Features
- Customer registration and login
- Customer dashboard and points balance
- Admin login and dashboard
- Generation of unique reward codes
- Reward-code storage using SHA-256 hashes
- One-time reward-code redemption
- Redemption-attempt logging
- Rewards catalogue
- Reward claiming using points
- Admin-side reward and redemption management (as implemented)
- Database-backed records and transactions

## Technology Stack
- Frontend: HTML, CSS
- Backend: PHP
- Database: MySQL
- Local development: XAMPP (Apache and MySQL)
- Database administration: phpMyAdmin

## Requirements
- Windows computer
- XAMPP with Apache and MySQL
- Web browser
- PHP and MySQL provided by XAMPP

## Local Setup
1. Install and start Apache and MySQL from the XAMPP Control Panel.
2. Place the project folder in `C:\xampp\htdocs\BoxReward`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Create the database named `boxreward`.
5. Import the project SQL schema and seed reward records, or create the tables using the supplied schema.
6. Check the database settings in `config/database.php`. The local XAMPP default is commonly host `localhost`, user `root`, and an empty password; change these values if your installation differs.
7. Open `http://localhost/BoxReward/` in your browser.

## Customer Workflow
1. Register or log in.
2. Open the customer dashboard.
3. Enter an unused reward code on the redemption page.
4. After a valid code is accepted, points are credited to the customer.
5. Browse rewards and claim an available reward when the balance is sufficient.

## Admin Workflow
1. Log in through the administrator login page.
2. Generate product reward codes with a product name, points value, batch label, and quantity.
3. Download the generated plaintext codes as a CSV and keep it secure.
4. Manage reward claims using the admin features provided by the project.

## Reward Code Security
The database stores SHA-256 hashes of reward codes rather than plaintext codes. The original generated codes are displayed to the administrator and provided in the CSV download so they can be printed or placed with products. Each code is intended for one-time redemption.

## Project Structure
- `config/` – database configuration
- `includes/` – common helpers and access checks
- `assets/css/` – stylesheets
- `register.php` / `login.php` – customer authentication
- `dashboard.php` – customer dashboard
- `redeem.php` – product-code redemption
- `rewards.php` – rewards catalogue
- `claim_reward.php` – reward claim processing
- `admin_login.php` / `admin_dashboard.php` – admin login and dashboard
- `generate_codes.php` – code generation
- `download_codes.php` – CSV download
- `admin_logout.php` / `logout.php` – logout handlers

## Testing
See `TEST_PLAN.md` for the manual test cases and results recorded during testing.

## Limitations and Assumptions
See `ASSUMPTIONS.md`.

## Architecture
See `ARCHITECTURE.md`.

## AI Usage Disclosure
See `AI_LOG.md` for selected AI prompts, development assistance, and mistakes identified and corrected during implementation.

## Disclaimer
This is an academic/demo project. It should undergo additional security review and configuration before real-world deployment.
