# Task 1: Scheduled Publishing

## Customer Request (from README)

Staff should be able to prepare a document in advance and have it become visible to recipients at a specific date and time. Before that time, someone hitting the share link should see a "not yet available" message instead of the document.

## Constraints

- Schema changes must go through a migration file, not by editing `schema.sql`
- There is no migration system yet — you decide how to organize one (this is the first feature, so it must be built here)
- At least one test must cover this feature
- Document creation and scheduling changes must be logged to `audit_log`
- `docker compose up` must still work from a fresh clone
- Note: `seed.php` deletes and recreates db.sqlite from `schema.sql` on every `docker compose up`

## Existing Behavior

- CSS already has styling for `input[type=datetime-local]` (style.css line 146)
- Timezone is set to `America/Chicago` in bootstrap.php
- SQLite stores timestamps via `datetime('now')` which returns UTC
- The 404/invalid-link page in view.php uses a `.centered-message` pattern

## Open Questions for Plan Mode Interview

- How should the migration system work given that seed.php rebuilds from scratch every time?
- What happens with timezone mismatches between the datetime-local input (no timezone), PHP's configured timezone, and SQLite's UTC storage?
- Should scheduled documents be shareable before their publish time (link exists but content gated) or should sharing be blocked entirely until published?
- What should the admin UI show for scheduled vs published documents?
- Should there be a way to edit or remove the scheduled time after creation?
- What does "not yet available" look like to the recipient — how much info do you reveal (title? scheduled time? nothing?)?