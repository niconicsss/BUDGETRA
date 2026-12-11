{{--
    Moments tab body: destination overview map, single-trip travel-pin map,
    and the pin add/edit/delete modals.

    @include()'d from itinerary-manager.blade.php only when $tab === 'moments'
    (and only once trips exist). Blade's @include shares the caller's
    variable scope, so $this (bound by Livewire to the ItineraryManager
    component) and $tripLabel (defined in the parent) are both available
    here without being passed explicitly.
--}}

@php
    $tripStatusColors = [
        'active'   => '#F7931E',
        'upcoming' => '#2554B0',
        'past'     => '#16A34A',
    ];
@endphp

@if ($momentsMode === 'overview')
{{-- Destination overview map: trip-status pins (visual only, not clickable)
     plus separate, clickable memory markers for every posted Moment. Click
     anywhere else on the map to post a new Moment there.

     Legend and hint float directly over the map (glassmorphism chips) rather
     than stacking above it, so the map itself gets almost the whole card. --}}
<style>
    .moments-overview-shell { position: relative; border-radius: 20px; overflow: hidden; box-shadow: 0 6px 28px rgba(45,27,20,.10); }
    .moments-overview-map-el { width: 100%; height: 560px; }
    @media (max-width: 900px) { .moments-overview-map-el { height: 480px; } }
    @media (max-width: 560px) { .moments-overview-map-el { height: 400px; } }
    /* .moments-float-chip and .moments-float-hint moved to style.css: this
       <style> block only renders in overview mode, and the per-trip map uses
       them too. .moments-float-legend stays — only this mode has a legend. */
    .moments-float-legend {
        top: 16px; left: 16px; background: rgba(255,255,255,.82);
        padding: 10px 16px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
    }
</style>

{{-- view lives in Alpine, not a Livewire property: the map below is
     wire:ignore'd precisely so it is never torn down, and a round-trip would
     re-render it. --}}
<div x-data="{ view: 'moments' }">

    {{-- Map View / Captura switch (.moments-tabs in style.css). Classed,
         not inlined, because this view renders it twice: once per mode. --}}
    <div class="moments-tabs" role="tablist" aria-label="View">
        <button type="button" role="tab" class="moments-tab"
                :class="{ 'is-active': view === 'moments' }" :aria-selected="view === 'moments'"
                @click="view = 'moments'"><i class="fa-solid fa-map-location-dot"></i> Map View</button>
        <button type="button" role="tab" class="moments-tab"
                :class="{ 'is-active': view === 'captura' }" :aria-selected="view === 'captura'"
                @click="view = 'captura'"><i class="fa-solid fa-images"></i> Captura</button>
    </div>

    <div x-show="view === 'moments'">
        <div class="moments-overview-shell">
            <div
                class="moments-overview-map-el"
                wire:key="moments-overview-map"
                wire:ignore
                x-data
                x-init="initOverviewMap($el, $wire, {{ json_encode($this->overviewPins) }}, {{ json_encode($this->allMomentPins) }})"
            ></div>

            <div class="moments-float-chip moments-float-legend">
                <span style="display:flex;align-items:center;gap:5px;font-size:11px;color:#1A1A2E;font-weight:600;"><span style="width:8px;height:8px;border-radius:50%;background:{{ $tripStatusColors['active'] }};display:inline-block;"></span> Ongoing</span>
                <span style="display:flex;align-items:center;gap:5px;font-size:11px;color:#1A1A2E;font-weight:600;"><span style="width:8px;height:8px;border-radius:50%;background:{{ $tripStatusColors['upcoming'] }};display:inline-block;"></span> Upcoming</span>
                <span style="display:flex;align-items:center;gap:5px;font-size:11px;color:#1A1A2E;font-weight:600;"><span style="width:8px;height:8px;border-radius:50%;background:{{ $tripStatusColors['past'] }};display:inline-block;"></span> Completed</span>
                {{-- Moments use their own red photo pin, not one of the
                     coloured trip dots, so the legend shows a round pin head
                     rather than a dot — the two layers must not read alike. --}}
                <span style="display:flex;align-items:center;gap:5px;font-size:11px;color:#1A1A2E;font-weight:600;"><span style="width:9px;height:9px;border-radius:50%;background:#F23F38;display:inline-block;"></span> Moment</span>
            </div>

            <div class="moments-float-chip moments-float-hint">
                <i class="fa-solid fa-circle-info" style="color:#F5C97A;"></i>
                @if ($this->hasOngoingTrip)
                    Click anywhere to post a Moment
                @else
                    No ongoing trips yet — moments can be added once a trip starts
                @endif
            </div>

        </div>
    </div>

    {{-- Captura is buttons-only for now. The panel matches the map's height
         so switching views does not make the page jump. --}}
    <div x-show="view === 'captura'" x-cloak>
        @include('livewire.traveler.moment-captura-panel', ['height' => '560px'])
    </div>
</div>

@else
{{-- Same view state as the overview above, for the same reason. Wraps the
     whole trip view, not just the map, so the toggle and the map share it.
     Note this sits OUTSIDE the selected-trip check below: the back button has
     to render even when no trip resolves, or there is no way out of here. --}}
<div x-data="{ view: 'moments' }">

    <button wire:click="backToOverview" type="button" class="moments-back-btn"
            style="display:flex;align-items:center;gap:8px;background:none;border:none;padding:0 0 16px;font-size:13px;font-weight:600;color:var(--primary);cursor:pointer;">
        <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> All Destinations
    </button>

    @if ($selectedTripId && $this->selectedTrip)
    <div class="moments-tabs" role="tablist" aria-label="View">
        <button type="button" role="tab" class="moments-tab"
                :class="{ 'is-active': view === 'moments' }" :aria-selected="view === 'moments'"
                @click="view = 'moments'"><i class="fa-solid fa-map-location-dot"></i> Map View</button>
        <button type="button" role="tab" class="moments-tab"
                :class="{ 'is-active': view === 'captura' }" :aria-selected="view === 'captura'"
                @click="view = 'captura'"><i class="fa-solid fa-images"></i> Captura</button>
    </div>
    @endif

@if ($selectedTripId && $this->selectedTrip)
@php
    $trip      = $this->selectedTrip;
    $tripStart = $trip->start_date->copy()->startOfDay();
    $tripEnd   = $trip->end_date->copy()->startOfDay();
    $mc        = $this->mapCenter;
