# Architecture – BoxReward

## Overview
BoxReward is a PHP web application using MySQL for persistent storage. Browser requests are handled by PHP pages. PHP validates requests, checks session-based authentication/authorization, and performs database operations through the MySQL connection.

## Technology Stack
- Presentation: HTML, CSS
- Application logic: PHP
- Data storage: MySQL
- Local server: XAMPP (Apache)
- Database management: phpMyAdmin

## High-Level Architecture

```text
Customer / Administrator
          |
          v
      Web Browser
          |
          v
     Apache (XAMPP)
          |
          v
      PHP Pages
  /       |         \
Auth   Redemption   Rewards
  |       |           |
  +-------+-----------+
          |
          v
    MySQL Database
          |
          +-- customers
          +-- admins
          +-- product_codes
          +-- rewards
          +-- point_transactions
          +-- redemptions
          +-- code_attempts
```

## Main Modules
- Customer authentication: registration, login, logout, and session handling.
- Admin authentication: administrator-only pages protected by an authorization check.
- Code generation: creates random reward codes, hashes them using SHA-256, and stores code metadata.
- Code redemption: validates a submitted code, checks its status, awards points, records transactions, and logs attempts.
- Rewards catalogue: displays available rewards and their point requirements.
- Reward claiming: checks balance and stock and creates a redemption record while updating related data.
- Dashboards: show customer/admin information and project summaries.

## Data Integrity and Security Measures
- Passwords are stored using password hashing functions and verified on login.
- Prepared statements are used for database queries in implemented pages.
- Reward codes are stored as SHA-256 hashes.
- Code redemption uses database transactions and status checks to prevent reuse.
- Redemption attempts are logged.
- Customer and admin pages use authentication checks.
- Points and stock updates should be performed consistently within transactions.

## Database Relationships (simplified)
- A customer can have many point transactions.
- A customer can redeem product codes; a code may be linked to the customer who redeemed it.
- A customer can create reward redemptions.
- Each redemption references a reward.
- Point transactions can reference a product code.

## Local Configuration
Database connection details are currently configured in `config/database.php`. Do not commit real production credentials. A `.env.example` file is a configuration template; the current application only uses environment variables if the database configuration is explicitly coded to read them.
