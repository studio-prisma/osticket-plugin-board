# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), versioning: [SemVer](https://semver.org/).

## [Unreleased]

### Fixed

- Live refresh gives up on a request after ten seconds and tries again in the next round. Before, a board request the server never answered stopped live refresh until the page was reloaded.

### Changed

- New example colour in the theming section of the README and the stylesheet comment.
- CI: a failed end-to-end run keeps the web server and database logs of the test stack next to the Playwright report.

## [0.9.1] - 2026-12-30

### Fixed

- Live refresh notices task changes. A task added, removed, closed or reopened elsewhere now updates the "open tasks" badge within the refresh interval; before, only the next board load did. Tasks the agent may not open don't trigger a refresh.

## [0.9.0] - 2026-12-30

### Added

- Quick filters next to the search on the agent board: Overdue, Today, This week, each with its count. One click filters, a second click clears. They work in the browser like the search, combine with it, and stay through live refresh and reloads in the same tab. "This week" runs from today to Sunday and leaves out overdue tickets.
- Column layout on the agent board: drag a column by its head, or use its menu to move, collapse or hide it. A collapsed column is a narrow strip that still takes cards. "Columns" in the toolbar lists all columns with checkbox, count and arrows. Changes are saved at once for the agent; administrators can make their layout the default for everyone. An agent's own layout wins over the default, "Reset" goes back to it. Stored in osTicket's config table through `POST /scp/ajax.php/board/columns` (CSRF-checked). While searching, a hidden or collapsed column with a match is shown.

### Fixed

- Queue and saved-search names with `&`, `<`, `>` or quotes showed as `&amp;`, `&gt;` and so on in the View picker and the page heading. osTicket stores these titles HTML-encoded, and the board encoded them a second time.

### Changed

- CI: all GitHub actions pinned to commit SHAs instead of tags; actionlint runs from the shared
  action in `github-config-security-workflow` with checksum check (security workflow v1.2.1).
- Semgrep: hash calls that build identifiers, fingerprints and cache busters are marked as
  non-security uses. No change in behaviour.

## [0.8.0] - 2026-11-08

### Added

- "Board" tab in the agent panel's top navigation, before Tasks, highlighted while the board is open. Setting "Agent navigation tab", on by default. The entry under Applications stays. osTicket builds these tabs without a hook, so the tab goes into the finished page through an output buffer, the same way as the portal entry; downloads, exports, prints, login and AJAX calls are not buffered.

## [0.7.0] - 2026-11-07

### Added

- Search field above both boards. It filters the cards as you type, in the browser, without a request: ticket number, task number, subject, requester name and email, organisation, department, assignee, team and sub-tickets on the agent board; number, subject, department and sub-tickets on the client board. Several words must all match, case and accents don't matter. `/` jumps into the field, `Esc` clears it, and the filter stays through live refresh and reloads in the same tab. With no match, or when the board was cut at its card limit, the agent board links the same words to osTicket's ticket search.
- Team filter on the agent board: several teams at once plus "Without team", applied on the server on top of the selected queue or saved search, independent of the grouping. A team covers tickets assigned to the team and tickets assigned personally to one of its members. The last selection is stored per agent in osTicket's config table and survives logging out.
- Saved views: "My views" in the View picker stores queue, team filter, sort and grouping under a name. Saved and deleted on the board through `POST /scp/ajax.php/board/view` (CSRF-checked); each agent sees only their own, up to 20.

### Changed

- The live-refresh check passes the page's team filter along, so two tabs with different filters each compare against their own board.
- The selected view (queue or saved search), sort and grouping are remembered per agent in the same config row as the team filter, across sessions and browsers, instead of per session.
- Uninstalling leaves the agents' board preferences and saved views in the config table; `docs/INSTALL.md` has the statement to remove them.
- `LICENSE` contains only the GPL-2.0 text, so GitHub detects the licence.
  Removed a header that wrongly claimed earlier releases were MIT-licensed.

### Security

- The team filter only narrows: it is added on top of `Staff::getTicketsVisibility()`, and a queue inside a saved view goes through the same access check as `?queue=` on every use. Team IDs and view names are validated before they reach the ORM or the page; card search text is escaped once, by `BoardRenderer::e()`.

## [0.6.0] - 2026-11-02

### Added