@endphp

    {{-- Single trip's personal travel-pin map. --}}
    <div x-show="view === 'moments'">
        <div style="background:var(--bg-white);border:1.5px solid var(--border);border-radius:16px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.04);">
            {{-- The hint sits on the map rather than above it, the same way the
                 all-trips overview map carries its own. Above the map it read
                 as page furniture and was missed; over the map's lower-left
                 corner it is attached to the thing it is talking about, and
                 the two maps now behave alike. --}}
            <div class="moments-trip-map-shell">
                <div
                    wire:key="moments-map-{{ $selectedTripId }}"
                    wire:ignore
                    x-data
                    x-init="initMomentsMap($el, $wire, {{ $mc['lat'] }}, {{ $mc['lng'] }}, {{ $mc['zoom'] }}, {{ json_encode($tripLabel($trip) . ' · ' . $tripStart->format('M j') . '–' . $tripEnd->format('M j, Y')) }}, {{ json_encode($this->initialPins) }})"
                    style="width:100%;height:440px;border-radius:12px;overflow:hidden;"
                ></div>

                <div class="moments-float-chip moments-float-hint">
                    <i class="fa-solid fa-circle-info" style="color:#F5C97A;"></i>
                    @if ($this->selectedTrip && $this->selectedTrip->resolved_status === 'active')
                        Click anywhere on the map to drop a pin for a place you visited.
                    @else
                        This trip isn't ongoing yet — moments can be added once it starts
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 440px map + 16px padding top and bottom, so the two views are the
         same height and switching does not shift the page. --}}
    <div x-show="view === 'captura'" x-cloak>
        @include('livewire.traveler.moment-captura-panel', ['height' => '472px'])
    </div>
@endif
</div>
@endif

{{-- Shared modal entrance animation — a plain CSS keyframe rather than an
     Alpine x-transition, since these modals are gated by a Blade @if (a
     real DOM insert on each open), not an Alpine x-show, so a CSS
     animation on mount is what actually replays it every time. --}}
