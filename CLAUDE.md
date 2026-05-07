# CLAUDE.md — Folio Take-Home

## Project Overview

Folio is a PHP 8.3 / SQLite document-sharing app in Docker. Staff create documents, share them via one-time links. We are extending it with three features (see `tasks/` directory).

## Codebase Map

```
public/admin.php     ← Staff dashboard: create docs + list all docs
public/share.php     ← Generate share link (hex token) for a document
public/view.php      ← Recipient views doc via share token
public/index.php     ← Redirects to admin.php
public/assets/style.css ← CSS variables, already has datetime-local input styling
lib/bootstrap.php    ← db(), current_staff(), audit_log(), random_token(), h()
lib/layout.php       ← render_header(), render_footer()
schema.sql           ← Base schema (DO NOT EDIT — use migrations)
seed.php             ← Deletes db.sqlite, rebuilds from schema.sql, inserts test data
tests/test.php       ← Test harness: re-seeds DB, runs assertions
```

## Schema

```sql
staff(id, email, name)
documents(id, title, body, created_by → staff, created_at)
shares(id, document_id → documents, token UNIQUE, recipient_email, created_at)
audit_log(id, staff_id, action, entity_type, entity_id, details JSON, created_at)
```

## Running

```bash
docker compose up                                  # Seeds DB, starts at localhost:8000
docker compose exec app php tests/test.php         # Run tests
```

Every `docker compose up` re-seeds DB from scratch. PHP file changes are live (volume mount).

## Key Patterns

- `db()` returns singleton PDO. Use prepared statements everywhere.
- `audit_log('action', 'entity_type', $id, ['key' => 'val'])` for every create/update.
- `h($string)` for all HTML output. Never echo raw input.
- Auth is hardcoded to staff ID 1. Don't build auth.
- No router. Each `.php` in `public/` is a page.
- CSS classes: `.card`, `.card-title`, `.form-field`, `.btn`, `.btn-link`, `.banner`, `.banner-success`, `.banner-error`, `.banner-warn`, `.data` (table), `.centered-message`, `.empty`, `.page-title`, `.page-subtitle`
- Timezone: `America/Chicago` in bootstrap. SQLite uses `datetime('now')`.

## Migration System

Create `migrations/` with numbered SQL files: `001_scheduled_publishing.sql`, etc. Modify `seed.php` to glob and execute them after `schema.sql`. Simple, fits the scale, keeps `docker compose up` working.

## Conventions

- Match existing code style exactly. No reformatting.
- Prepared statements for ALL queries with user input.
- Use existing CSS classes. Minimal new CSS.
- No new dependencies. No Composer, no npm. Plain PHP + SQLite.
- Don't over-engineer. This is a 200-line app.
- Don't edit `schema.sql` — use migration files.
- Don't refactor existing structure or add frameworks.

## Commit Strategy

Atomic, meaningful commits that tell a story. No "WIP" or "fix stuff."

## Screenshot Workflow

- Use **Playwright MCP tools** for all screenshots. Not Puppeteer.
- Navigate to `http://localhost:8000` via `mcp__playwright__browser_navigate`, then `mcp__playwright__browser_take_screenshot`.
- Use `mcp__playwright__browser_snapshot` to inspect accessibility tree.
- Check spacing, font sizes, colors, alignment against existing UI patterns.

## Before Submitting

1. `docker compose down && docker compose up` from scratch — everything works
2. `docker compose exec app php tests/test.php` — all tests pass
3. Commit log tells a clear story
4. No debug code or temp files committed

## Git Workflow

- Work on branch `takehome`. Create it if it doesn't exist.
- Commit after each meaningful unit of work using conventional commit prefixes: `feat:`, `test:`, `fix:`, `docs:`
- Never batch multiple features into one commit.
- First commit should be the CLAUDE.md and tasks/ files: `docs: add project context and task specs for AI-assisted workflow`
- Do not squash, amend, or rewrite history.
- Do not add "Authored by Claude Code" or any co-author trailers to commit messages.

## Testing

- App live-reloads on file changes (Docker volume mount). Just refresh the browser.
- Manual testing: always verify in the browser at http://localhost:8000 after each change.
- Automated tests: `docker compose exec app php tests/test.php`
- Run automated tests before every commit. Do not commit if tests fail.
- Use Playwright MCP to screenshot and visually verify UI changes.