# Regression matrix
Real HTTP Feature tests in Pest. Run the same suite throughout the upgrade with `./vendor/bin/pest`. Use an isolated DB, synthetic fixtures, frozen time and external mocks. Assert Blade views, data and content; send actual AJAX headers and payload. Browser tests only if necessary and approved. Confirm expected behavior on Laravel 8; do not bless defects.
| ID | Task | Assertions |
|---|---|---|
| R01 | D02-03 | Login/logout, invalid credentials, guest redirects, disabled user, actual authorization, Sanctum user. |
| R02 | D02-03 | User CRUD/state/profile/password hashing and authorized access. |
| R03 | D02-04 | book.store JSON books field, income/expense/mixed batch, details, user/category/date/debe/haber/saldo, AJAX and redirect; 1000+500-200=1300. |
| R04 | D02-04 | transfer.save paired withdrawal/admission, Transaction link, unchanged global balance, insufficient balance and rollback. |
| R05 | D02-04 | report.delete.book soft delete, signed balance reversal, missing record and rollback. |
| R06 | D02-04 | Category CRUD/state/delete, parent IDs 1/2, related books and balance. |
| R07 | D02-04 | Monthly first/consecutive closures, prior balance, invalid/overlapping/empty ranges. |
| R08 | D02-04 | Annual totals, duplicate/empty year, prior balance. |
| R09 | D02-05 | Daily v1/v2 filters, parent categories, soft deletes, empty results, decimal totals. |
| R10 | D02-05 | Annual grouping, previous_management, dashboard statistics. |
| R11 | D02-05 | Daily/monthly/yearly PDF validity, content, totals, filename, local assets. |
| R12 | D02-05 | Public report flags, date range, expiry command, business settings with fake WhatsApp. |
| R13 | D02-05 | WhatsApp session/QR/chats/contacts/verify/terminate, exact fake HTTP contracts, DB state, errors. No real sleeps. |
| R14 | D02-05 | Monthly PDF send, synthetic recipients, media payload, error response. |
| R15 | D02-05 | Route/middleware contracts, Blade render, JS/AJAX payloads, asset build, scheduler registration. |
Record targeted checks per task and full baseline per major stage. Existing failures require explicit disposition; never weaken assertions.
