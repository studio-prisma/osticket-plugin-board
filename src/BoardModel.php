<?php

declare(strict_types=1);

/**
 * Turns flat ticket rows into board columns.
 *
 * Pure: no osTicket classes, no database. Everything that decides which
 * ticket ends up where lives here, so it can be tested without an install.
 *
 * Hierarchy comes from ost_ticket.ticket_pid only. The core FLAG_PARENT bit
 * is not consulted: plugins that link sub-tickets (e.g. a sub-ticket manager
 * or an API endpoint) commonly set ticket_pid without touching the flag.
 */
final class BoardModel
{
    /**
     * A status that is disabled in the status list (Admin Panel, Lists,
     * Ticket Status) keeps its column only while tickets of the view still
     * sit in it as cards, so they don't silently drop off the board. Without
     * cards it gets no column.
     *
     * @param array<int, array{id:int|string, name:string, state:string, sort?:int|string,
     *        enabled?:bool, abbrev?:string}> $statuses  enabled defaults to true
     * @param array<int, array<string, mixed>> $rows  keys: id, number, pid, status_id,
     *        subject, updated, dept, assignee, user, overdue
     * @param string $sort  one of self::SORTS; unknown values sort by update
     * @return array{columns: array<int, array{status: array, cards: array}>, count: int}
     */
    public static function build(array $statuses, array $rows, string $sort = 'updated'): array
    {
        $columns = array();
        foreach (self::sortStatuses($statuses) as $s) {
            $id = (int) $s['id'];
            $columns[$id] = array(
                'status' => array(
                    'id'      => $id,
                    'name'    => (string) $s['name'],
                    'state'   => (string) $s['state'],
                    'enabled' => !array_key_exists('enabled', $s) || (bool) $s['enabled'],
                    'abbrev'  => (string) ($s['abbrev'] ?? ''),
                ),
                'cards'  => array(),
            );
        }

        // Only tickets whose status has a column take part. A ticket in an
        // archived or deleted state therefore neither shows up nor anchors
        // children.
        $byId = array();
        foreach ($rows as $r) {
            $r = self::normalise($r);
            if ($r['id'] > 0 && isset($columns[$r['status_id']])) {
                $byId[$r['id']] = $r;
            }
        }

        $children = array();
        $roots = array();
        foreach ($byId as $id => $r) {
            $root = self::rootOf($id, $byId);
            if ($root === $id) {
                $roots[$id] = true;
            } else {
                $children[$root][] = $r;
            }
        }

        foreach ($byId as $id => $r) {
            if (!isset($roots[$id])) {
                continue;
            }
            $kids = $children[$id] ?? array();
            usort($kids, static function ($a, $b) {
                return strcmp($a['number'], $b['number']);
            });
            $r['children'] = array_map(static function ($k) use ($columns) {
                $k['status_name'] = $columns[$k['status_id']]['status']['name'];
                $k['status_state'] = $columns[$k['status_id']]['status']['state'];
                return $k;
            }, $kids);
            $columns[$r['status_id']]['cards'][] = $r;
        }

        $cmp = self::comparator($sort);
        foreach ($columns as &$col) {
            usort($col['cards'], $cmp);
        }
        unset($col);

        // Dropped only now: a sub-ticket nested under a card elsewhere still
        // needed its disabled status for the badge above.
        $columns = array_filter($columns, static function ($col) {
            return $col['status']['enabled'] || $col['cards'];
        });

        return array('columns' => array_values($columns), 'count' => count($byId));
    }

    /**
     * A queue or saved-search title as typed. CustomQueue::update() stores
     * titles HTML-encoded (Format::htmlchars), unlike status, team and
     * department names, so escaping them on output would encode them twice.
     * Decoded exactly once; the result is plain text and still has to pass
     * through BoardRenderer::e().
     */
    public static function plainTitle(string $stored): string
    {
        return htmlspecialchars_decode($stored, ENT_QUOTES | ENT_HTML401);
    }

    /** Longest abbreviation a column head shows, in characters. */
    public const ABBREV_MAX = 12;

