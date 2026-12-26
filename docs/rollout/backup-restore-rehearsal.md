# Backup / Restore Rehearsal Record (P1.6)

*First rehearsal: 2026-12-25. Required evidence gate before any production growth migration. Repeat before each production deploy window.*

## 1. Snapshot

| Fact | Value |
|---|---|
| Source | Live production database `kfdigita_hankhome_stg` (MariaDB 10.11.20) |
| Method | `mysqldump --single-transaction` (no table locks, consistent InnoDB snapshot), piped through gzip |
| Output | `~/backups/kfd-prod-snapshot-20261225.sql.gz` on the cPanel host — 354K compressed, directory `chmod 700`, file created by pipe with default umask |
| Dump duration | **< 1 second** (74 tables, small database) |
| Credential handling | `--defaults-file` temp cnf, 600 perms, deleted immediately after; credentials never echoed |

## 2. Restore rehearsal (isolated)

| Fact | Value |
|---|---|
| Target | Scratch database `kfdigita_restore_test` created via cPanel uapi, dropped after verification |
| Restore duration | **< 1 second** |
| Verification | Table count 74/74 match; `users` 9/9; `leads` 745/745 — exact row-count parity on spot-checked high-value tables |
| Cleanup | Scratch database dropped via uapi after verification; snapshot retained as pre-growth baseline |

## 3. RPO / RTO record

| Metric | Measured | Notes |
|---|---|---|
| **RPO** (recovery point objective) | Snapshot is a consistent point-in-time capture (single-transaction). Achievable RPO = time since last snapshot. Currently manual — **no automated backup schedule exists yet**; cPanel/host-level backups unverified. Owner decision pending: automated snapshot cadence (recommendation: daily cron + off-host copy) | The largest residual data-loss exposure |
| **RTO** (recovery time objective) | **Minutes** — dump + restore each complete in under a second at current data size; end-to-end restoration including verification and DNS/app repointing is dominated by operator action time, not data size | Re-verify as data grows |

## 4. Required follow-ups (owner-gated)

1. Automated snapshot cadence (cron) with rotation + off-host copy; encrypt or relocate per security posture notes.
2. Pre-deploy snapshot step must be part of the (not yet written) owner-approved production deploy process.
3. Rehearsal must be re-run after any infrastructure change and before the first growth production migration.
