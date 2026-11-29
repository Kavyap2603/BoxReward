# Assumptions – BoxReward

1. Customers need an account to redeem product codes and claim rewards.
2. Each printed reward code is intended to be unique and redeemable once.
3. Product codes award the points value stored for that code.
4. Administrators are trusted to generate codes and manage rewards.
5. Batch numbers are labels for organizing code batches; they are not redemption codes.
6. A code's original plaintext is available to the administrator during generation/download. The database stores its SHA-256 hash.
7. Reward catalogue stock and points requirements are controlled by the database.
8. A reward claim is subject to the customer's available points and the reward's availability.
9. The project is developed and tested locally using XAMPP, PHP, MySQL, and phpMyAdmin.
10. This academic version is not assumed to be production-ready; deployment would require additional security review, secure configuration, and operational controls.
11. Local database credentials depend on the developer's XAMPP configuration. The documented default is localhost/root/blank password, but it may need adjustment.
12. Admin redemption-management behavior should match the final implementation and be verified before submission.
