<?php

namespace Modules\BackOffice\Services;

use Carbon\Carbon;

/**
 * Pure (no DB). What one tenant contract owes on a date, as monthly rent lines.
 *
 * Lines: one per rent period, due on the day the period starts (the effective
 * date, then the same day each month), for periods starting on or before the
 * as-on date and on or before the contract end, or the termination date when
 * terminated (505) on or before the as-on date.
 * Total due:
 *  - terminated by the as-on date: the contract value when terminated on the end
 *    date, else days x rent / 30, half to even. For terminations dated from
 *    DAY_COUNT_FROM on, every month counts 30 days (see thirtyDayCount: 01/08..31/08
 *    and 01/02..28/02 are both one month); earlier ones keep the old v2 count
 *    (termination - start - 1) so settlements made with it stay settled - but never
 *    more than the 30-day count, nor than whole months x rent on the last day of a
 *    rent month (user, 05/10/2026: the old count added days for every 31-day month,
 *    e.g. TAG2400856, TAG2301091; where it comes out lower, e.g. over February, it
 *    stands as settled).
 *    A termination on or before the start owes nothing;
 *  - ended by the as-on date, not terminated: the contract value - unless the
 *    contract is still active (->status 1): the tenant has not vacated, so every
 *    period started after the end, up to the as-on date, owes one more month's rent
 *    (holdover, user 01/11/2026). A termination dated after the end is the vacate
 *    date: rent runs to it the same way;
 *  - still running: lines x rent, never above the contract value.
 * A whole-month contract whose value is a few days' rent above rent x months counts
 * rent x months (wholeMonthValue).
 * Lines are trimmed from the latest, or the last one topped up, to add up to the
 * total. Receipts clear the oldest lines first. See docs/superpowers/specs/
 * 2026-10-02-tenant-dues-ledger-design.md. PHP < 7.4 in production.
 */
class RentLedger
{
    const MAX_LINES = 600;
    /** Terminations dated on or after this day count every month as 30 days (user, 02/10/2026). */
    const DAY_COUNT_FROM = '2026-08-01';

    public static function build($c, $asOn, $received)
    {
        $asOn = substr((string) $asOn, 0, 10);
        $eff = substr((string) $c->eff, 0, 10);
        $received = max(0.0, round((float) $received, 3));
        if ($eff === '' || $eff > $asOn) {
            return self::allocate([], 0.0, $received);
        }
        $rent = (float) str_replace(',', '', (string) $c->rent);
        $value = (float) str_replace(',', '', (string) $c->value);
        $vto = !empty($c->vto) ? substr((string) $c->vto, 0, 10) : null;
        if ($rent > 0 && $vto !== null && round($value, 3) === round($rent, 3)) {
            // one month's rent stored as the value of a longer contract (TAG1304046, TAG1700079): the
            // whole term, as the receivable functions read it since 21/10/2026
            $months = round((Carbon::parse($eff)->diffInDays(Carbon::parse($vto), false) + 1) / 30.4375);
            if ($months > 1) {
                $value = $rent * $months;
            }
        }
        $value = self::wholeMonthValue($eff, $vto, $rent, $value);
        $term =!empty($c->term_date) ? substr((string) $c->term_date, 0, 10) : null;
        if ($term !== null && $term > $asOn) {
            $term = null; // terminated after the as-on date: not yet
        }
        $end = $term !== null ? $term : $vto;

        // holdover (user, 01/11/2026): the tenant stayed after the end date - terminated after it
        // (the termination date is the vacate date), or still active (status 1) with no termination
        $active = isset($c->status) && (string) $c->status === '1';
        if ($vto !== null && (($term !== null && $term > $vto) || ($term === null && $active && $vto < $asOn))) {
            return self::holdover($eff, $vto, $term !== null ? $term : $asOn, $rent, $value, $received);
        }

        $lines = [];
        $first = Carbon::parse($eff)->startOfDay();
        for ($i = 0; $i < self::MAX_LINES; $i++) {
            $d = $first->copy()->addMonthsNoOverflow($i)->format('Y-m-d');
            if ($d > $asOn || ($end !== null && $d > $end)) {
                break;
            }
            $lines[] = ['due_date' => $d, 'amount' => $rent];
        }
        $sum = $rent * count($lines);

        if ($term !== null) {
            if ($term === $vto) {
                $total = $value > 0 ? $value : $sum;
            } else {
                $total = self::earlyTerminationDue(!empty($c->start) ? $c->start : $eff, $term, $rent);
                if ($value > 0 && $total > $value) {
                    $total = $value; // leaving early never costs more than the whole contract
                }
            }
        } elseif ($vto !== null && $vto <= $asOn) {
            $total = $value > 0 ? $value : $sum;
        } else {
            $total = $value > 0 ? min($sum, $value) : $sum;
        }
        $total = round($total, 3);

        return self::allocate(self::fit($lines, $total, $eff), $total, $received);
    }