<style>
    @keyframes momentsModalBackdropIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes momentsModalCardIn { from { opacity: 0; transform: scale(.96) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
    .moments-modal-backdrop { animation: momentsModalBackdropIn .18s ease both; }
    .moments-modal-card { animation: momentsModalCardIn .22s cubic-bezier(.2,.9,.3,1.1) both; }
    .moments-input { transition: border-color .15s ease, box-shadow .15s ease; }
    .moments-input::placeholder { font-weight: 400; color: var(--muted); }
    .moments-input:focus { outline: none; border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(147,75,25,.12); }
    .moments-btn-primary { transition: background .15s ease, transform .12s ease, box-shadow .15s ease; }
    .moments-btn-primary:hover:not(:disabled) { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(147,75,25,.25); }
    .moments-btn-outline { transition: background .15s ease, border-color .15s ease, color .15s ease; }
    .moments-btn-outline:hover:not(:disabled) { background: var(--border-light); border-color: var(--muted); color: var(--dark); }
    .moments-btn-danger { transition: background .15s ease, transform .12s ease, box-shadow .15s ease; }
    .moments-btn-danger:hover:not(:disabled) { background: #B91C1C; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(220,38,38,.25); }
    /* Layout lives here, not in an inline style attribute: the drag-over
       state used an Alpine :style string binding, and Alpine sets the whole
       style attribute for string values — so the moment it evaluated to ''
       (not dragging, i.e. always) it wiped the dashed border, padding and
       centering along with it. :class can't clobber anything. */
    .moments-photo-dropzone {
        width: 100%; box-sizing: border-box;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 12px; text-align: center;
        border: 1.5px dashed var(--border); border-radius: 14px; padding: 28px 16px;
        cursor: pointer; transition: border-color .15s ease, background .15s ease;
    }
    .moments-photo-dropzone:hover,
    .moments-photo-dropzone.is-dragover { border-color: var(--primary); background: var(--primary-light); }
    .moments-dropzone-prompt {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px;
    }
    /* min-height matches the prompt's own height (52px tile + 12px gap + two
       text lines) so swapping to the spinner doesn't collapse the dropzone. */
    /* wire:loading.flex, not plain wire:loading — Livewire shows a loading
       element as display:inline-block by default, and that inline style beats
       this rule, leaving align-items/justify-content inert and the spinner
       stuck at the top of the box. */
    .moments-dropzone-loading {
        align-items: center; justify-content: center; width: 100%;
        min-height: 106px; color: var(--primary); font-size: 26px;
    }

    /* Leaflet's default popup bubble is a fixed white card regardless of
       page theme — without this, the pin popups' var(--dark)/var(--muted)
       text (which turns light in dark theme) becomes nearly invisible
       against that always-white background. */
    .leaflet-popup-content-wrapper { background: var(--bg-white); border-radius: 14px; box-shadow: 0 10px 30px rgba(0,0,0,.18); }
    .leaflet-popup-content { margin: 14px 16px; }
    .leaflet-popup-tip { background: var(--bg-white); }
    .leaflet-popup-close-button { color: var(--muted) !important; font-size: 18px !important; padding: 6px 8px 0 0 !important; }
    .leaflet-popup-close-button:hover { color: var(--dark) !important; }
</style>

{{-- ── Add/Edit Travel Pin modal ──────────────────────── --}}
@if ($showPinModal)
<div class="moments-modal-backdrop" style="position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;overflow-y:auto;" wire:click.self="closePinModal">
    <div class="moments-modal-card" style="margin-top:4vh;background:var(--bg-white);border-radius:20px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(45,27,20,.18);padding:20px 22px 18px;">

        {{-- Header --}}
        @php $pinTripLabel = $this->selectedTrip?->trip_name ?? $this->selectedTrip?->destination; @endphp
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
            <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--primary),#C8874A);display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 12px rgba(147,75,25,.25);">
                <i class="fa-solid fa-map-pin" style="color:#fff;font-size:16px;"></i>
            </div>
            <div style="min-width:0;">
                <div style="font-size:17px;font-weight:800;color:var(--dark);font-family:'Hanken Grotesk',sans-serif;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ $pinModalMode === 'edit' ? 'Edit Moment' : 'Moments in ' . ($pinTripLabel ?: 'this trip') }}
                </div>
                <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:var(--muted);margin-top:2px;">
                    <i class="fa-solid fa-location-dot" style="color:#C8874A;font-size:10px;"></i>
                    {{ number_format((float) $pinLat, 5) }}, {{ number_format((float) $pinLng, 5) }}
                </div>
            </div>
        </div>

        {{-- Place Name --}}
        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:5px;">Place Name</label>
            <input type="text" wire:model="pinPlaceName" placeholder="e.g. Magellan's Cross" class="moments-input"
                   style="width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:12px;padding:9px 14px;font-size:13px;font-weight:600;color:var(--dark);box-sizing:border-box;">
            @error('pinPlaceName') <span style="display:block;font-size:11px;color:#DC2626;margin-top:4px;">{{ $message }}</span> @enderror
        </div>

        {{-- Description / memory --}}
        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:5px;">Description / Memory</label>
            <textarea wire:model="pinDescription" rows="2" placeholder="What happened here?" class="moments-input"
                      style="width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:12px;padding:9px 14px;font-size:13px;color:var(--dark);box-sizing:border-box;resize:vertical;font-family:inherit;"></textarea>
            @error('pinDescription') <span style="display:block;font-size:11px;color:#DC2626;margin-top:4px;">{{ $message }}</span> @enderror
        </div>

        {{-- Date visited --}}
        <div style="margin-bottom:10px;">
            <label style="display:block;font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:5px;">Date Visited</label>
            {{-- No min/max here on purpose — a Moment's visited_date is
                 allowed to fall before/after the trip's own dates (backfilled
                 pre-trip or post-trip memories; see the day_number comments
                 on ItineraryManager::dayNumbersFor()).
                 The calendar still opens on the right month via the default
                 value ItineraryManager::openAddPinModal() sets. --}}
            <div style="position:relative;" x-data='momentDateCal(@json($pinVisitedDate ?: ""), @json($pinModalMode === "add"))'>
                <div class="moments-input" style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;background:var(--bg);border:1.5px solid var(--border);border-radius:12px;padding:9px 14px;box-sizing:border-box;" @click="open=!open">
                    <span x-text="val ? fmtLabel(val) : 'Select date'" :style="val ? 'font-size:13px;font-weight:400;color:var(--dark);' : 'font-size:13px;color:var(--muted);'"></span>
                    <i class="fa-regular fa-calendar" style="font-size:12px;color:var(--muted);flex-shrink:0;"></i>
                </div>
                <div x-show="open" @click.outside="open=false" @click.stop x-cloak
                     style="position:absolute;top:calc(100% + 6px);left:0;background:var(--bg-white);border:1.5px solid var(--border);border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,.14);z-index:200;padding:16px;min-width:260px;">
                    <div class="exp-cal-header">
                        <button type="button" class="exp-cal-nav" @click="prevMonth()"><i class="fa-solid fa-chevron-left"></i></button>
                        <span x-text="monthName(year,month)+' '+year"></span>
                        <button type="button" class="exp-cal-nav" @click="nextMonth()"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                    <div class="exp-cal-grid">
                        <template x-for="d in ['Su','Mo','Tu','We','Th','Fr','Sa']"><div class="exp-cal-day-name" x-text="d"></div></template>
                        <template x-for="cell in cells" :key="cell.key">
                            <div class="exp-cal-day" :class="{'selected': cell.d && cell.val===val, 'past': cell.past, 'empty': !cell.d}"
                                 @click.stop="cell.d && !cell.past && pick(cell.val)" x-text="cell.d||''"></div>
                        </template>
                    </div>
                </div>
            </div>
            @error('pinVisitedDate') <span style="display:block;font-size:11px;color:#DC2626;margin-top:4px;">{{ $message }}</span> @enderror
        </div>

        {{-- Photos --}}
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Photos (optional, up to 6)</label>

            @if (count($pinExistingPhotos))
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-bottom:8px;">
                @foreach ($pinExistingPhotos as $photo)
                <div style="position:relative;">
                    <img src="{{ $photo['url'] }}" style="width:100%;height:64px;object-fit:cover;border-radius:8px;display:block;">
                    <button type="button" wire:click="removeExistingPhoto({{ $photo['id'] }})" title="Remove photo"
                            style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#DC2626;color:#fff;border:2px solid #fff;font-size:9px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                @endforeach
            </div>
            @endif

            @if (count($pinPhotos))
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-bottom:8px;">
                @foreach ($pinPhotos as $index => $newPhoto)
                <div style="position:relative;">
                    <img src="{{ $newPhoto->temporaryUrl() }}" style="width:100%;height:64px;object-fit:cover;border-radius:8px;display:block;">
                    <button type="button" wire:click="removeNewPhoto({{ $index }})" title="Remove"
                            style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#DC2626;color:#fff;border:2px solid #fff;font-size:9px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                @endforeach
            </div>
            @endif

            <label for="pinPhotosInput" class="moments-photo-dropzone"
                   x-data="{ over: false }"
                   x-on:dragover.prevent="over = true"
                   x-on:dragleave.prevent="over = false"
                   x-on:drop.prevent="
                        over = false;
                        $refs.pinPhotosInput.files = $event.dataTransfer.files;
                        $refs.pinPhotosInput.dispatchEvent(new Event('change'));
                   "
                   :class="{ 'is-dragover': over }">
                {{-- Prompt and spinner swap in place inside the dropzone, so the
                     box keeps its size instead of a separate line appearing
                     underneath it while an upload is in flight. --}}
                <div wire:loading.remove wire:target="pinPhotos" class="moments-dropzone-prompt">
                    <div style="width:52px;height:52px;border-radius:14px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fa-solid fa-cloud-arrow-up" style="color:var(--primary);font-size:20px;"></i>
                    </div>
                    <div style="min-width:0;">
                        <div style="font-size:14px;font-weight:700;color:var(--dark);">
                            <span style="color:var(--primary);">Click to upload</span> or drag photos
                        </div>
                        <div style="font-size:12px;color:var(--muted);margin-top:4px;">PNG or JPG, up to 6 photos (5MB each)</div>
                    </div>
                </div>
                <div wire:loading.flex wire:target="pinPhotos" class="moments-dropzone-loading" role="status" aria-label="Uploading photos">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                </div>
                <input id="pinPhotosInput" x-ref="pinPhotosInput" type="file" wire:model="pinPhotos" accept="image/*" multiple style="display:none;">
            </label>
            @error('pinPhotos') <span style="display:block;font-size:11px;color:#DC2626;margin-top:4px;">{{ $message }}</span> @enderror
            @error('pinPhotos.*') <span style="display:block;font-size:11px;color:#DC2626;margin-top:4px;">{{ $message }}</span> @enderror
        </div>

        {{-- Actions --}}
        <div style="display:flex;gap:10px;">
            <button wire:click="closePinModal" type="button" class="moments-btn-outline"
                    style="flex:1;background:transparent;color:var(--muted);border:1.5px solid var(--border);border-radius:12px;padding:12px 0;font-size:13px;font-weight:600;cursor:pointer;">
                Cancel
            </button>
            <button wire:click="savePin" class="moments-btn-primary"
                    style="flex:1;background:var(--primary);color:#fff;border:none;border-radius:12px;padding:12px 0;font-size:14px;font-weight:700;cursor:pointer;font-family:'Hanken Grotesk',sans-serif;"
                    wire:loading.attr="disabled" wire:target="savePin">
                <span wire:loading.remove wire:target="savePin">{{ $pinModalMode === 'edit' ? 'Save Changes' : 'Add Moment' }}</span>
                <span wire:loading wire:target="savePin"><i class="fa-solid fa-spinner fa-spin"></i></span>
            </button>
        </div>

    </div>
</div>
@endif

{{-- ── Delete Pin confirmation modal ─────────────────────── --}}
@if ($pinToDelete)
<div class="moments-modal-backdrop" style="position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:2100;display:flex;align-items:center;justify-content:center;padding:20px;">
    <div class="moments-modal-card" style="background:var(--bg-white);border-radius:20px;width:100%;max-width:360px;box-shadow:0 20px 60px rgba(0,0,0,0.2);overflow:hidden;">
        {{-- Icon header --}}
        <div style="background:var(--bg);padding:28px 24px 20px;text-align:center;">
            <div style="width:52px;height:52px;border-radius:50%;background:rgba(220,38,38,0.12);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                <i class="fa-solid fa-trash-can" style="font-size:22px;color:#DC2626;"></i>
            </div>
            <div style="font-size:17px;font-weight:700;color:var(--dark);margin-bottom:6px;">Delete This Pin?</div>
            <div style="font-size:13px;color:var(--muted);line-height:1.5;">
                This travel pin and its photo will be permanently deleted.<br>This action cannot be undone.
            </div>
        </div>
        {{-- Actions --}}
        <div style="display:flex;gap:10px;padding:18px 20px;">
            <button wire:click="cancelDeletePin" class="moments-btn-outline"
                    style="flex:1;background:transparent;color:var(--muted);border:1.5px solid var(--border);border-radius:10px;padding:11px 0;font-size:13px;font-weight:600;cursor:pointer;">
                Cancel
            </button>
            <button wire:click="deletePin" class="moments-btn-danger"
                    style="flex:1;background:#DC2626;color:#fff;border:none;border-radius:10px;padding:11px 0;font-size:13px;font-weight:600;cursor:pointer;"
                    wire:loading.attr="disabled" wire:target="deletePin">
                <span wire:loading.remove wire:target="deletePin">Delete</span>
                <span wire:loading wire:target="deletePin"><i class="fa-solid fa-spinner fa-spin"></i></span>
            </button>
        </div>
    </div>
</div>
@endif

<script>
    // ── Map pin artwork ─────────────────────────────────────
    // Both maps live in their own closures, so the pin builders sit out here
    // and are shared rather than written twice.
    //
    // The source is public/systemicons/moment-pin.svg, inlined rather than
    // referenced: a divIcon's HTML goes straight into the document, and only
    // inline markup can carry a per-marker <clipPath> holding that Moment's
    // own photo. The svg file is kept as the provenance of the drawing.

    function momentPinEscape(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Shown when a Moment has no photo, and when its photo fails to load —
    // both are real: photos are optional, and a file can go missing. Without
    // it the pin head would just be an empty red disc.
    var MOMENT_PIN_GLYPH =
        '<g fill="#fff" transform="translate(45 20.53)">'
        + '<path d="M-9 -5.5h4l1.6-2.2h6.8L5 -5.5h4a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-18a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2z" opacity=".95"/>'
        + '<circle cx="0" cy="1" r="3.6" fill="#F23F38"/>'
        + '</g>';

    // A photo inside the head, clipped to a circle slightly smaller than the
    // head so a ring of the original red still frames it.
    window.buildMomentPinIcon = function (pin) {
        var photo = (pin.photo_urls && pin.photo_urls.length) ? pin.photo_urls[0] : null;

        // Unique per marker. A shared id would make every pin on the map clip
        // to whichever <clipPath> rendered first, so one photo would appear in
        // all of them.
        var clipId = 'moment-pin-clip-' + pin.id;

        var inner = photo
            ? '<clipPath id="' + clipId + '"><circle cx="45.001" cy="20.531" r="17"/></clipPath>'
                + '<image href="' + momentPinEscape(photo) + '" x="28" y="3.53" width="34" height="34"'
                + ' preserveAspectRatio="xMidYMid slice" clip-path="url(#' + clipId + ')"'
                + ' onerror="this.remove()"/>'
            : MOMENT_PIN_GLYPH;

        return L.divIcon({
            className: 'moment-pin',
            html:
                // viewBox 48x72 is 2:3, matching the 40x60 box exactly. A
                // tighter box around the artwork (42 wide) would letterbox:
                // the svg would scale to fit the shorter axis and sit in dead
                // space, and the tip would stop lining up with iconAnchor.
                // Centred on the pin's x=45 axis, so x=45 lands at 20 of 40.
                '<svg viewBox="21 0 48 72" width="40" height="60" xmlns="http://www.w3.org/2000/svg">'
                + '<path d="M 45 72 c -0.558 0 -1.011 -0.452 -1.011 -1.011 V 41.062 c 0 -0.558 0.453 -1.011 1.011 -1.011 s 1.011 0.453 1.011 1.011 v 29.927 C 46.011 71.548 45.558 72 45 72 z" fill="#66676B"/>'
                + '<circle cx="45.001" cy="20.531" r="20.531" fill="#F23F38"/>'
                + inner
                // Drawn last so the highlight still reads over a photo, the
                // way it does over the flat red in the original drawing.
                + '<circle cx="52.076" cy="13.456" r="5.056" fill="#FF9E9A" opacity=".75"/>'
                + '</svg>',
            iconSize:    [40, 60],
            iconAnchor:  [20, 60],   // the tip, so the pin points at the place
            popupAnchor: [0, -58],   // above the head, not over it
        });
    };

    // The trip's destination centre — deliberately not a Moment pin and not a
    // trip-status teardrop, since all three can share a screen.
    window.buildDestinationPinIcon = function () {
        return L.divIcon({
            className: 'moment-pin moment-pin-destination',
            html:
                '<svg viewBox="230 214 562 618" width="36" height="40" xmlns="http://www.w3.org/2000/svg">'
                + '<path d="M511.01 500.88c-58.42 0-105.94-47.52-105.94-105.94S452.59 289 511.01 289s105.94 47.52 105.94 105.94-47.52 105.94-105.94 105.94z m0-161.88c-30.85 0-55.94 25.09-55.94 55.94s25.09 55.94 55.94 55.94 55.94-25.09 55.94-55.94S541.86 339 511.01 339z" fill="#63D712"/>'
                + '<path d="M510.92 718.32L344.94 552.34c-41.93-41.93-65.02-97.68-65.02-156.98s23.09-115.05 65.02-156.98l9-9c41.93-41.93 97.68-65.02 156.98-65.02s115.05 23.09 156.98 65.02l9 9c41.93 41.93 65.02 97.68 65.02 156.98s-23.09 115.05-65.02 156.98l-17.68-17.68 17.68 17.68-165.98 165.98z m0-503.96c-45.94 0-89.14 17.89-121.62 50.38l-9 9c-32.49 32.49-50.38 75.68-50.38 121.62s17.89 89.14 50.38 121.62L510.92 647.6l130.62-130.62c32.49-32.49 50.38-75.68 50.38-121.62s-17.89-89.14-50.38-121.62l-9-9c-32.49-32.49-75.68-50.38-121.62-50.38z" fill="#63D712"/>'
                + '<path d="M730.61 641.23h-70.84L510.92 790.08 362.07 641.23h-70.84L230.2 831h561.43l-61.02-189.77z" fill="#63D712"/>'
                + '</svg>',
            iconSize:    [36, 40],
            iconAnchor:  [18, 40],
            popupAnchor: [0, -38],
        });
    };

    // Defined globally so it survives Livewire re-renders; called via x-init
    // on a wire:ignore + wire:key-ed div, so a trip switch always gets a
    // fresh element (and therefore a fresh map + pin state).
    //
    // Uses Leaflet over OpenStreetMap tiles (see public/js/basemap.js, same
    // Profile Builder home-location map), for consistency across the app.
    window.initMomentsMap = function (el, wire, lat, lng, zoom, label, initialPins) {
        if (typeof L === 'undefined' || !el) return;

        // Livewire.on(...) listeners are global, not scoped to this element.
        // A trip switch runs this function again on a brand-new element (via
        // wire:key), so without this the previous map's listeners would keep
        // firing forever, stacking up one extra set per switch.
        if (window.__momentsMapUnsub) {
            window.__momentsMapUnsub.forEach(function (off) { off(); });
        }
        window.__momentsMapUnsub = [];
        if (window.__momentsMapInstance) {
            window.__momentsMapInstance.remove();
            window.__momentsMapInstance = null;
        }

        var map = L.map(el, { attributionControl: false, zoomControl: false }).setView([lat, lng], zoom);
        budgetraBasemap(map);
        L.control.attribution({ prefix: false, position: 'bottomright' }).addTo(map);
        L.control.zoom({ position: 'topright' }).addTo(map);
        window.__momentsMapInstance = map;

        var pinsById    = {};
        var markersById = {};

        function buildPopup(pin) {
            var wrap = document.createElement('div');
            wrap.style.cssText = 'min-width:190px;font-family:\'Hanken Grotesk\',sans-serif;';

            if (pin.photo_urls && pin.photo_urls.length) {
                var gallery = document.createElement('div');
                gallery.style.cssText = 'display:flex;gap:5px;overflow-x:auto;max-width:220px;margin-bottom:10px;';
                pin.photo_urls.forEach(function (url) {
                    var img = document.createElement('img');
                    img.src = url;
                    img.style.cssText = 'width:72px;height:72px;object-fit:cover;border-radius:10px;flex-shrink:0;cursor:pointer;';
                    img.title = 'Open full size';
                    img.addEventListener('click', function () { window.open(url, '_blank'); });
                    gallery.appendChild(img);
                });
                wrap.appendChild(gallery);
            } else {
                var noPhoto = document.createElement('div');
                noPhoto.style.cssText = 'width:72px;height:72px;border-radius:10px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;margin-bottom:10px;';
                noPhoto.innerHTML = '<i class="fa-solid fa-camera" style="font-size:18px;color:var(--primary);"></i>';
                wrap.appendChild(noPhoto);
            }

            var title = document.createElement('div');
            title.textContent = pin.place_name;
            title.style.cssText = 'font-size:14px;font-weight:800;color:var(--dark);margin-bottom:3px;';
            wrap.appendChild(title);

            var date = document.createElement('div');
            date.innerHTML = '<i class="fa-regular fa-calendar" style="font-size:10px;margin-right:4px;"></i>' + pin.visited_date;
            date.style.cssText = 'font-size:11px;color:var(--muted);margin-bottom:6px;';
            wrap.appendChild(date);

            if (pin.description) {
                var desc = document.createElement('div');
                desc.textContent = pin.description;
                desc.style.cssText = 'font-size:12px;color:var(--dark);opacity:.85;margin:0 0 10px;line-height:1.5;';
                wrap.appendChild(desc);
            }

            var actions = document.createElement('div');
            actions.style.cssText = 'display:flex;gap:6px;margin-top:6px;';

            var editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.textContent = 'Edit';
            editBtn.style.cssText = 'flex:1;background:var(--primary-light);color:var(--primary);border:none;border-radius:8px;padding:7px 0;font-size:11px;font-weight:700;cursor:pointer;transition:filter .15s;';
            editBtn.onmouseenter = function () { this.style.filter = 'brightness(0.95)'; };
            editBtn.onmouseleave = function () { this.style.filter = 'none'; };
            editBtn.addEventListener('click', function () { wire.call('openEditPinModal', pin.id); });

            var delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.textContent = 'Delete';
            delBtn.style.cssText = 'flex:1;background:#FEF2F2;color:#DC2626;border:none;border-radius:8px;padding:7px 0;font-size:11px;font-weight:700;cursor:pointer;transition:filter .15s;';
            delBtn.onmouseenter = function () { this.style.filter = 'brightness(0.95)'; };
            delBtn.onmouseleave = function () { this.style.filter = 'none'; };
            delBtn.addEventListener('click', function () { wire.call('confirmDeletePin', pin.id); });

            actions.appendChild(editBtn);
            actions.appendChild(delBtn);
            wrap.appendChild(actions);
            return wrap;
        }

        function renderPin(pin) {
            pinsById[pin.id] = pin;
            var marker = markersById[pin.id];
            if (marker) {
                // setIcon matters as much as the other two: the icon carries
                // this Moment's photo, so editing its photos would otherwise
                // leave the old picture in the pin until a full reload.
                marker.setLatLng([pin.lat, pin.lng])
                      .setIcon(window.buildMomentPinIcon(pin))
                      .bindPopup(buildPopup(pin));
            } else {
                marker = L.marker([pin.lat, pin.lng], { icon: window.buildMomentPinIcon(pin) })
                          .addTo(map).bindPopup(buildPopup(pin));
                markersById[pin.id] = marker;
            }
        }

        function removePin(pinId) {
            var marker = markersById[pinId];
            if (marker) { map.removeLayer(marker); delete markersById[pinId]; }
            delete pinsById[pinId];
        }

        L.marker([lat, lng], { icon: window.buildDestinationPinIcon() })
         .addTo(map).bindPopup(label).openPopup();

        (initialPins || []).forEach(renderPin);

        // A marker's own click handler captures the click, so this only
        // fires when clicking empty map area — never an existing pin.
        map.on('click', function (e) {
            wire.call('openAddPinModal', e.latlng.lat, e.latlng.lng);
        });

        window.__momentsMapUnsub.push(
            Livewire.on('pin-saved', function (payload) { renderPin(payload.pin); }),
            Livewire.on('pin-deleted', function (payload) { removePin(payload.id); })
        );

        // A one-shot timeout can't know how long the surrounding layout
        // (sidebar collapse/expand, tab switch transitions, wire:navigate)
        // takes to settle, so it sometimes fires before the container has
        // reached its final size — leaving the map canvas short of the
        // right/bottom edge until something else nudges a resize. A
        // ResizeObserver instead reacts to the container's actual size
        // every time it changes, so the map always fills it automatically.
        setTimeout(function () { map.invalidateSize(); }, 200);
        if (typeof ResizeObserver !== 'undefined') {
            var mapResizeObserver = new ResizeObserver(function () { map.invalidateSize(); });
            mapResizeObserver.observe(el);
            window.__momentsMapUnsub.push(function () { mapResizeObserver.disconnect(); });
        }
    };

    // Destination overview map — trip-status pins (visual only) plus a
    // separate layer of clickable memory markers, one per posted Moment
    // across every trip. Separate MapLibre instance from initMomentsMap
    // above (mutually exclusive: only one of the two map divs exists in the
    // DOM at a time, switched via wire:key when momentsMode changes).
    // Two layers, deliberately distinct: coloured teardrop divIcons for trip
    // status (hover only, never clickable), and Leaflet's default marker for
    // every posted Moment (clickable, with its own popup). A Moment posted
    // from this map appears here immediately via the pin-saved listener at the
    // bottom — without it the pin only showed up after a reload.
    window.initOverviewMap = function (el, wire, pins, momentPins) {
        if (typeof L === 'undefined' || !el) return;

        if (window.__momentsOverviewMapUnsub) {
            window.__momentsOverviewMapUnsub.forEach(function (off) { off(); });
        }
        window.__momentsOverviewMapUnsub = [];

        if (window.__momentsOverviewMapInstance) {
            window.__momentsOverviewMapInstance.remove();
            window.__momentsOverviewMapInstance = null;
        }

        var map = L.map(el, { attributionControl: false, zoomControl: false }).setView([12.8797, 121.7740], 5);
        budgetraBasemap(map);
        L.control.attribution({ prefix: false, position: 'bottomright' }).addTo(map);
        L.control.zoom({ position: 'topright' }).addTo(map);
        window.__momentsOverviewMapInstance = map;

        var STATUS_LABELS = { active: 'Ongoing', upcoming: 'Upcoming', past: 'Completed' };

        var BADGE_COLORS = @json($tripStatusColors);

        function buildBadgeIcon(discColor) {
            return L.divIcon({
                className: '',
                html:
                    '<svg viewBox="83 83 858 858" width="28" height="28" xmlns="http://www.w3.org/2000/svg"'
                    + ' style="display:block;filter:drop-shadow(0 2px 5px rgba(0,0,0,.45));">'
                    + '<path d="M512 512m-429 0a429 429 0 1 0 858 0 429 429 0 1 0-858 0Z" fill="' + discColor + '"/>'
                    + '<path d="M696.53 270.41a262.82 262.82 0 0 0-184.44-75.1c-144 0-260.91 114.84-260.91 256.65 0 176.35 199.67 358.69 199.67 358.69 38.3 35.58 86.3 32.7 120.72-0.16 0 0 201.43-172.58 201.43-358.53a254.26 254.26 0 0 0-76.47-181.55zM512 552.47a114.24 114.24 0 1 1 114.24-114.24A114.24 114.24 0 0 1 512 552.47z" fill="#FFFFFF"/>'
                    + '</svg>',
                iconSize:   [28, 28],
                iconAnchor: [14, 14],
            });
        }

        // Pure visual indicator — hover tooltip only, no click, no popup.
        function buildTripMarkerIcon(pin) {
            var color = '#6B7280';

            if (BADGE_COLORS[pin.status]) {
                return buildBadgeIcon(BADGE_COLORS[pin.status]);
            }

            return L.divIcon({
                className: '',
                html:
                    '<svg viewBox="230 214 562 618" width="26" height="29" xmlns="http://www.w3.org/2000/svg"'
                    + ' style="display:block;filter:drop-shadow(0 2px 4px rgba(0,0,0,.4));">'
                    + '<path d="M511.01 500.88c-58.42 0-105.94-47.52-105.94-105.94S452.59 289 511.01 289s105.94 47.52 105.94 105.94-47.52 105.94-105.94 105.94z m0-161.88c-30.85 0-55.94 25.09-55.94 55.94s25.09 55.94 55.94 55.94 55.94-25.09 55.94-55.94S541.86 339 511.01 339z" fill="' + color + '"/>'
                    + '<path d="M510.92 718.32L344.94 552.34c-41.93-41.93-65.02-97.68-65.02-156.98s23.09-115.05 65.02-156.98l9-9c41.93-41.93 97.68-65.02 156.98-65.02s115.05 23.09 156.98 65.02l9 9c41.93 41.93 65.02 97.68 65.02 156.98s-23.09 115.05-65.02 156.98l-17.68-17.68 17.68 17.68-165.98 165.98z m0-503.96c-45.94 0-89.14 17.89-121.62 50.38l-9 9c-32.49 32.49-50.38 75.68-50.38 121.62s17.89 89.14 50.38 121.62L510.92 647.6l130.62-130.62c32.49-32.49 50.38-75.68 50.38-121.62s-17.89-89.14-50.38-121.62l-9-9c-32.49-32.49-75.68-50.38-121.62-50.38z" fill="' + color + '"/>'
                    + '<path d="M730.61 641.23h-70.84L510.92 790.08 362.07 641.23h-70.84L230.2 831h561.43l-61.02-189.77z" fill="' + color + '"/>'
                    + '</svg>',
                iconSize: [26, 29],
                iconAnchor: [13, 29],
            });
        }

        var bounds = L.latLngBounds([]);
        var seenCoords = [];
        function trackCoord(lat, lng) {
            var isDup = seenCoords.some(function (c) {
                return Math.abs(c[0] - lat) < 1e-9 && Math.abs(c[1] - lng) < 1e-9;
            });
            if (!isDup) seenCoords.push([lat, lng]);
        }

        (pins || []).forEach(function (pin) {
            L.marker([pin.lat, pin.lng], { icon: buildTripMarkerIcon(pin) }).addTo(map);
            bounds.extend([pin.lat, pin.lng]);
            trackCoord(pin.lat, pin.lng);
        });

        // ── Moment markers ──────────────────────────────────
        var momentMarkers = {};

        // Same content as the per-trip map's popup, but Edit and Delete call
        // the ...FromOverview actions: this map has no selected trip, and
        // those re-scope selectedTrip to the moment's own trip first.
        function buildMomentPopup(pin) {
            var wrap = document.createElement('div');
            wrap.style.cssText = 'min-width:190px;font-family:\'Hanken Grotesk\',sans-serif;';

            if (pin.photo_urls && pin.photo_urls.length) {
                var gallery = document.createElement('div');
                gallery.style.cssText = 'display:flex;gap:5px;overflow-x:auto;max-width:220px;margin-bottom:10px;';
                pin.photo_urls.forEach(function (url) {
                    var img = document.createElement('img');
                    img.src = url;
                    img.style.cssText = 'width:72px;height:72px;object-fit:cover;border-radius:10px;flex-shrink:0;cursor:pointer;';
                    img.title = 'Open full size';
                    img.addEventListener('click', function () { window.open(url, '_blank'); });
                    gallery.appendChild(img);
                });
                wrap.appendChild(gallery);
            }

            var title = document.createElement('div');
            title.textContent = pin.place_name;
            title.style.cssText = 'font-size:14px;font-weight:800;color:var(--dark);margin-bottom:3px;';
            wrap.appendChild(title);

            var date = document.createElement('div');
            date.innerHTML = '<i class="fa-regular fa-calendar" style="font-size:10px;margin-right:4px;"></i>' + pin.visited_date;
            date.style.cssText = 'font-size:11px;color:var(--muted);margin-bottom:6px;';
            wrap.appendChild(date);

            if (pin.description) {
                var desc = document.createElement('div');
                desc.textContent = pin.description;
                desc.style.cssText = 'font-size:12px;color:var(--dark);opacity:.85;margin:0 0 10px;line-height:1.5;';
                wrap.appendChild(desc);
            }

            var actions = document.createElement('div');
            actions.style.cssText = 'display:flex;gap:6px;margin-top:6px;';

            var editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.textContent = 'Edit';
            editBtn.style.cssText = 'flex:1;background:var(--primary-light);color:var(--primary);border:none;border-radius:8px;padding:7px 0;font-size:11px;font-weight:700;cursor:pointer;';
            editBtn.addEventListener('click', function () { wire.call('openEditPinModalFromOverview', pin.id); });

            var delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.textContent = 'Delete';
            delBtn.style.cssText = 'flex:1;background:#FEF2F2;color:#DC2626;border:none;border-radius:8px;padding:7px 0;font-size:11px;font-weight:700;cursor:pointer;';
            delBtn.addEventListener('click', function () { wire.call('confirmDeletePinFromOverview', pin.id); });

            actions.appendChild(editBtn);
            actions.appendChild(delBtn);
            wrap.appendChild(actions);
            return wrap;
        }

        function renderMomentPin(pin) {
            var existing = momentMarkers[pin.id];
            if (existing) {
                // setIcon for the same reason as renderPin above — the photo
                // lives in the icon, so it has to be rebuilt on an edit.
                existing.setLatLng([pin.lat, pin.lng])
                        .setIcon(window.buildMomentPinIcon(pin))
                        .bindPopup(buildMomentPopup(pin));
                return;
            }

            var marker = L.marker([pin.lat, pin.lng], { icon: window.buildMomentPinIcon(pin) })
                          .addTo(map).bindPopup(buildMomentPopup(pin));
            momentMarkers[pin.id] = marker;
        }

        function removeMomentPin(pinId) {
            var marker = momentMarkers[pinId];
            if (marker) { map.removeLayer(marker); delete momentMarkers[pinId]; }
        }

        (momentPins || []).forEach(function (pin) {
            renderMomentPin(pin);
            bounds.extend([pin.lat, pin.lng]);
            trackCoord(pin.lat, pin.lng);
        });

        if (seenCoords.length === 1) {
            // fitBounds() on a zero-area bounds (every pin at the exact same
            // spot — the common case being just one trip with no photos
            // logged yet) is unreliable: it can leave the view at whatever
            // the map's initial center/zoom was instead of actually moving
            // to the pin, which is what made a brand-new single-trip
            // overview show a random default location instead of that
            // trip's own destination. Jumping straight to the one known
            // point sidesteps the degenerate-bounds case entirely.
            map.setView(seenCoords[0], 8);
        } else if (pins && pins.length) {
            map.fitBounds(bounds, { padding: [60, 60], maxZoom: 8 });
        }

        // A marker's own click handler captures the click, so this only
        // fires when clicking empty map area — never an existing pin.
        map.on('click', function (e) {
            wire.call('openAddPinModalFromOverview', e.latlng.lat, e.latlng.lng);
        });

        // Pushed onto the same array the re-init at the top of this function
        // drains, so switching trips and coming back never stacks duplicate
        // listeners — one saved pin would otherwise be drawn several times.
        window.__momentsOverviewMapUnsub.push(
            Livewire.on('pin-saved', function (payload) { renderMomentPin(payload.pin); }),
            Livewire.on('pin-deleted', function (payload) { removeMomentPin(payload.id); })
        );

        // A one-shot timeout can't know how long the surrounding layout
        // (sidebar collapse/expand, tab switch transitions, wire:navigate)
        // takes to settle, so it sometimes fires before the container has
        // reached its final size — leaving the map canvas short of the
        // right/bottom edge until something else nudges a resize. A
        // ResizeObserver instead reacts to the container's actual size
        // every time it changes, so the map always fills it automatically.
        setTimeout(function () { map.invalidateSize(); }, 200);
        if (typeof ResizeObserver !== 'undefined') {
            var mapResizeObserver = new ResizeObserver(function () { map.invalidateSize(); });
            mapResizeObserver.observe(el);
            window.__momentsOverviewMapUnsub.push(function () { mapResizeObserver.disconnect(); });
        }
    };

    // Single-date calendar picker for the "Date Visited" field — same
    // widget style as the Expenses page's From/To calendars, but for one
    // date instead of a range, and syncing straight to Livewire via
    // $wire.set() instead of a form-submitted hidden input.
    window.momentDateCal = function (initialVal, isAdd) {
        var months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        var seed = initialVal ? new Date(initialVal + 'T00:00:00') : new Date();

        return {
            open: false,
            val: initialVal || '',
            year: seed.getFullYear(), month: seed.getMonth() + 1,
            cells: [],

            init() {
                // The server runs on UTC, so its "today" can be a day behind
                // the traveler's own clock (UTC+8 here) — the field would open
                // showing yesterday, and on a past trip it could even open on
                // a date the calendar now blocks. Correct it to the browser's
                // local today, which is what "the system date" means to the
                // person looking at the screen. Add mode only: an existing
                // moment's recorded date must never be silently rewritten.
                if (isAdd) {
                    var n = new Date();
                    var todayStr = n.getFullYear() + '-' + String(n.getMonth()+1).padStart(2,'0') + '-' + String(n.getDate()).padStart(2,'0');
                    if (!this.val || this.val < todayStr) {
                        this.val   = todayStr;
                        this.year  = n.getFullYear();
                        this.month = n.getMonth() + 1;
                        this.$wire.set('pinVisitedDate', todayStr);
                    }
                }
                this.rebuild();
            },

            rebuild() {
                var y = this.year, m = this.month;
                var first = new Date(y, m - 1, 1).getDay();
                var days  = new Date(y, m, 0).getDate();
                // Built from the browser's local date, matching the trip
                // planner's calendars — a UTC-based comparison would mark
                // today itself as past for anyone ahead of UTC.
                var now = new Date();
                var todayStr = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0') + '-' + String(now.getDate()).padStart(2,'0');
                var cells = [];
                for (var i = 0; i < first; i++) cells.push({ d: null, key: 'e'+y+m+i, val: '', past: false });
                for (var d = 1; d <= days; d++) {
                    var val = y + '-' + String(m).padStart(2,'0') + '-' + String(d).padStart(2,'0');
                    cells.push({ d: d, key: 'd'+y+m+d, val: val, past: val < todayStr });
                }
                this.cells = cells;
            },

            monthName(y, m) { return months[m - 1]; },

            prevMonth() {
                this.month--; if (this.month < 1) { this.month = 12; this.year--; }
                this.rebuild();
            },
            nextMonth() {
                this.month++; if (this.month > 12) { this.month = 1; this.year++; }
                this.rebuild();
            },

            fmtLabel(v) {
                var parts = v.split('-');
                return parts[2].padStart(2,'0') + '/' + parts[1].padStart(2,'0') + '/' + parts[0];
            },

            pick(v) {
                this.val = v;
                this.open = false;
                this.$wire.set('pinVisitedDate', v);
            },
        };
    };
</script>

<style>
    .exp-cal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; font-size: 13px; font-weight: 700; color: var(--dark); }
    .exp-cal-nav { background: none; border: none; cursor: pointer; color: var(--muted); font-size: 14px; padding: 4px 8px; }
    .exp-cal-nav:hover { color: var(--primary); }
    .exp-cal-grid { display: grid; grid-template-columns: repeat(7,1fr); gap: 2px; text-align: center; }
    .exp-cal-day-name { font-size: 10px; font-weight: 700; color: var(--muted); padding: 4px 0; }
    .exp-cal-day { font-size: 12px; font-weight: 500; padding: 6px 4px; border-radius: 6px; cursor: pointer; color: var(--dark); }
    .exp-cal-day:hover:not(.empty):not(.past) { background: var(--bg); }
    .exp-cal-day.past { color: var(--muted); opacity: .4; cursor: not-allowed; }
    .exp-cal-day.selected { background: var(--primary); color: #fff; }
    .exp-cal-day.empty { cursor: default; }
</style>