    /**
     * The value of one list property of a status, for the column head.
     * $properties is the status's `properties` column: JSON keyed by the
     * property field's ID, as TicketStatus::setConfiguration() stores it.
     * Older data keyed by the field's variable name is read too, the same
     * fallback TicketStatus::getConfiguration() has. Anything that isn't a
     * short single line of text gives ''.
     *
     * @param array|string|null $properties
     */
    public static function abbrevFrom($properties, int $fieldId, string $name): string
    {
        if (is_string($properties)) {
            $properties = json_decode($properties, true);
        }
        if (!is_array($properties)) {
            return '';
        }
        $value = $properties[(string) $fieldId] ?? null;
        if (($value === null || $value === '') && $name !== '') {
            $value = $properties[$name] ?? null;
        }
        if (!is_string($value) && !is_int($value)) {
            return '';
        }
        $value = trim((string) $value);
        if ($value === '' || !preg_match('//u', $value) || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return '';
        }
        return preg_match_all('/./su', $value) <= self::ABBREV_MAX ? $value : '';
    }

    /** Sort modes for cards within a column. The first is the default. */
    public const SORTS = array('updated', 'due', 'priority', 'created', 'number');

    /** Swimlane modes. '' means no lanes. */
    public const GROUPS = array('', 'org', 'agent', 'dept');

    private static function comparator(string $sort): callable
    {
        $updated = static function ($a, $b) {
            return strcmp($b['updated_raw'], $a['updated_raw']) ?: strcmp($a['number'], $b['number']);
        };
        // Empty values sort after everything else in ascending orders.
        $asc = static function (string $x, string $y): int {
            if ($x === $y) {
                return 0;
            }
            if ($x === '') {
                return 1;
            }
            if ($y === '') {
                return -1;
            }
            return strcmp($x, $y);
        };
        switch ($sort) {
            case 'due':
                return static function ($a, $b) use ($asc, $updated) {
                    return $asc($a['due_raw'], $b['due_raw']) ?: $updated($a, $b);
                };
            case 'priority':
                // Urgency 1 is the most urgent; 0 means unknown and goes last.
                return static function ($a, $b) use ($asc, $updated) {
                    $ua = $a['urgency'] ?: PHP_INT_MAX;
                    $ub = $b['urgency'] ?: PHP_INT_MAX;
                    return ($ua <=> $ub) ?: $asc($a['due_raw'], $b['due_raw']) ?: $updated($a, $b);
                };
            case 'created':
                return static function ($a, $b) use ($updated) {
                    return strcmp($b['created_raw'], $a['created_raw']) ?: $updated($a, $b);
                };
            case 'number':
                return static function ($a, $b) {
                    return strnatcmp($a['number'], $b['number']);
                };
            default:
                return $updated;
        }
    }

    /**
     * Splits a built board into swimlanes: one row per organisation, agent
     * (or team, if no agent) or department, each with every column. Lanes
     * are sorted by name; the lane without a value comes last.
     *
     * @return array<int, array{key:string, label:string, count:int, columns:array}>
     */
    public static function lanes(array $board, string $by, string $emptyLabel): array
    {
        $key = static function (array $card) use ($by): string {
            switch ($by) {
                case 'org':
                    return $card['org'];
                case 'agent':
                    return $card['assignee'] !== '' ? $card['assignee'] : $card['team'];
                case 'dept':
                    return $card['dept'];
            }
            return '';
        };

        $lanes = array();
        foreach ($board['columns'] as $ci => $col) {
            foreach ($col['cards'] as $card) {
                $k = $key($card);
                if (!isset($lanes[$k])) {
                    $lanes[$k] = array(
                        'key'     => $k,
                        'label'   => $k !== '' ? $k : $emptyLabel,
                        'count'   => 0,
                        'columns' => array_map(static function ($c) {
                            return array('status' => $c['status'], 'cards' => array());
                        }, $board['columns']),
                    );
                }
                $lanes[$k]['columns'][$ci]['cards'][] = $card;
                $lanes[$k]['count']++;
            }
        }

        uasort($lanes, static function ($a, $b) {
            if (($a['key'] === '') !== ($b['key'] === '')) {
                return $a['key'] === '' ? 1 : -1;
            }
            return strcasecmp($a['key'], $b['key']);
        });
        return array_values($lanes);
    }

    /**
     * How a due date reads relative to now, by calendar day. Null when there
     * is no due date. Both values are database timestamps in the same zone.
     *
     * @return array{kind:string, days:int}|null  kind: overdue, today,
     *         tomorrow, soon (2-7 days), later
     */
    public static function dueState(string $dueRaw, string $nowRaw, bool $overdue): ?array
    {
        if ($dueRaw === '' || ($due = strtotime(substr($dueRaw, 0, 10))) === false
            || ($now = strtotime(substr($nowRaw, 0, 10))) === false) {
            return $overdue ? array('kind' => 'overdue', 'days' => 0) : null;
        }
        $days = (int) round(($due - $now) / 86400);
        if ($overdue || $days < 0 || ($days === 0 && $dueRaw < $nowRaw)) {
            return array('kind' => 'overdue', 'days' => $days);
        }
        if ($days === 0) {
            return array('kind' => 'today', 'days' => 0);
        }
        if ($days === 1) {
            return array('kind' => 'tomorrow', 'days' => 1);
        }
        return array('kind' => $days <= 7 ? 'soon' : 'later', 'days' => $days);
    }

