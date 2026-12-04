# Test Log

University of Baguio Lost &amp; Found Management System — WEBSYS2 Final Project.

Every case below was run against the application over real HTTP, on a database
rebuilt with `php artisan migrate:fresh --seed` immediately beforehand. The
result recorded is what the application actually did, read back from the page
and from the database, not what the automated tests assert.

**Run on:** 4 December 2026 · **Commit:** `a83d9d7` · **PHP:** 8.4.26 · **Database:** SQLite

## Section I — the cases set by the manual

| # | Test | Expected result | Observed | Pass / Fail |
| --- | --- | --- | --- | --- |
| 1 | Guest opens the list and a detail page | Pages show, with no edit or delete controls | Directory 200, item page 200, no owner controls rendered | **Pass** |
| 2 | Guest opens the create form by typing its URL | Redirected to the login page | 302 to `/login` | **Pass** |
| 3 | Register a new account | Account created, logged in, name shown in the navigation | 302 after submit, row created, session active with Logout shown | **Pass** |
| 4 | Log in with a wrong password | Error message shown, email kept in the field | 302 back, error shown, `value="user@example.com"` retained | **Pass** |
| 5 | Owner edits their own record | Saves and shows the success message | 302, new title stored in the database | **Pass** |
| 6 | User opens another user's edit URL | 403 Forbidden | 403 | **Pass** |
| 7 | Non-admin opens an admin-only page | 403 Forbidden | Admin dashboard 403, category create 403 | **Pass** |
| 8 | Admin edits any record | Allowed | 302, new title stored | **Pass** |
| 9 | Attach, change and remove a pivot link with its extra data | Each change appears on the page and in the database | Note written to `item_tag.tag_note` and rendered on the item page | **Pass** |
| 10 | Open the has-many-through page | Shows the records reached through the middle table | 200, 3 claims reached through the items in Electronics | **Pass** |
| 11 | Submit a form with invalid data | Errors shown, old input kept, nothing saved | 302 back, item count unchanged at 20, field errors shown | **Pass** |
| 12 | Open a list page with query logging on | Same number of queries for 10 or 100 rows | Query count identical for 2 items and 12 items (automated test, 3 assertions) | **Pass** |
| 13 | Delete a parent record that has children | Follows the delete behaviour chosen | Category deleted, its items left with no category, which is what `nullOnDelete` does | **Pass** |

## Added cases, specific to this project

| # | Test | Expected result | Observed | Pass / Fail |
| --- | --- | --- | --- | --- |
| 14 | The person who reported an item tries to claim it | Refused, no claim stored | 403, claim count unchanged at 12 | **Pass** |
| 15 | One user files a second active claim on the same item | Refused by the active claim invariant | One active claim after the first, still one after the second attempt | **Pass** |
| 16 | A deactivated account tries to log in | Refused, no authenticated session | Request as that account returned 302 to login | **Pass** |
| 17 | Admin resolves a found item that has no approved claim | Refused, the item stays open | 403, status still `open` | **Pass** |
| 18 | Save an edit without choosing any tags | Records what `sync` does to the tags already attached | Update returned 302; the item went from 2 tags to 0 | **Pass**, see note |

## Note on case 18

Case 18 passes in the sense that it records real behaviour, but the behaviour
is worth changing. `ItemController@update` always calls `sync()` on the tags,
so saving the edit form without ticking any tag detaches every tag already on
the item, along with the notes on them. Nothing warns the person first. This
was found while writing this log and is tracked in the issues.

## What this log does not cover

- The four tests in `tests/Integration/ClaimConcurrencyTest.php` are opt-in and
  skipped by default. They need `LOSTANDFOUND_CONCURRENCY_TESTS=1` and a
  provisioned disposable database, because SQLite cannot exercise the row
  locking they test. They have not been run.
- Case 12 is recorded from the automated test rather than from a browser, as
  counting queries needs the query log.

## Automated test suite

`php artisan test` — **74 passed, 249 assertions**, on commit `a83d9d7`.
