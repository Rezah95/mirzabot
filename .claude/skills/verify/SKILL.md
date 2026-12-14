---
name: verify
description: Verify MirzaBot renewal offers and checkout locally with PHP and disposable MySQL.
---

Run from the repository root with PHP CLI, pdo_mysql and MySQL 8 as an unprivileged user.

- For offer buttons run `php tests/renewal_offer_button_test.php`. Expect 12 cases including older Telegram messages, custom volume and ordinary menus.
- For checkout run `php tests/renewal_flow_test.php` and `php tests/renewal_order_snapshot_test.php`. Verify that a changed chat state cannot replace a pending renewal coupon.
- For issuance, consumption or expiry run `bash .claude/skills/verify/renewal.sh`. It starts a private socket-only MySQL, exercises both senders and validates service identity, refunds, retained history and cleanup. Never point these tests at a production server.

Require exit status zero and the coupon scope success line. Delivery failure logs are expected in the injected failure cases. The panel and Telegram are simulated.
