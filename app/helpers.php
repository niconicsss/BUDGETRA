<?php

/*
 * Every money column in this app is pesos: expenses.amount, trips.budget_limit,
 * trips.total_cost, trips.actual_spent, savings_goals.*, user_profiles.daily_budget.
 *
 * These used to return a per-account symbol from Settings → Preferences, which
 * defaulted to '$'/USD and converted nothing. That symbol was printed against
 * peso figures at ~40 sites, INCLUDING the expense and savings amount inputs —
 * so a traveller on the default setting typed 100 for a $100 dinner and the app
 * stored ₱100, then fed that into budget alerts and trip totals.
 *
 * Real conversion still exists where it means something: a trip displays in its
 * destination currency via trips.destination_currency and a live rate (see
 * SavedTrips and SavingsGoalManager). The account-level label was never that,
 * so it is gone. These stay as functions because ~40 call sites use them.
 */
if (! function_exists('currency_symbol')) {
    function currency_symbol(): string
    {
        return '₱';
    }
}

if (! function_exists('currency_code')) {
    function currency_code(): string
    {
        return 'PHP';
    }
}

/*
 * The traveller's OWN currency, from the country they picked at registration —
 * distinct from currency_code() above, which is the ledger everything is stored
 * in. A Canadian plans in CAD and Budgetra stores pesos; both are true at once.
 *
 * Single definition on purpose: the country → currency lookup was already
 * duplicated across ProfileBuilder and the trip catalogues, and a fourth copy is
 * how they drift apart.
 */
if (! function_exists('home_currency')) {
    function home_currency(): string
    {
        $country = auth()->check() ? (auth()->user()->country ?? null) : null;

        // country is nullable at registration, so PHP is the honest default.
        return $country
            ? (\App\Support\PlaceCatalog::COUNTRY_CURRENCIES[$country] ?? 'PHP')
            : 'PHP';
    }
}

if (! function_exists('home_currency_symbol')) {
    function home_currency_symbol(): string
    {
        $code = home_currency();

        // Falls back to the code itself, never to '₱' — labelling a CAD field
        // with a peso sign is the exact mistake this is here to prevent.
        return \App\Support\PlaceCatalog::CURRENCY_SYMBOLS[$code] ?? $code . ' ';
    }
}

if (! function_exists('place_with_country')) {
    /**
     * "Toronto, Canada" for display. Falls back to the bare place when the
     * country isn't known, and to null when there's no place at all — so a view
     * can still choose its own em dash.
     *
     * Thin wrapper over PlaceCatalog::withCountry() purely so views aren't
     * littered with the fully-qualified class name.
     */
    function place_with_country(?string $place): ?string
    {
        return \App\Support\PlaceCatalog::withCountry($place);
    }
}

if (! function_exists('display_tz')) {
    // Timestamps are stored as UTC ('timestamp without time zone' columns, so
    // they carry no offset of their own and app.timezone stays UTC to keep
    // that reading correct). Formatting them raw showed travelers a time up
    // to a full day behind their own clock — a moment posted 02:29 Manila
    // rendered as "Aug 18, 6:29 PM". Convert on the way out instead.
    function display_tz(): string
    {
        return config('app.display_timezone', 'Asia/Manila');
    }
}

if (! function_exists('local_time')) {
    /**
     * A stored UTC timestamp as wall-clock time in the display timezone.
     * Returns null for null so callers can chain ?-> safely.
     */
    function local_time($date): ?\Illuminate\Support\Carbon
    {
        if ($date === null) return null;

        return \Illuminate\Support\Carbon::parse($date)->setTimezone(display_tz());
    }
}

if (! function_exists('meter_color')) {
    /**
     * Fill colour for a progress meter, chosen by what its ratio *means*.
     *
     * Two meters in this app look alike and read opposite ways, so the ramp
     * cannot simply follow the number:
     *
     *   'spend'    share of a budget used — more is worse, so it runs
     *              teal → amber → red as the bar fills.
     *   'progress' share of a savings goal reached — more is better, so the
     *              same three colours run the other way, red → amber → teal.
     *              Colouring a nearly-finished goal red would invert its
     *              meaning.
     *
     * Returns a CSS var reference; see --meter-* in public/css/style.css.
     */
    function meter_color(float $percent, string $kind = 'spend'): string
    {
        if ($kind === 'progress') {
            return match (true) {
                $percent >= 70 => 'var(--meter-good)',
                $percent >= 30 => 'var(--meter-warn)',
                default        => 'var(--meter-bad)',
            };
        }

        // Deliberately not clamped: over-budget arrives here above 100 and
        // must stay red rather than wrapping back down the ramp.
        return match (true) {
            $percent >= 90 => 'var(--meter-bad)',
            $percent >= 70 => 'var(--meter-warn)',
            default        => 'var(--meter-good)',
        };
    }
}

