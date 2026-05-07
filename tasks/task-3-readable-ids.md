# Task 3: Human-Readable Document IDs

**Only attempt this if Tasks 1 and 2 are done and tested.**

## Customer Request (from README)

Today documents are identified by auto-increment integers (`#1`, `#2`) and share links use opaque hex tokens. Customers want each document to have a short, readable ID — something a person could say out loud, type into a URL, or paste into an email. Examples: `welcome-2026`, `onboarding-packet-3k`, `FOLIO-7QX4`.

The exact format, length, and URL structure are your call. Think about collisions, guessability, and how this interacts with the existing share-token mechanism.

## Constraints

- Schema changes must go through a migration file
- At least one test must cover this feature
- Document creation must be logged to `audit_log`
- `docker compose up` must still work from a fresh clone

## What the README Intentionally Leaves Open

- Whether readable IDs **replace** the existing share-token mechanism or **complement** it (there are real tradeoffs either way — privacy, guessability, link permanence)
- The URL structure for viewing a document
- How this interacts with the other two features

## Open Questions for Plan Mode Interview

- Replace or complement share tokens? What are the security implications of each?
- What ID format: title-based slug + random suffix, random word combo, namespaced prefix + alphanumeric? Tradeoffs around length, memorability, collision probability, guessability.
- How to handle collisions on the UNIQUE constraint?
- What happens with titles that are very short, very long, all special characters, or non-ASCII?
- Should existing documents get backfilled with readable IDs, or only new ones?
- Where does the readable ID appear in the UI — admin list, share page, recipient view, all three?
- If the readable ID appears in a URL, does that URL require a share token for access, or does knowing the readable ID grant access? (This is the core security question.)