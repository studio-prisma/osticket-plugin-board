<?php

declare(strict_types=1);

/**
 * Column layout of the agent board: order, hidden and collapsed columns.
 *
 * An agent's own layout (BoardPrefs, key "layout") wins over the default for
 * everyone, which only administrators can set. Without either, the columns
 * follow the ticket status list. A layout only changes how columns are laid
 * out, never which tickets the board loads.
 *
 * Everything except loadDefault() and saveDefault() is pure.
 */
final class BoardLayout
{
    /** Statuses in one layout. */
    public const MAX = 100;

    /** Width of a collapsed column. */
    public const FOLDED = '44px';

    private const NAMESPACE_DEFAULT = 'studio-prisma.board.default';
    private const KEY = 'layout';

    /** The default for every agent without a layout of their own. */
    public static function loadDefault(): ?array
    {
        if (!class_exists('Config')) {
            return null;
        }
        $config = new Config(self::NAMESPACE_DEFAULT);
        return self::decode($config->get(self::KEY));
    }

    public static function saveDefault(array $layout): bool
    {
        $clean = self::decode($layout);
        if ($clean === null || !class_exists('Config')) {
            return false;
        }
        $config = new Config(self::NAMESPACE_DEFAULT);
        return (bool) $config->set(self::KEY, (string) json_encode($clean));
    }

    /**
     * Stored JSON (or an array) to a clean layout; null if there is none.
     *
     * @param mixed $raw
     * @return array{order:int[], hidden:int[], folded:int[]}|null
     */
    public static function decode($raw): ?array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw) || !($order = self::ids($raw['order'] ?? array()))) {
            return null;
        }
        return array(
            'order'  => $order,
            'hidden' => array_values(array_intersect(self::ids($raw['hidden'] ?? array()), $order)),
            'folded' => array_values(array_intersect(self::ids($raw['folded'] ?? array()), $order)),
        );
    }

    /**
     * Status IDs from input or storage: a list, or a comma-separated string.
     * Positive, unique, in the given order, at most MAX.
     *
     * @param mixed $raw
     * @return int[]
     */
    public static function ids($raw): array
    {
        if (is_string($raw)) {
            $raw = strlen($raw) <= self::MAX * 11 ? explode(',', $raw) : array();
        }
        if (!is_array($raw)) {
            return array();
        }
        $out = array();
        foreach ($raw as $v) {
            if (is_string($v) && strlen($v) <= 9 && ctype_digit($v)) {
                $v = (int) $v;
            }
            if (is_int($v) && $v > 0) {
                $out[$v] = true;
            }
        }
        return array_slice(array_keys($out), 0, self::MAX);
    }

    /**
     * The layout an agent submitted. IDs that aren't a status are dropped.
     * Columns the page didn't show (e.g. closed ones, or a disabled status
     * without tickets) keep the place and state they had in $previous.
     * Null if nothing usable is left.
     *
     * @param int[] $known  IDs of all statuses
     */
    public static function fromRequest(array $post, array $known, ?array $previous): ?array
    {
        $order = array_values(array_intersect(self::ids($post['order'] ?? ''), $known));
        if (!$order) {
            return null;
        }
        $unseen = $previous ? array_diff($previous['order'], $order) : array();
        $merged = array('order' => $previous ? self::weave($order, $previous['order']) : $order);
        foreach (array('hidden', 'folded') as $key) {
            $merged[$key] = array_merge(
                array_intersect(self::ids($post[$key] ?? ''), $order),
                $previous ? array_intersect($previous[$key], $unseen) : array()
            );
        }
        return self::decode($merged);
    }

    /**
     * $listed, plus every ID only $reference has, each right after the one
     * that precedes it there. So a new status shows up next to its
     * neighbour in the status list, not at the far end.
     *
     * @param int[] $listed
     * @param int[] $reference
     * @return int[]
     */
    public static function weave(array $listed, array $reference): array
    {
        $out = array_values($listed);
        $before = null;
        foreach ($reference as $id) {
            if (!in_array($id, $out, true)) {
                $at = $before === null ? 0 : (int) array_search($before, $out, true) + 1;
                array_splice($out, $at, 0, array($id));
            }
            $before = $id;
        }
        return $out;
    }

    /**
     * Orders the board's columns and marks hidden and collapsed ones. Hidden
     * columns stay in the board: their count is shown in the column list,
     * and the search still finds their cards.
     *
     * @param array $board  result of BoardModel::build()
     */
    public static function apply(array $board, ?array $layout): array
    {
        $byId = array();
        foreach ($board['columns'] as $col) {
            $id = (int) $col['status']['id'];
            $col['status']['hidden'] = $layout !== null && in_array($id, $layout['hidden'], true);
            $col['status']['folded'] = $layout !== null && in_array($id, $layout['folded'], true);
            $byId[$id] = $col;
        }
        $order = array_keys($byId);
        if ($layout !== null) {
            $order = array_intersect(self::weave($layout['order'], $order), $order);
        }
        $board['columns'] = array_map(static function ($id) use ($byId) {
            return $byId[$id];
        }, array_values($order));
        return $board;
    }

    /**
     * Grid tracks and minimum width for the grouped board, which lays its
     * columns out in a grid. board.js computes the same after a change.
     *
     * @return array{0:string, 1:string}
     */
    public static function tracks(array $columns): array
    {
        $tracks = array();
        $sum = array();
        foreach ($columns as $col) {
            if (!empty($col['status']['hidden'])) {
                continue;
            }
            $folded = !empty($col['status']['folded']);
            $tracks[] = $folded ? self::FOLDED : 'minmax(var(--spb-col-min), 1fr)';
            $sum[] = $folded ? self::FOLDED : 'var(--spb-col-min)';
        }
        if (!$tracks) {
            return array('none', '0px');
        }
        return array(implode(' ', $tracks), sprintf('calc(%s + %dpx)', implode(' + ', $sum), 12 * (count($sum) - 1)));
    }
}