if (! function_exists('trip_apply_display_currency')) {
    /**
     * Decide which currency a trip's money should be shown in, and hang the
     * answer off the model as display_currency_code / display_currency_symbol
     * / display_rate.
     *
     * Once a trip is Upcoming or Ongoing, its money is more useful in the
     * destination's own currency than in pesos — but only when a live rate is
     * actually reachable. A failed lookup falls back to the usual peso display
     * rather than blocking the page or showing an error on a passive card.
     * Draft and Past trips stay in pesos.
     *
     * Deliberately NOT currency_code()/currency_symbol(): that is a separate,
     * unsynced account Settings field that defaulted to USD for every account
     * regardless of the traveler's real currency, and was mislabeling genuine
     * peso figures as "USD 141,106".
     *
     * Lives here rather than in SavedTrips because the dashboard's trip stubs
     * show the same figures and have to agree with the Saved Trips cards.
     * CurrencyConverterService memoises per request and caches across them,
     * so calling this per trip costs at most one lookup per currency.
     */
    function trip_apply_display_currency($trip): void
    {
        $trip->setAttribute('display_currency_code', null);
        $trip->setAttribute('display_currency_symbol', null);
        $trip->setAttribute('display_rate', null);

        if (! in_array($trip->status, ['active', 'upcoming'], true) || ! $trip->destination_currency) {
            return;
        }

        $rate = (new \App\Services\CurrencyConverterService())->rateToPhp($trip->destination_currency);

        if ($rate === null) {
            return;
        }

        $trip->setAttribute('display_currency_code', $trip->destination_currency);
        $trip->setAttribute('display_currency_symbol',
            \App\Support\PlaceCatalog::CURRENCY_SYMBOLS[$trip->destination_currency] ?? $trip->destination_currency);
        $trip->setAttribute('display_rate', $rate);
    }
}

if (! function_exists('trip_amount')) {
    /**
     * A peso amount formatted for one trip's card — converted when
     * trip_apply_display_currency() found a live rate, plain pesos otherwise.
     */
    function trip_amount($trip, float $pesoAmount, int $decimals = 0): string
    {
        if ($trip->display_rate) {
            return $trip->display_currency_code . ' ' . number_format($pesoAmount / $trip->display_rate, $decimals);
        }

        return '₱' . number_format($pesoAmount, $decimals);
    }
}

if (! function_exists('trip_display_name')) {
    /**
     * What to call a trip on a card. The traveller can rename a trip from
     * Saved Trips, so a name they set wins; otherwise the destination stands
     * in. 'Draft' is a literal value in the destination column, not a place,
     * and reads like one next to a status badge.
     */
    function trip_display_name($trip): string
    {
        return $trip->trip_name
            ?: (($trip->destination && $trip->destination !== 'Draft') ? $trip->destination : 'No destination set');
    }
}

