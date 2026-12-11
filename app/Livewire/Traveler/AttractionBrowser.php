<?php
namespace App\Livewire\Traveler;

use App\Models\Attraction;
use Livewire\Component;
use Livewire\WithPagination;

class AttractionBrowser extends Component
{
    use WithPagination;

    // 10 per page, with the Saved Trips pager (vendor/pagination/budgetra-livewire).
    public const PER_PAGE = 10;

    public function paginationView(): string
    {
        return 'vendor.pagination.budgetra-livewire';
    }

    // A new search or filter starts again at page 1; page 3 of the old
    // list may not exist in the new one.
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedDestination(): void { $this->resetPage(); }

    public string $search      = '';
    public string $destination = '';

    public function getAttractionsProperty()
    {
        $query = Attraction::query();
        if ($this->search)      $query->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($this->search) . '%']); // case-insensitive on Postgres too
        if ($this->destination) $query->where('destination', $this->destination);
        return $query->orderBy('name')->paginate(self::PER_PAGE);
    }

    public function getDestinationsProperty()
    {
        return Attraction::orderBy('destination')->pluck('destination')->unique()->values();
    }

    public function render()
    {
        return view('livewire.traveler.attraction-browser');
    }
}