    /**
     * A contract running whole rent months (the end date is the day before the start day,
     * N months on) whose saved value is up to EXTRA_DAYS_MAX days' rent (rent / 30 a day)
     * above rent x months: the contract screen added days that are not there (TAG2100463:
     * 01/03..31/03/2021 saved as 1 month + 3 days, 632.500 for 575), so the term owes
     * rent x months (user, 03/11/2026). A bigger difference may be a real contract amount
     * (e.g. TAG2100273, 23 days) and stands.
     */
    const EXTRA_DAYS_MAX = 7;

    private static function wholeMonthValue($eff, $vto, $rent, $value)
    {
        if ($rent <= 0 || $vto === null || $value <= 0) {
            return $value;
        }
        $start = Carbon::parse($eff)->startOfDay();
        $next = Carbon::parse($vto)->startOfDay()->addDay();
        $months = $start->diffInMonths($next, false);
        if ($months < 1 || $start->copy()->addMonthsNoOverflow($months)->format('Y-m-d') !== $next->format('Y-m-d')) {
            return $value;
        }
        $whole = round($rent * $months, 3);
        $extra = round($value - $whole, 3);
        if ($extra > 0 && $extra <= round($rent / 30 * self::EXTRA_DAYS_MAX, 3)) {
            return $whole;
        }
        return $value;
    }

    /**
     * The term owes what an ended contract owes (its value, else its periods); every period
     * started after the end, up to $holdEnd, owes one more month's rent.
     */
    private static function holdover($eff, $vto, $holdEnd, $rent, $value, $received)
    {
        $termLines = [];
        $extra = [];
        $first = Carbon::parse($eff)->startOfDay();
        for ($i = 0; $i < self::MAX_LINES; $i++) {
            $d = $first->copy()->addMonthsNoOverflow($i)->format('Y-m-d');
            if ($d > $holdEnd) {
                break;
            }
            if ($d <= $vto) {
                $termLines[] = ['due_date' => $d, 'amount' => $rent];
            } else {
                $extra[] = ['due_date' => $d, 'amount' => $rent];
            }
        }
        $termTotal = round($value > 0 ? $value : $rent * count($termLines), 3);
        $total = round($termTotal + $rent * count($extra), 3);
        return self::allocate(array_merge(self::fit($termLines, $termTotal, $eff), $extra), $total, $received);
    }

    /**
     * Rent owed for a contract terminated early (before its end date) on $term:
     * days x rent / 30, rounded half to even. From DAY_COUNT_FROM every month counts
     * 30 days (thirtyDayCount); earlier terminations keep the old v2 count
     * (termination - start - 1), capped at the 30-day count and, when they end on the
     * last day of a rent month, at whole months x rent. Shared by the reports and RentOutstanding (the
     * termination screens and Termination Dues) so both give the same amount.
     */
    public static function earlyTerminationDue($start, $term, $rent)
    {
        $rent = (float) str_replace(',', '', (string) $rent);
        $start = Carbon::parse(substr((string) $start, 0, 10))->startOfDay();
        $termDay = Carbon::parse(substr((string) $term, 0, 10))->startOfDay();
        $days = $termDay->format('Y-m-d') >= self::DAY_COUNT_FROM
            ? self::thirtyDayCount($start, $termDay)
            : $start->diffInDays($termDay, false) - 1;
        $due = $days > 0 ? (float) round($days * ($rent / 30), 0, PHP_ROUND_HALF_EVEN) : 0.0;
        if ($termDay->format('Y-m-d') < self::DAY_COUNT_FROM) {
            // never more than the 30-day count (the rule from DAY_COUNT_FROM on)
            $thirty = self::thirtyDayCount($start, $termDay);
            $due = min($due, $thirty > 0 ? (float) round($thirty * ($rent / 30), 0, PHP_ROUND_HALF_EVEN) : 0.0);
            $months = self::wholeMonthsEndingOn($start, $termDay);
            if ($months !== null) {
                $due = min($due, (float) round($months * $rent, 3));
            }
        }
        return $due;
    }