if (! function_exists('notification_meta')) {
    /**
     * How one notification type presents itself: its heading, its icon, and
     * the two colours its icon tile is drawn with.
     *
     * The `message` column carries the detail, but not a title — every view
     * that lists notifications has to derive one from `type`. This lived as a
     * closure inside the notifications page until the dashboard's attention
     * panel needed the same twelve arms; a second copy is how the two drift
     * into disagreeing about what a budget_alert is called.
     *
     * Colours are rgba over the surface rather than flat hex so the tiles stay
     * legible on nightflight, where a solid tint would sit on a dark card.
     * 'neutral' uses tokens for the same reason.
     *
     * @return array{style: string, icon: string, title: string, bg: string, fg: string}
     */
    function notification_meta(string $type): array
    {
        $meta = match ($type) {
            'budget_alert'         => ['style' => 'danger',  'icon' => 'fa-triangle-exclamation', 'title' => 'Budget exceeded'],
            'budget_warning'       => ['style' => 'warning', 'icon' => 'fa-clock',                'title' => 'Budget almost reached'],
            'trip_created'         => ['style' => 'success', 'icon' => 'fa-circle-check',         'title' => 'Trip saved'],
            'savings_goal_reached' => ['style' => 'success', 'icon' => 'fa-piggy-bank',           'title' => 'Savings goal reached'],
            // Was missing entirely and fell through to the default bell, even
            // though SavingsGoalManager::submitDeposit() emits it on every
            // deposit — the most frequent savings notification there is.
            'savings_goal_deposit' => ['style' => 'success', 'icon' => 'fa-coins',                'title' => 'Savings deposit added'],
            'expense_added'        => ['style' => 'neutral', 'icon' => 'fa-receipt',              'title' => 'Receipt scanned and added'],
            'trip_shared'          => ['style' => 'success', 'icon' => 'fa-user-group',           'title' => 'Added to a trip'],
            'trip_joined'          => ['style' => 'success', 'icon' => 'fa-user-plus',            'title' => 'Someone joined your trip'],
            'group_member_added'   => ['style' => 'neutral', 'icon' => 'fa-user-plus',            'title' => 'Added as a travel companion'],
            'trip_reminder'        => ['style' => 'neutral', 'icon' => 'fa-plane',                'title' => 'Trip reminder'],
            'itinerary_reminder'   => ['style' => 'neutral', 'icon' => 'fa-calendar',             'title' => 'Itinerary reminder'],
            default                => ['style' => 'neutral', 'icon' => 'fa-bell',                 'title' => 'Notification'],
        };

        $colors = [
            'danger'  => ['bg' => 'rgba(220,38,38,0.14)', 'fg' => '#DC2626'],
            'warning' => ['bg' => 'rgba(217,119,6,0.14)', 'fg' => '#D97706'],
            'success' => ['bg' => 'rgba(22,163,74,0.14)', 'fg' => '#16A34A'],
            'neutral' => ['bg' => 'var(--border)',        'fg' => 'var(--muted)'],
        ];

        return $meta + $colors[$meta['style']];
    }
}

if (!function_exists('system_icon')) {
    /**
     * The custom CSS declaration for one of the PNGs in public/systemicons.
     *
     * The icons are black silhouettes on transparency, so they are painted
     * rather than drawn: .app-icon uses this URL as a mask and fills it with
     * currentColor. That is what lets them sit on the dark sidebar at all —
     * a plain <img> would be black on #3D2411 — and it means each one picks
     * up its row's own colour, including the red on Logout, the way a font
     * glyph always did.
     *
     * filemtime busts the cache. These icons are hand-drawn and get redrawn;
     * without it, replacing a PNG leaves every returning traveler looking at
     * the old one.
     *
     * $var names the custom property. It defaults to the one .app-icon reads,
     * which is what nearly every caller wants. The sidebar's toggle names its
     * two chevrons separately so CSS can choose between them on collapse —
     * see #sidebarToggleIcon in style.css.
     *
     * $preferSvg picks systemicons/{name}.svg when that file exists and falls
     * back to the PNG when it does not, so an icon can be redrawn as an SVG
     * one at a time. Only the traveler sidebar asks for it so far. The SVGs
     * are single filled paths, which mask exactly like the PNGs do.
     */
    function system_icon(string $name, string $var = 'app-icon', bool $preferSvg = false): string
    {
        $ext = ($preferSvg && is_file(public_path("systemicons/{$name}.svg"))) ? 'svg' : 'png';

        $path = public_path("systemicons/{$name}.{$ext}");
        $url  = asset("systemicons/{$name}.{$ext}");

        if (is_file($path)) {
            $url .= '?v=' . filemtime($path);
        }

        return "--{$var}:url({$url})";
    }
}

if (!function_exists('trip_search_haystack')) {
    /**
     * Everything a trip should be findable by, lowercased for matching.
     *
     * Saved Trips and the Multi-Trip Hub filter in the browser rather than on
     * the server, so this is the client-side counterpart of the WHERE clause
     * those screens used to run. The three fields are the same ones: a trip
     * renamed "Barkada Getaway" no longer contains the place it goes to, so
     * the destination has to be searchable alongside the name, and a
     * multi-city trip has to be findable by its second leg.
     */
    function trip_search_haystack(\App\Models\Trip $trip): string
    {
        return mb_strtolower(trim(implode(' ', array_filter([
            $trip->destination,
            $trip->trip_name,
            $trip->leg2_destination,
        ]))));
    }
}