- Actions for the assistant of the [AI Actions](https://github.com/studio-prisma/osticket-plugin-ai-actions) plugin, registered through its `ai-actions.tools` signal: "Release assignment" and "Mark as answered/unanswered". They run through the quick view's own handler, so its permission checks apply to the agent who confirms. Without AI Actions nothing changes.

## [0.5.0] - 2026-11-01

### Added

- The quick view lists the ticket's tasks above the preview: number (opens the task), title, assignee, due date with overdue marked, and status. Open tasks come first, earliest due date first; completed ones are folded below. A ticket without tasks says "No tasks.". Agent board only, never on the client board.
- Agent cards with open tasks carry a badge with their number, also on closed tickets.
- Both list and badge include a task only if `Task::checkStaffPerm()` lets the agent open it, on top of the ticket visibility the quick view already checks.

## [0.4.0] - 2026-11-01

### Added

- Custom properties for the colours that were still fixed, so a dark theme can restyle the whole board: `--spb-drawer-bg` and `--spb-drawer-solid` (quick view surface, translucent and for reduced transparency), `--spb-fill` and `--spb-fill-strong` (column count, close button), `--spb-accent-fill` (accent buttons with white text, defaults to `--spb-accent`) and `--spb-soon` ("due today/tomorrow" tag). The quick view's action panel now uses `--spb-col-bg`. Defaults look as before.

- Setting "Status abbreviations" (off by default): the variable name of a property of the Ticket Status list. Agent board column heads then show the status's value for that property instead of its name; the full name is the tooltip and stays the heading's text for screen readers. Statuses without a value keep their name. The client board always shows full names.

### Fixed

- Statuses disabled in the status list (Admin Panel, Lists, Ticket Status) no longer show up as empty columns, as quick-view status buttons or in the settings' status pickers. A disabled status keeps its column, marked, while tickets still sit in it, so they don't drop off the board; cards can be moved out of it but not into it. The move and action endpoints refuse a disabled status, as osTicket's own status menu doesn't offer one.

## [0.3.3] - 2026-10-31

### Added

- The quick view lists a ticket's sub-tickets under the thread: number, subject, assignee and status. The subject opens the sub-ticket in the quick view, the number its ticket page. Only sub-tickets the agent may see are listed, at most 50.

## [0.3.2] - 2026-10-31

### Changed

- The quick view shows the ticket summary and the recent thread (osTicket's last six entries) on one page instead of behind tabs. Older entries come folded and open on click, as in osTicket's own preview.

## [0.3.1] - 2026-10-31

### Changed

- "Board as start page" now covers the whole start page (`scp/index.php`): the logo and the "Agent Panel" link open the board too, not only the login. The decision moved to the end of the request, after osTicket has checked the agent, so an expired session, a pending password change or 2FA setup always get osTicket's own response. The login mark from 0.3.0 is gone.

## [0.3.0] - 2026-10-31

### Added

- Board as the agents' start page after login, setting "Board as start page", on by default. A login from a link keeps its target, a pending password change or 2FA step comes first, and the Tickets tab is unchanged.
- Settings "Next ticket after changing to" (open statuses that move on like closing does) and "Next ticket from these columns" (work-through columns such as triage: the quick view moves to the next card of the same column and closes when it is empty), with "Actions that move on in these columns" to count assign, transfer, priority or mark answered as well as status changes.

## [0.2.0] - 2026-10-31

### Added

- Quick-view actions run directly: status, claim, release and mark answered in one click; assign to agent or team, transfer and priority through pickers in the panel. New endpoint `/board/act` with the permission checks of the core dialogs. Refer and add task still open osTicket's dialogs.
- Text in the quick view's note field is saved as an internal note with whichever action runs next.
- "Undo" in the toast after a status change from the quick view.
- Closing a ticket from the quick view opens the next open card on the board instead of the closed one: further down the same column, then the next open column; the panel closes when no open card is left.
- Setting "Next ticket after closing", on by default.

### Changed

- The quick view no longer reloads the page after an action; it refreshes the board in place. The note field sits above the actions.

## [0.1.0] - 2026-10-31

### Added

- Agent board under Applications → Board: one column per open and closed status, cards with requester, department, assignee, last update and overdue flag.
- Status change by drag and drop or `Alt+←` / `Alt+→`, with the permission checks of the core status dialog and a confirmation before closing.
- Queues and saved searches of the agent panel as board filters: picker above the board, same access check and visibility rules as the ticket list, choice remembered per session.
- Quick view on the agent board: osTicket's ticket preview with the actions the agent's role allows (status, assign, claim, release, transfer, refer, mark answered, priority, add task), each opening the core dialog; internal note as plain text via `Ticket::postNote()`.
- Read-only client board in the portal (off by default), limited to the tickets the portal's own ticket list shows.
- Sub-tickets from `ticket_pid`, folded under their top-most visible parent, each with its own status.
- Portal navigation entry via output buffer, without core patches.
- Settings: agent board, client board, navigation link, closed-ticket window, card limit.
- Due and priority tags on agent cards (overdue, today, tomorrow; High and Emergency).
- Sort within columns by last update, due date, priority, newest or number.
- Swimlanes by organisation, assignee or department, with shared column totals.
- Optional column limits per status, marked when exceeded.
- Live refresh: the agent board picks up changes made elsewhere, quietly when idle, behind a button when busy.
- Colours and radii as CSS custom properties for themes.
- Visual design: hierarchy from type, not coloured borders; one status dot per column; quick view as a translucent panel that slides in and out on the same path; toast and an on-card confirmation after a move; press feedback; `prefers-reduced-motion`, `prefers-reduced-transparency` and `prefers-contrast` variants.
- English and German UI strings.
- Local test stack (osTicket 1.18.4, MariaDB, Mailpit) and Playwright end-to-end suite.

[Unreleased]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.9.1...HEAD
[0.9.1]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.9.0...v0.9.1
[0.9.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.3.3...v0.4.0
[0.3.3]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.3.2...v0.3.3
[0.3.2]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/studio-prisma/osticket-plugin-board/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/studio-prisma/osticket-plugin-board/releases/tag/v0.1.0
