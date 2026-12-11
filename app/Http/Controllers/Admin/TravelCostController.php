<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DestinationCost;
use Illuminate\Http\Request;

class TravelCostController extends Controller
{
    /**
     * Each sortable column's default direction is the one that produces the
     * order asked for at a glance: priciest tier first, most expensive hotel /
     * daily spend first, local before international. 'desc' just flips it.
     */
    private const SORT_DEFAULTS = [
        'cost_level'  => 'asc',
        'category'    => 'asc',
        'hotel'       => 'desc',
        'daily_spend' => 'desc',
    ];

    private const COST_LEVELS = ['Budget-friendly', 'Moderate', 'Pricey', 'Very Expensive'];

    /**
     * Shared by store() and update(). The multiplier is not an input any
     * more — it is derived from the cost level so the estimator keeps working.
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'destination'            => 'required|string|max:255|unique:destination_costs,destination' . ($ignoreId ? ",{$ignoreId}" : ''),
            'cost_level'             => 'required|in:' . implode(',', self::COST_LEVELS),
            'category'               => 'nullable|string|max:100',
            'image_url'              => 'nullable|url|max:500',
            'description'            => 'nullable|string|max:2000',
            'hotel_avg_per_night'    => 'nullable|integer|min:0|max:1000000',
            'food_avg_per_day'       => 'nullable|integer|min:0|max:1000000',
            'transport_avg_per_day'  => 'nullable|integer|min:0|max:1000000',
            'activities_avg_per_day' => 'nullable|integer|min:0|max:1000000',
            'price_reasons'          => 'nullable|string|max:3000',
        ];
    }

    public function index(Request $request)
    {
        $active = 'travel-costs';

        $sort = $request->query('sort');
        $sort = array_key_exists($sort, self::SORT_DEFAULTS) ? $sort : null;

        // Falls back to the column's own default rather than a blanket 'asc',
        // so a bare ?sort=hotel still lands highest-first.
        $dir = $request->query('dir');
        $dir = in_array($dir, ['asc', 'desc'], true)
            ? $dir
            : ($sort ? self::SORT_DEFAULTS[$sort] : 'asc');

        $query = DestinationCost::query();

        // Cost level and category are ranked, not compared as text —
        // alphabetically 'Budget-friendly' would land above 'Very Expensive'
        // and 'International' above 'Local', which is the opposite of both
        // orderings these columns are meant to convey.
        match ($sort) {
            'cost_level' => $query->orderByRaw("CASE cost_level
                    WHEN 'Very Expensive'  THEN 1
                    WHEN 'Pricey'          THEN 2
                    WHEN 'Moderate'        THEN 3
                    WHEN 'Budget-friendly' THEN 4
                    ELSE 5 END " . ($dir === 'desc' ? 'DESC' : 'ASC')),
            'category'   => $query->orderByRaw("CASE LOWER(category)
                    WHEN 'local'         THEN 1
                    WHEN 'international' THEN 2
                    ELSE 3 END " . ($dir === 'desc' ? 'DESC' : 'ASC')),
            'hotel'       => $query->orderByRaw('hotel_avg_per_night IS NULL')->orderBy('hotel_avg_per_night', $dir),
            'daily_spend' => $query->orderByRaw('(food_avg_per_day IS NULL AND transport_avg_per_day IS NULL AND activities_avg_per_day IS NULL)')
                ->orderByRaw('(COALESCE(food_avg_per_day,0) + COALESCE(transport_avg_per_day,0) + COALESCE(activities_avg_per_day,0)) ' . ($dir === 'desc' ? 'DESC' : 'ASC')),
            default       => $query->orderBy('destination'),
        };

        // Secondary key so rows that tie on the sorted column keep a stable,
        // predictable order instead of shuffling between page loads.
        if ($sort) {
            $query->orderBy('destination');
        }

        $destinations = $query->paginate(25)->withQueryString();

        return view('admin.travel-costs.index', [
            'destinations' => $destinations,
            'active'       => $active,
            'sort'         => $sort,
            'dir'          => $dir,
            'sortDefaults' => self::SORT_DEFAULTS,
        ]);
    }

    public function create()
    {
        $active = 'travel-costs';
        $costLevels = self::COST_LEVELS;
        return view('admin.travel-costs.create', compact('costLevels', 'active'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $validated['multiplier'] = DestinationCost::multiplierFor($validated['cost_level']);
        DestinationCost::create($validated);
        return redirect()->route('admin.travel-costs.index')->with('success', 'Travel cost added.');
    }

    public function edit(DestinationCost $travel_cost)
    {
        $active = 'travel-costs';
        $costLevels = self::COST_LEVELS;
        $destination = $travel_cost;
        return view('admin.travel-costs.edit', compact('destination', 'costLevels', 'active'));
    }

    public function update(Request $request, DestinationCost $travel_cost)
    {
        $validated = $request->validate($this->rules($travel_cost->id));
        $validated['multiplier'] = DestinationCost::multiplierFor($validated['cost_level']);
        $travel_cost->update($validated);
        return redirect()->route('admin.travel-costs.index')->with('success', 'Travel cost updated.');
    }

    public function destroy(DestinationCost $travel_cost)
    {
        $travel_cost->delete();
        return redirect()->route('admin.travel-costs.index')->with('success', 'Travel cost deleted.');
    }
}