if (! function_exists('budgetra_pager')) {
    /**
     * What both Budgetra pagers (vendor/pagination/budgetra and
     * budgetra-livewire) draw, in the Saved Trips style: every page number
     * when there are 5 or fewer, otherwise the first two, the current one with
     * a neighbour each side, the last two, and '…' for each gap. Plus the
     * shared button styles, so every pager in the app looks the same.
     *
     * @return array{current:int, pages:array<int|string>, step:string, num:string, on:string, off:string, dead:string}
     */
    function budgetra_pager(\Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator): array
    {
        $current = $paginator->currentPage();
        $last    = $paginator->lastPage();

        if ($last <= 5) {
            $pages = range(1, $last);
        } else {
            $keep = array_unique(array_filter(
                [1, 2, $current - 1, $current, $current + 1, $last - 1, $last],
                fn ($p) => $p >= 1 && $p <= $last
            ));
            sort($keep);

            $pages = [];
            $prev  = 0;
            foreach ($keep as $p) {
                if ($p - $prev > 1) $pages[] = '…';
                $pages[] = $p;
                $prev = $p;
            }
        }

        return [
            'current' => $current,
            'pages'   => $pages,
            'step'    => 'display:flex;align-items:center;gap:8px;height:38px;padding:0 16px;border-radius:10px;border:1.5px solid var(--border);background:transparent;color:var(--dark);font-size:13px;font-weight:700;font-family:inherit;text-decoration:none;',
            'num'     => 'display:inline-flex;align-items:center;justify-content:center;min-width:38px;height:38px;padding:0 4px;border-radius:10px;border:none;font-size:13px;font-weight:700;font-family:inherit;text-decoration:none;transition:background .15s ease,color .15s ease;',
            'on'      => 'background:var(--primary);color:#fff;',
            'off'     => 'background:var(--bg);color:var(--muted);cursor:pointer;',
            'dead'    => 'opacity:.4;cursor:not-allowed;pointer-events:none;',
        ];
    }
}

if (! function_exists('flight_detail')) {
    /**
     * The Transportation line of a trip's cost breakdown: flight type,
     * airline, route — "Round trip, Jetstar, NRT - KIX". No middle dots,
     * bars or brackets. A multi-city second flight follows the same way.
     */
    function flight_detail(?array $flight, ?array $flight2 = null): ?string
    {
        $one = function (?array $f, bool $withType): ?string {
            if (! $f) return null;
            $type  = ucfirst(strtolower(trim((string) ($f['type'] ?? '')))) ?: null;
            $route = trim(($f['dep_id'] ?? '') . ' - ' . ($f['arr_id'] ?? ''), ' -');
            return implode(', ', array_filter([$withType ? $type : null, $f['airline'] ?? 'Flight', $route ?: null]));
        };

        $parts = array_filter([$one($flight, true), $one($flight2, ! $flight)]);
        return $parts ? implode(', ', $parts) : null;
    }
}

if (! function_exists('flight_detail_label')) {
    /**
     * Rewrites a Transportation line saved before flight_detail() — e.g.
     * "Jetstar · Round-trip flight (NRT - KIX | KIX - NRT)" or the shared-trip
     * "Jetstar (NRT - KIX)" — into the same plain form. Anything else (an
     * AI-suggested line, say) comes back unchanged.
     */
    function flight_detail_label(?string $detail): ?string
    {
        if ($detail === null || $detail === '') return $detail;

        $d = preg_replace(
            '/^(.+?) · Round-trip flight \(\s*([A-Z0-9]*)\s*-\s*([A-Z0-9]*)\s*\|[^)]*\)/u',
            'Round trip, $1, $2 - $3',
            $detail
        );
        $d = preg_replace('/ \+ (.+?) \(\s*([A-Z0-9]*)\s*-\s*([A-Z0-9]*)\s*\)/u', ', $1, $2 - $3', $d);
        $d = preg_replace('/^([^,(]+?) \(\s*([A-Z0-9]*)\s*-\s*([A-Z0-9]*)\s*\)/u', '$1, $2 - $3', $d);

        return $d;
    }
}