    /** Quick filters by due date, in display order. */
    public const DUE_FILTERS = array('overdue', 'today', 'week');

    /**
     * The narrowest quick filter a ticket falls under: overdue, today, or
     * week (later this calendar week, Monday to Sunday); '' for none. The
     * "week" filter shows today's tickets too, but not overdue ones.
     */
    public static function dueFilter(string $dueRaw, string $nowRaw, bool $overdue): string
    {
        $due = self::dueState($dueRaw, $nowRaw, $overdue);
        if ($due === null) {
            return '';
        }
        if ($due['kind'] === 'overdue' || $due['kind'] === 'today') {
            return $due['kind'];
        }
        $week = static function (string $raw): string {
            return date('oW', (int) strtotime(substr($raw, 0, 10)));
        };
        return $week($dueRaw) === $week($nowRaw) ? 'week' : '';
    }

    /**
     * Quick-view order for a ticket's tasks: open ones first, those with a
     * due date by due date, then the rest by number; closed ones after, the
     * most recently closed first.
     *
     * @param array<int, array{open:bool, number:string, due_raw?:string, closed_raw?:string}> $tasks
     */
    public static function sortTasks(array $tasks): array
    {
        usort($tasks, static function ($a, $b) {
            if ($a['open'] !== $b['open']) {
                return $a['open'] ? -1 : 1;
            }
            if ($a['open']) {
                $da = (string) ($a['due_raw'] ?? '');
                $db = (string) ($b['due_raw'] ?? '');
                if (($da === '') !== ($db === '')) {
                    return $da === '' ? 1 : -1;
                }
                return strcmp($da, $db) ?: strnatcmp($a['number'], $b['number']);
            }
            return strcmp((string) ($b['closed_raw'] ?? ''), (string) ($a['closed_raw'] ?? ''))
                ?: strnatcmp($b['number'], $a['number']);
        });
        return $tasks;
    }

    /**
     * Fingerprint of what a board shows, for the live refresh. Changes when
     * a ticket appears, disappears, moves, gets reassigned, re-prioritised,
     * re-dated or re-parented, or when one of its tasks is added, removed,
     * closed or reopened; not on fields the board doesn't show.
     *
     * @param array<int, string[]> $tasks  'state' of BoardController::taskIndex()
     */
    public static function signature(array $rows, array $tasks = array()): string
    {
        $parts = array();
        foreach ($rows as $r) {
            $r = self::normalise($r);
            $parts[$r['id']] = array($r['status_id'], $r['pid'], $r['updated_raw'], $r['assignee'], $r['team'],
                $r['due_raw'], $r['urgency'], $r['dept'], $r['org'], $r['subject'], $r['overdue'],
                $tasks[$r['id']] ?? array());
        }
        ksort($parts);
        // nosemgrep: php.lang.security.weak-crypto.weak-crypto -- change fingerprint of the board, not a security use
        return sha1((string) json_encode($parts));
    }

    /**
     * Column limits from the plugin setting, e.g. "In Progress=5; Open=20".
     * Matched by status name, case-insensitive; separators ; , or newline,
     * = or :. Anything unreadable is skipped.
     *
     * @return array<int, int>  status id => limit
     */
    public static function parseLimits(string $raw, array $statuses): array
    {
        $byName = array();
        foreach ($statuses as $s) {
            $byName[strtolower(trim((string) $s['name']))] = (int) $s['id'];
        }
        $out = array();
        foreach (preg_split('/[;,\n]+/', $raw) ?: array() as $part) {
            if (!preg_match('/^\s*(.+?)\s*[=:]\s*(\d{1,4})\s*$/', $part, $m)) {
                continue;
            }
            $name = strtolower($m[1]);
            if (isset($byName[$name]) && (int) $m[2] > 0) {
                $out[$byName[$name]] = (int) $m[2];
            }
        }
        return $out;
    }