    /**
     * Number of whole rent months when $term is the last day of one (the day before
     * the next period starts, same day-of-month rule as the ledger lines); else null.
     */
    private static function wholeMonthsEndingOn(Carbon $start, Carbon $term)
    {
        $dayAfter = $term->copy()->addDay();
        for ($k = 1; $k <= self::MAX_LINES; $k++) {
            $next = $start->copy()->addMonthsNoOverflow($k);
            if ($next->eq($dayAfter)) {
                return $k;
            }
            if ($next->gt($dayAfter)) {
                return null;
            }
        }
        return null;
    }

    /**
     * Days used from $start to $term with every month counting 30 (31-day months and
     * February alike): whole months x 30 + the days after them, termination day
     * included, at most 30. A termination on or before the start counts 0.
     */
    private static function thirtyDayCount(Carbon $start, Carbon $term)
    {
        if ($term->lte($start)) {
            return 0;
        }
        $dayAfter = $term->copy()->addDay();
        $months = 0;
        while ($months < self::MAX_LINES && $start->copy()->addMonthsNoOverflow($months + 1)->lte($dayAfter)) {
            $months++;
        }
        $from = $start->copy()->addMonthsNoOverflow($months);
        $extra = $from->lte($term) ? min(30, $from->diffInDays($term) + 1) : 0;
        return $months * 30 + $extra;
    }

    /** Trim from the latest line, or top up the last one, so the lines add up to $total. */
    private static function fit(array $lines, $total, $eff)
    {
        if ($total <= 0) {
            return [];
        }
        if (!$lines) {
            $lines[] = ['due_date' => $eff, 'amount' => 0.0];
        }
        $sum = 0.0;
        foreach ($lines as $l) {
            $sum += $l['amount'];
        }
        if ($sum < $total) {
            $lines[count($lines) - 1]['amount'] += $total - $sum;
        } else {
            $over = $sum - $total;
            for ($i = count($lines) - 1; $i >= 0 && $over > 0; $i--) {
                $take = min($lines[$i]['amount'], $over);
                $lines[$i]['amount'] -= $take;
                $over -= $take;
            }
        }
        $out = [];
        $sum = 0.0;
        foreach ($lines as $l) {
            $a = round($l['amount'], 3);
            if ($a > 0) {
                $out[] = ['due_date' => $l['due_date'], 'amount' => $a];
                $sum += $a;
            }
        }
        // rounding leftovers go on the last line
        $diff = round($total - $sum, 3);
        if ($diff != 0 && $out) {
            $out[count($out) - 1]['amount'] = round($out[count($out) - 1]['amount'] + $diff, 3);
        }
        return $out;
    }

    /** Receipts clear the oldest lines first. */
    private static function allocate(array $lines, $total, $received)
    {
        $left = max(0.0, $received);
        $notPaidFrom = null;
        foreach ($lines as $k => $l) {
            $paid = min($l['amount'], $left);
            $left = round($left - $paid, 3);
            $lines[$k]['unpaid'] = round($l['amount'] - $paid, 3);
            if ($notPaidFrom === null && $lines[$k]['unpaid'] > 0) {
                $notPaidFrom = $l['due_date'];
            }
        }
        return [
            'due'           => $total,
            'received'      => $received,
            'balance'       => round(max(0.0, $total - $received), 3),
            'not_paid_from' => $notPaidFrom,
            'lines'         => $lines,
        ];
    }
}
