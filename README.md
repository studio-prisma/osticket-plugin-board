# Ticket Board for osTicket

[![Validate](https://github.com/studio-prisma/osticket-plugin-board/actions/workflows/validate.yml/badge.svg)](https://github.com/studio-prisma/osticket-plugin-board/actions/workflows/validate.yml)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](LICENSE)

A Kanban-style board for osTicket. One column per ticket status, sub-tickets folded under their parent. Agents drag cards to change the status. Clients get a read-only board of the tickets they can already see in the portal.

**[Deutsche Fassung →](README.de.md)**

---

## What it does

| | Agent panel | Client portal |
|---|---|---|
| Where | "Board" tab before Tasks and Applications → Board (`/scp/ajax.php/board`), and the panel's start page: after login and on the logo (setting) | "Board" in the portal navigation (`/ajax.php/board`) |
| Which tickets | Exactly what the agent's departments, assignments and referrals allow (`Staff::getTicketsVisibility()`, same as the queues) | Own tickets, organisation tickets if the organisation shares them, collaborations if enabled (same three sources as the portal's ticket list) |
| Filter | Any queue or saved search of the agent panel, picked above the board, remembered per agent across sessions and browsers | No |
| Search | Field above the board, filters the cards as you type: ticket number, task number, subject, requester name and email, organisation, department, assignee, team, sub-tickets. `/` jumps into it, `Esc` clears it. With no match, or when the board was cut at its card limit, a link runs the same words through osTicket's ticket search | Same field, over number, subject, department and sub-tickets |
| Team filter | Several teams at once, plus "Without team", on top of the selected view and independent of the grouping. Remembered per agent, across sessions and browsers | No |
| Saved views | "My views" in the View picker: queue, team filter, sort and grouping under a name, saved and deleted on the board. Each agent sees only their own | No |
| Change status | Drag and drop, or `Alt+←` / `Alt+→` on a focused card. Closing asks first | No |
| Quick view | Click or `Enter` on a card: the ticket's tasks, osTicket's ticket preview, summary, recent thread and sub-tickets on one page, plus the actions the agent's role allows. Closing a ticket from it moves straight on to the next open card; work-through columns such as a triage status move on within the column (settings) | No |
| Actions | One click for status, claim, release, mark answered. Pickers in the panel for agent, team, department and priority. Refer and add task open osTicket's dialogs. A status change can be undone from the toast | No |
| Internal note | From the quick view, as plain text. Text in the note field is saved with whichever action you click next | No |
| Due and priority | Tags for overdue, due today, due tomorrow, and High/Emergency priority | No |
| Sort | Last updated, due date, priority, newest, number; remembered per agent | No |
| Group | Rows per organisation, assignee (or team) or department, column heads with totals on top; remembered per agent | No |
| Column limits | Optional per status; a column over its limit is marked | No |
| Column heads | Status name, or a short form from a status list property (setting), full name as tooltip | Status name |
| Live refresh | Changes made elsewhere appear by themselves while you're idle, or behind a "Show updates" button while you're working | No |
| Shown per card | Number, subject, requester, department, assignee, last update, overdue flag | Number, subject, department, last update |
| Sub-tickets | Folded list under the parent, each with its own status | Same, limited to sub-tickets the client may see |
| Tasks | Badge with the number of open tasks on the card. In the quick view: number, title, assignee, due date (overdue marked) and status, open ones first, completed ones folded; the number opens the task | No, tasks are internal |
| AI Actions | With the [AI Actions](https://github.com/studio-prisma/osticket-plugin-ai-actions) plugin (0.5.3+): its assistant can plan "release assignment" and "mark answered/unanswered" through the board's own handler, and cards with a waiting proposal of an AI agent get a dot | No |

**Filters are osTicket's own, plus a team filter and a search.** The "View" picker lists the queues and saved searches the agent sees under Tickets, with the same access check (public queues, own private searches, never another agent's). Filters are created and saved where they always are: Tickets, then Search, then Save. The board applies their criteria and the same visibility rules as the ticket list. Sub-tickets the queue hides as rows still show up folded under their parent, limited to what the agent may see.

The team filter narrows whatever the view shows to tickets of the picked teams: tickets whose assigned team is one of them (the column of osTicket's "Assigned Team" search criterion), and tickets assigned personally to a member of one of them (Admin Panel, Agents, Teams, Members). It only narrows; the agent's visibility applies first. The selection is stored per agent in osTicket's config table (namespace `studio-prisma.board.staff.<id>`), together with the last view, sort and grouping and the saved views. A saved search can filter by team too, but it replaces the queue and can't hold the board's sort and grouping; the team filter combines with any view.

Columns can be reordered, collapsed and hidden, by dragging a column's head, through its menu, or in the "Columns" list in the toolbar. The layout belongs to the agent, not to a saved view, and is stored with the other choices above. Administrators can make their layout the default for everyone (namespace `studio-prisma.board.default`); an agent's own layout wins over it. Hiding a column only affects the display: the search still finds its cards and then shows the column.

Next to the search, "Overdue", "Today" and "This week" filter the open tickets by due date, each with its count. A manual due date wins over the SLA one, as in osTicket. "This week" runs from today to Sunday and leaves out overdue tickets.

The search never leaves the browser. Each card carries the text it can be found by, rendered and escaped on the server from fields the viewer already sees, and the board hides the cards that don't contain every word typed (case and accents don't matter). It works on the cards the board loaded; message text isn't on the board, so for that and for tickets beyond the card limit the link hands the words to osTicket's own search, which applies its own rules.

**Actions run through osTicket's own code.** The quick view only offers what the ticket view would offer the same agent. Status, claim, release, mark answered, assign, transfer and priority run on click through `/board/act`, which checks the same role permissions as the core dialog and then calls the same core methods with the same forms (`setStatus()`, `claim()`, `release()`, `markAnswered()`, `assign()`, `transfer()`, `updateField()`). Pickers only list what the core dialog would list, and the endpoint refuses anything else. Alerts and the ticket history come from osTicket. Refer and add task still open the core dialogs. Notes end in the core's `Ticket::postNote()` and are stored as plain text.

**Tasks follow osTicket's rules twice.** The quick view of a ticket the agent may not see answers 404, as before, so none of its tasks show. Of a visible ticket, a task is listed and counted only if `Task::checkStaffPerm()` lets the agent open it (department access, assignment or team), so every listed task opens in `scp/tasks.php`. osTicket's own Tasks tab lists all tasks of a visible ticket; the board shows the subset the agent can also open. At most 50 per ticket; beyond that a hint points to the Tasks tab.

Sub-tickets are read from `ost_ticket.ticket_pid`. That's the column osTicket's merge feature and the common sub-ticket plugins write. No thread entries are loaded, so internal notes can't reach either board.

No core file is patched and no file is copied outside the plugin folder. The plugin uses hooks osTicket 1.18 has: `Application::registerStaffApp()` for the menu entry, the `ajax.scp` and `ajax.client` signals for its routes. The portal navigation entry and the agent panel's "Board" tab go in through an output buffer, because neither navigation has a hook for them.

Why `ajax.php` and not osTicket's `apps/` folder: in 1.18.4 and 1.18.5 neither app dispatcher can be reached, and osTicket's development branch is unchanged (checked December 2026). `apps/dispatcher.php` dies with a fatal error (it requires `client.inc.php` by a path that doesn't resolve from `apps/`), and `scp/apps/dispatcher.php` refuses direct calls and expects an `scp/apps.php` the release doesn't ship. The alternatives cost more than they bring: an own entry file under `scp/` would have to be copied outside the plugin folder and lives through no core update, a core patch has to be carried along with every release. The price of `ajax.php` is that code treating it as "not a page" skips the board; the plugin sets up navigation and account checks itself. To be reopened when osTicket ships a working dispatcher.

---

## Requirements

- osTicket **1.18.x** (tested: 1.18.4). Plugin instances, as introduced in 1.17, are required.
- PHP **8.0 to 8.4** (syntax-checked on all five; the end-to-end run uses 8.3)
- No web server changes. The board runs on the same `ajax.php` paths osTicket's own pages already call, so whatever makes osTicket work (Apache, or Nginx with `PATH_INFO`) is enough.

---

## Install

Full guide: **[docs/INSTALL.md](docs/INSTALL.md)** ([deutsch](docs/INSTALL.de.md)).

Short version:

1. Download `board-<version>.zip` from the [latest release](https://github.com/studio-prisma/osticket-plugin-board/releases/latest) and unzip it into `include/plugins/`, so you get `include/plugins/board/plugin.php`.
2. Admin Panel → Manage → Plugins → Add New Plugin → **Ticket Board** → Install.
3. Open the plugin, add an instance, enable it. Agent board on, client board off (default).
4. Run the smoke test in INSTALL.md. Only then switch on the client board.

---

## Configuration

| Setting | Default | Purpose |
|---|---|---|
| Agent board | on | Entry under Applications, routes under `/scp/ajax.php/board` |
| Agent navigation tab | on | "Board" tab in the agent panel's top navigation, before Tasks. Applications keeps its entry |
| Board as start page | on | The board replaces the ticket list as the start page (`scp/index.php`): after logging in, on the logo and on the "Agent Panel" link. A login from a link (e.g. a ticket in an alert mail) still opens that link; a pending password change or 2FA step comes first. The Tickets tab still opens the ticket list |
| Client board | **off** | Read-only board in the portal. Off means the route answers 404 |
| Client navigation link | on | "Board" in the portal navigation. Off: reachable by URL only |
| Closed tickets, days | 14 | In the default view, closed columns show tickets closed within this window. `0` hides closed columns. With a queue or search selected, its criteria decide instead |
| Column limits | empty | Status name and limit, e.g. `In Progress=5; Open=20`. Marked only, nothing is blocked |
| Status abbreviations | empty | Variable name of a property of the Ticket Status list (Admin Panel → Manage → Lists → Ticket Status → Properties), e.g. `abbrev`. Agent board column heads show the status's value for it, the full name stays the tooltip and what screen readers announce. Statuses without a value keep their name. Empty: off. The client board always shows full names |
| Next ticket after closing | On | After closing a ticket from the quick view, the panel opens the next open card. Off: it stays on the closed ticket |
| Next ticket after changing to | none | Open statuses that, picked in the quick view, also move on to the next open card, wherever the ticket came from |
| Next ticket from these columns | none | Work-through columns, e.g. a triage status. An action on a ticket in one of them opens the next card of the same column; when the column is empty, the quick view closes. Takes precedence over the two settings above |
| Actions that move on in these columns | status change | Which actions count in those columns: status change, assign/claim/release, transfer, priority, mark answered |
| Live refresh, seconds | 60 | How often the agent board checks for changes. `0` switches it off; otherwise 15 to 600 |
| Maximum cards per board | 300 | Tickets loaded per page view, newest activity first (10 to 2000) |

Colours and radii are CSS custom properties on `.spb-wrap`. Override them from your own stylesheet:

```css
.spb-wrap { --spb-accent: #330066; --spb-radius: 8px; }
```

All properties: top of [assets/board.css](assets/board.css). A dark theme sets the surfaces too: `--spb-drawer-bg`, `--spb-drawer-solid`, `--spb-card-bg`, `--spb-col-bg`, `--spb-fill`, and `--spb-accent-fill` when the accent is too light to carry white text.

The board follows the system settings for reduced motion (the quick view fades instead of sliding), reduced transparency (solid panel) and increased contrast.

---

## Testing

```bash
php tests/unit.php              # no osTicket needed
./dev/up.sh                     # local osTicket 1.18.4 in Docker, seeded
cd tests/e2e && npm ci && npx playwright test
./dev/down.sh
```

The unit tests cover grouping, nesting, escaping, the navigation injection and the config clamps. The end-to-end suite runs against a real osTicket with three customers in two organisations and two agents with different roles. It checks what each of them sees, drag and drop, CSRF, permission refusals, and that markup in a subject stays text. Details: [tests/README.md](tests/README.md).

Mail: a status change from the board goes through the same `Ticket::setStatus()` as the core status dialog, without a comment. In the end-to-end run with osTicket's default alert settings, closing a ticket sent no mail to the requester (Mailpit, 0 before, 0 after). Your alert settings decide; the plugin adds no mail of its own.

Not verified: osTicket 1.17, Nginx, MySQL instead of MariaDB, other portal themes than the stock one plus one custom theme.

---

## Known limitations

- **One page, no paging.** The board shows at most "Maximum cards" tickets, newest activity first. A notice appears when tickets were left out.
- **The search covers the loaded cards only**, not message text and not tickets beyond the card limit; the link to osTicket's search covers both. Column counts stay totals while searching (limits are about the real load); the line next to the field says how many cards match.
- **Saved views can't be renamed or shared.** Saving under an existing name replaces that view; up to 20 per agent.
- **A moved card stays until reload.** If a status change takes a ticket out of the selected queue (say, closing it in "Open"), the card stays in its new column until the page is reloaded.
- **Search criteria osTicket doesn't support are ignored**, on the board as in the ticket list. That's osTicket's behaviour for saved searches, not a filter of the plugin.
- **No reply to the customer from the board.** Replies stay in the ticket view (the quick view links to it). Mark as overdue, merge, link and the full edit form aren't offered either; they're one click away in the ticket view.
- **Direct actions skip the core dialog's comment field.** A status change from the quick view has no comment of its own; write it in the note field first and it is saved as an internal note with the change. The reply to the customer stays in the ticket view.
- **After an action the quick view stays on the ticket**, or, after closing it and with "Next ticket after closing" on, moves to the next open card in board order (further down the column, then the next open column). With no open card left, the panel closes. Undo sets the previous status again; it doesn't remove a note saved with the change.
- **Notes from the board skip the ticket lock.** osTicket's lock only guards the ticket view's own forms against double posting; the note itself goes through the same `Ticket::postNote()`.
- **Rows don't change ownership.** In a grouped view a card moves between statuses within its row; dropping it into another organisation's or agent's row does nothing. Reassign through the quick view.
- **Due tags are for what needs attention:** overdue, today, tomorrow. A due date days away (often just the default SLA) gets no tag; "Sort: Due date" still orders by it.
- **Live refresh reloads the whole board** in the background when something changed, and it pauses in background tabs. With many agents and short intervals that's one extra page render per agent per change; 60 seconds is the default for a reason.
- **Dragging changes the status only.** Assignment, priority and the rest go through the quick view. The order of cards within a column isn't stored.
- **Children don't follow.** Moving a parent card changes the parent only. Sub-tickets keep their status.
- **Disabled statuses** (Admin Panel → Lists → Ticket Status → Disable) get no column and aren't offered in the quick view or the settings' status pickers, as in osTicket's own status menu. While tickets still sit in one, its column stays, marked, so they don't drop off the board: cards can be moved out of it, not into it. Undo from the toast can't move a ticket back into a disabled status either.
- **One level shown.** Deeper hierarchies are flattened under the top-most visible ancestor.
- **Navigation entry depends on the portal markup.** It's placed after the last item of `<ul id="nav">`. A theme that replaces the header template without that list gets no link; the board stays reachable at `/ajax.php/board`.
- **Guest sessions** (ticket access links) don't get a board. They're bound to one ticket.
- **Not for osTicket 2.0** as long as 2.0 changes the plugin format.

---

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security issues: see [SECURITY.md](SECURITY.md), never a public issue.

## License

[GPL-2.0-or-later](LICENSE) © studio-prisma. The plugin extends osTicket's GPL classes, so it carries osTicket's licence.