    /**
     * Walks ticket_pid upwards to the top-most ancestor that is part of the
     * board. A parent the viewer cannot see is skipped, so its children stand
     * on their own.
     *
     * A cycle in bad data (A -> B -> A) would leave every member without a
     * root and hide them all. The walk resolves it to the lowest ticket ID it
     * visited, which is the same answer from every member of the cycle.
     */
    private static function rootOf(int $id, array $byId): int
    {
        $seen = array($id => true);
        $current = $id;
        while (true) {
            $pid = $byId[$current]['pid'];
            if (!$pid || !isset($byId[$pid])) {
                return $current;
            }
            if (isset($seen[$pid])) {
                return min(array_keys($seen));
            }
            $seen[$pid] = true;
            $current = $pid;
        }
    }

    private static function sortStatuses(array $statuses): array
    {
        usort($statuses, static function ($a, $b) {
            $rank = array('open' => 0, 'closed' => 1);
            $ra = $rank[$a['state']] ?? 2;
            $rb = $rank[$b['state']] ?? 2;
            return ($ra <=> $rb)
                ?: ((int) ($a['sort'] ?? 0) <=> (int) ($b['sort'] ?? 0))
                ?: ((int) $a['id'] <=> (int) $b['id']);
        });
        return $statuses;
    }

    private static function normalise(array $r): array
    {
        return array(
            'id'        => (int) ($r['id'] ?? 0),
            'number'    => (string) ($r['number'] ?? ''),
            'pid'       => isset($r['pid']) && $r['pid'] !== '' ? (int) $r['pid'] : 0,
            'status_id' => (int) ($r['status_id'] ?? 0),
            'subject'   => (string) ($r['subject'] ?? ''),
            'updated'   => (string) ($r['updated'] ?? ''),
            // Sort key: a database timestamp (Y-m-d H:i:s), which orders
            // correctly as a string. 'updated' is the localised display text.
            'updated_raw' => (string) ($r['updated_raw'] ?? $r['updated'] ?? ''),
            'dept'    => (string) ($r['dept'] ?? ''),
            'assignee'  => (string) ($r['assignee'] ?? ''),
            'user'      => (string) ($r['user'] ?? ''),
            'overdue'   => !empty($r['overdue']),
            // Agent-only fields; empty on the client board.
            'created_raw' => (string) ($r['created_raw'] ?? ''),
            'due_raw'   => (string) ($r['due_raw'] ?? ''),
            'due'       => (string) ($r['due'] ?? ''),
            'priority'  => (string) ($r['priority'] ?? ''),
            'urgency'   => (int) ($r['urgency'] ?? 0),
            'org'       => (string) ($r['org'] ?? ''),
            'team'      => (string) ($r['team'] ?? ''),
            'email'     => (string) ($r['email'] ?? ''),
        );
    }

    /** Longest search text per card, in bytes; protects the page size. */
    public const SEARCH_MAX = 4000;

    /**
     * What the board search matches a card against, one field per line:
     * number (with and without "#"), subject, requester name and mail,
     * organisation, department, assignee, team, the sub-tickets nested
     * under it, and the given task lines. Only fields the viewer already
     * gets to see: for a customer ($agent false) number, subject,
     * department and sub-tickets, whatever else the row carries.
     * Lower-casing happens in the browser, which also folds accents.
     *
     * @param string[] $tasks  "number title" per task of the ticket (agents only)
     */
    public static function searchText(array $card, array $tasks = array(), bool $agent = true): string
    {
        $parts = array('#' . $card['number'], $card['subject']);
        if ($agent) {
            array_push($parts, $card['user'], $card['email'] ?? '', $card['org'], $card['dept'], $card['assignee'], $card['team']);
        } else {
            $parts[] = $card['dept'];
        }
        foreach ($card['children'] ?? array() as $k) {
            $parts[] = '#' . $k['number'] . ' ' . $k['subject'];
        }
        foreach ($agent ? $tasks : array() as $line) {
            $parts[] = (string) $line;
        }
        $lines = array();
        foreach ($parts as $p) {
            // One line per field, so a search never matches across two.
            $p = trim((string) preg_replace('/\s+/u', ' ', (string) $p));
            if ($p !== '') {
                $lines[] = $p;
            }
        }
        $text = implode("\n", $lines);
        if (strlen($text) > self::SEARCH_MAX) {
            // Cut on a character boundary.
            $text = (string) preg_replace('/[\x80-\xBF]+$/', '', substr($text, 0, self::SEARCH_MAX));
            $text = rtrim((string) preg_replace('/[\xC0-\xFF]$/', '', $text));
        }
        return $text;
    }
}
