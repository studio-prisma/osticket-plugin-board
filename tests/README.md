# Tests

## Unit, no osTicket required

```bash
php tests/unit.php
```

| Area | What is checked |
|---|---|
| `BoardModel` | column order, nesting by `ticket_pid`, orphans when the parent is invisible, grandchildren, cycles in bad data, archived/deleted states, disabled statuses (column only while it holds cards), status abbreviations read from list properties, card order |
| `BoardRenderer` | escaping of every ticket field, staff vs. client fields, links, drag attributes, truncation notice |
| `NavInjector` | placement, idempotence, pages without the portal nav, escaping |
| `BoardLayout` | IDs from input and storage, order with new and unknown statuses, columns the page didn't show, hidden and collapsed state, grid tracks |
| Settings | defaults (client board off, abbreviations off), clamps for days and card limit, the abbreviation variable name |
| Output buffer | which scripts get one, never under the CLI |

`stubs/` holds empty stand-ins for the osTicket classes the plugin file extends. `PLUGIN_DIR` overrides the plugin location, default is the repository root.

## End-to-end, real osTicket

```bash
./dev/up.sh
cd tests/e2e
npm ci
npx playwright install chromium
npx playwright test
```

Runs against the stack from `dev/up.sh`, see [dev/README.md](../dev/README.md). One worker, file order: the specs change ticket statuses in the shared database.

| Spec | What is checked |
|---|---|
| `1-client.spec.js` | Navigation entry, exact ticket set per customer (own, organisation, no other org), cross-org sub-ticket hidden, read-only markup, no internal note, markup in a subject stays text, anonymous redirect, a client session can't reach `/scp/ajax.php/board` or the move endpoint, the client route refuses POST |
| `2-staff.spec.js` | Entry under Applications, full ticket set for the admin, drag and drop with reload, keyboard move, close confirmation (cancel and accept), CSRF refusal, archived/deleted/unknown status refused, view-only agent sees only their department, gets `403` on a visible ticket and the same `404` body for an invisible and a non-existent one; forced password change locks board and move endpoint; login and the logo open the board while the Tickets tab opens the ticket list, a login from a ticket link keeps it, the panel root after an expired session lands on the board, a pending password change wins, the setting off restores the ticket list; queue picker lists queues and own searches only, a saved search filters and stays selected, the Closed queue shows closed tickets only, another agent's private search by URL gives the same notice as a non-existent ID |
| `3-theme.spec.js` | Runs only with `dev/local/compose.override.yml`: board inside the themed chrome, columns side by side, screenshots desktop and mobile |
| `4-quickview.spec.js` | Quick view opens from a card and closes with Escape, markup in subjects stays text, summary and thread on one page with older entries opening and folding on click, sub-tickets listed under the thread with a subject opening that sub-ticket, assign, transfer and priority from the panel pickers without a core dialog, status in one click with the note saved alongside and undo from the toast, closing moves on to the next open card unless the setting is off, a work-through column moves on within the column for status changes and, once selected, other actions, a status in "Next ticket after changing to" moves on across the board, refer still opens the core dialog, `/board/act` refuses missing CSRF, unknown actions and values the pickers wouldn't offer, internal note stored as text and absent from the portal, note endpoint refuses missing CSRF, empty text, unknown tickets; view-only agent gets no forbidden action buttons, 403 on actions the role doesn't allow and the same 404 for invisible and missing tickets; a client session gets 403 on panel, note and actions |
| `6-extras.spec.js` | Due and priority tags (agent only), sort by priority and due date with memory, swimlanes by organisation with row-bound moves and shared totals, grouping by agent and department, column limit marking, live refresh in two sessions (swapped in when idle, offered when busy, quick view still works after a swap), a task closed elsewhere updates the badge, state endpoint headers and fingerprint change, tasks the agent may not open don't count |
| `7-status-list.spec.js` | A disabled status has no column, no quick-view button, no entry in the settings' status pickers, and the move endpoint refuses it; with a ticket in it the column stays, marked, is no drop target, the keyboard move skips it, the card moves out and the column goes; same in the grouped view; the client still sees that ticket. Status abbreviations: off by default; on, agent heads show the property value with the full name as tooltip and accessible name, statuses without a value keep their name, the grouped head row too, the client board keeps full names, an unknown or invalid variable name changes nothing |
| `5-visual.spec.js` | Visual walkthrough with screenshots in `dev/local/screens/`: agent board, hover, sub-tickets, quick view, toast after a move, drop target while dragging, filtered view, phone width for both boards. Checks layout rules a screenshot hides: no sideways page scroll, columns side by side or stacked by width, cards inside their column, quick view inside the viewport, toast goes away |
| `8-search-teams.spec.js` | Search: live filter by ticket number, task number, requester email, sub-ticket and several words, count line, link to osTicket's search on no match, Escape clears, `/` focuses, lanes without hits fold away, the filter survives reload and live refresh, client search without agent fields. Team filter: multi-select narrows on the server in every grouping, "Without team", tickets of team members, on top of a saved search, remembered per agent in a second session, nothing checked means all. Queue, sort and grouping remembered per agent in a second session, not by the state endpoint. Saved views: save, pick, delete, CSRF refused, invalid name refused, unknown index is the default view. View-only agent: team filter and search never show a foreign ticket, state endpoint counts the same, an admin's view and another agent's private search smuggled into a view stay unreachable |
| `9-columns.spec.js` | Column layout: move, collapse and hide through the column menu, by dragging the head and in the toolbar list, kept after a reload; reset; a collapsed column takes a card; the search shows a match in a hidden column; quick filters by due date with counts, combined with the search and kept after a reload; grouped head row and lanes stay aligned; menus stay on screen from 375 to 2560 px. The default for everyone is set by administrators only, an own layout wins, the endpoint refuses missing CSRF, unknown operations and unknown statuses |

The close test writes `dev/local/mail-check.json`: how many mails Mailpit received for the requester before and after the status change. It records the behaviour; it doesn't assert it, because that depends on osTicket's alert settings, not on the plugin.

## Not covered

- osTicket 1.17, Nginx, MySQL
- Browsers other than Chromium
- Very large installations (the card limit is tested as a clamp, not under load)
