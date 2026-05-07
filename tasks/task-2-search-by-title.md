# Task 2: Search by Title (Share by Name)

## Customer Request (from README)

Staff should be able to find a document to share by searching for it by title, not just by scrolling a list. Decide what "search" means here — exact match, prefix, fuzzy, something else — and justify your choice.

## Constraints

- At least one test must cover this feature
- `docker compose up` must still work from a fresh clone

## Existing Behavior

- `admin.php` currently fetches all documents in a single query ordered by `created_at DESC`
- The documents table has no indexes beyond the primary key
- SQLite has built-in FTS5 module available, and LIKE is case-insensitive for ASCII

## Open Questions for Plan Mode Interview

- What type of search: exact, prefix, substring, or full-text? What's the justification at this scale?
- GET or POST for the search form? Implications for bookmarkability, browser back button, sharing URLs.
- What happens with SQL wildcard characters (`%`, `_`) in the search input?
- Does the search need to handle anything beyond title (e.g., body content, creator name)?
- What does the UI look like when there are no results?
- Should the search persist after creating a new document (redirect back with query param)?
- Does this need a schema change or index, or is the query change sufficient?