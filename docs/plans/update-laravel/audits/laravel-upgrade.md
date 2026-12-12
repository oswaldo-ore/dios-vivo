# Partial static audit
Source main 4259e971b99e1ae164084f66329ea743108e2b01. No runtime verification. Reuse these findings; inspect missing edges only.
| ID | Evidence | Risk / action |
|---|---|---|
| AUD-001 | composer.json; app/Http/Kernel.php | Laravel 8, PHP constraints, Fruitcake CORS; resolve locked dependencies and official upgrade guides. |
| AUD-002 | Book::getDetailsOfBooksByYear; MonthlyClosure::saveCloseBoxByRangeDate; CloseBox::saveCloseBoxByYear | MySQL DATE_FORMAT/IF/decimal SQL; confirm production engine/version/sql_mode. |
| AUD-003 | phpunit.xml | Original DB overrides commented; verify prepared guard and dedicated DB before tests. |
| AUD-004 | BookController::store; Book::addDebeHaberBooks; Business::updateSaldoTotal | No visible encompassing transaction; characterize partial failures, no unsolicited fix. |
| AUD-005 | BookController::transferSave; Book::transfer | Paired entries and Transaction; global balance unchanged; rollback. |
| AUD-006 | MonthlyClosureController::closeManagementConfirm; MonthlyClosure::validRangeDate | Invalid range returns without explicit rollback; characterize boundaries. |
| AUD-007 | CategoryController::destroy | Catch returns success flash; record existing defect. |
| AUD-008 | ReportBookDiaryController::deleteBook | Soft delete and signed balance reversal. |
| AUD-009 | WhatsappBussines::getImageQr; WhatsappNodeJs::sendRequest | sleep(500), JSON/PNG and swallowed exceptions; deterministic fake, no real waits. |
| AUD-010 | BusinessController::index; MonthlyClosureController::sendBooksByRangePdf | Implicit WhatsApp calls and media send; fake transport. |
| AUD-011 | BusinessController::showReportPublic; app/Console/Kernel.php | Repeated flag and daily expiry command; verify command. |
| AUD-012 | package.json; report controllers | Mix 6, DomPDF; Snappy usage inventory before removal. |
| AUD-013 | WhatsappBussines::sendTextMessage; WhatsappNodeJs::__construct | Implicit nullable parameter and direct env access; PHP 8.4/config cache risks. |
Remaining: runtime, lockfile, migrations/factories, auth policies, frontend callers, scheduler, providers/helpers, other entry points, exact package compatibility and line references. Record evidence in this report; do not duplicate. No defects fixed without approval.