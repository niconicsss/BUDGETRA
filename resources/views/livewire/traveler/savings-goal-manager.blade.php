<div @if ($asList) class="item-row" @else style="background:var(--bg-white);border:1.5px solid var(--border);border-radius:20px;overflow:hidden;display:flex;flex-direction:column;width:100%;" @endif>

    @php
        $trip       = $goal->trip;
        $saved      = $this->tripSaved();
        $dest       = $trip?->trip_name ?? $trip?->destination ?? $goal->goal_name;
        $tType      = strtoupper($trip?->travel_type ?? 'SOLO');
        $typeColor    = $tType === 'GROUP' ? '#A855F7' : '#14B8A6';
        $tripStatus   = $trip?->status ?? ($trip?->start_date?->gt(\Carbon\Carbon::today()) ? 'upcoming' : ($trip?->end_date?->lt(\Carbon\Carbon::today()) ? 'past' : 'active'));
        $cover      = $trip?->coverImageUrl();
        $statusColor  = match($tripStatus) { 'active' => '#22C55E', 'upcoming' => '#3B82F6', default => 'var(--muted)' };
        $fromCode   = $trip?->origin_code ?? 'MNL';
        $toCode     = $trip?->destination_code ?? '';
        $dateFrom   = $trip?->start_date?->format('M j');
        $dateTo     = $trip?->end_date?->format('M j, Y');
        $targetCost = $trip?->total_cost ?? $goal->target_amount;
        $isPastGoal = $tripStatus === 'past';
    @endphp

    @if ($asList)
    {{-- List form, once the tab holds 3 or more goals: the same facts and
         actions as the card, on one row. --}}
    @php
        $statusLabel = match($tripStatus) { 'active' => 'Ongoing', 'upcoming' => 'Upcoming', 'past' => 'Finished', default => ucfirst($tripStatus) };
        $rowCountry  = !$trip?->is_multi_city ? \App\Support\PlaceCatalog::countryFor($trip?->destination) : null;
        $rowPct      = $targetCost > 0 ? min(100, round($saved / $targetCost * 100, 1)) : 0;
        $rowDone     = $saved >= $targetCost;
    @endphp
    <div class="item-row-media">
        @if($cover)
        <img src="{{ $cover }}" alt="{{ $dest }}" loading="lazy" onerror="this.style.display='none'">
        @endif
    </div>
    <div class="item-row-body">
        <div class="item-row-badges">
            <span class="item-badge" style="background:{{ $typeColor }};">{{ $tType }}</span>
            <span class="item-badge" style="background:{{ $statusColor }};">{{ $statusLabel }}</span>
        </div>
        <div class="item-row-title">{{ $dest }}@if($rowCountry)<small>{{ $rowCountry }}</small>@endif</div>
        @if($trip)
        <div class="item-row-meta">
            @if($fromCode)
            <span><i class="fa-solid fa-plane"></i>{{ $fromCode }}{{ $toCode ? ' to '.$toCode : '' }}</span>
            @endif
            @if($dateFrom)
            <span><i class="fa-regular fa-calendar-days"></i>{{ $dateFrom }} – {{ $dateTo }}</span>
            @endif
        </div>
        @endif
    </div>
    <div class="item-row-stat" style="min-width:230px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;">
            <span class="item-row-stat-label">Saved</span>
            <span style="font-size:12px;font-weight:700;color:{{ $rowDone ? 'var(--success)' : 'var(--dark)' }};">{{ $rowDone ? 'Completed' : $rowPct.'%' }}</span>
        </div>
        <div class="item-row-stat-value">{{ $this->displayAmount($saved) }} <small>of {{ $this->displayAmount($targetCost) }}</small></div>
        <div class="item-row-bar">
            <div style="width:{{ $rowPct }}%;background:{{ $rowDone ? 'var(--success)' : meter_color($rowPct, 'progress') }};"></div>
        </div>
    </div>
    <div class="item-row-actions">
        @if($this->isGroup)
        <button wire:click="openHistory" type="button" class="item-row-icon" title="Savings history">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </button>
        @endif
        @if($rowDone)
        <span class="item-row-btn is-off">Goal Reached</span>
        @elseif($isPastGoal)
        <button type="button" disabled class="item-row-btn" title="This trip has already finished — savings can no longer be added.">Trip Finished</button>
        @else
        <button wire:click="openDeposit" type="button" class="item-row-btn">
            Add Savings
        </button>
        @endif
    </div>
    @else
    {{-- Cover image --}}
    <div style="position:relative;height:200px;background:linear-gradient(135deg,var(--primary),#C8874A);overflow:hidden;flex-shrink:0;">
        @if($cover)
        <img src="{{ $cover }}" alt="{{ $dest }}"
             style="width:100%;height:100%;object-fit:cover;display:block;"
             onerror="this.style.display='none'">
        @endif
        <div style="position:absolute;inset:0;background:linear-gradient(to bottom,rgba(0,0,0,0.1),rgba(0,0,0,0.55));"></div>

        @if($this->isGroup)
        <button wire:click="openHistory" type="button" title="Savings history"
                style="position:absolute;top:12px;right:12px;width:34px;height:34px;border-radius:50%;background:rgba(0,0,0,0.35);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#fff;backdrop-filter:blur(4px);transition:background .18s;z-index:2;"
                onmouseenter="this.style.background='rgba(0,0,0,0.55)'" onmouseleave="this.style.background='rgba(0,0,0,0.35)'">
            <i class="fa-solid fa-clock-rotate-left" style="font-size:13px;"></i>
        </button>
        @endif

        {{-- Stacked badges top-left --}}
        <div style="position:absolute;top:14px;left:14px;display:flex;flex-direction:column;gap:6px;">
            <span style="background:{{ $typeColor }};color:#fff;font-size:11px;font-weight:700;padding:4px 12px;border-radius:20px;letter-spacing:0.5px;display:inline-block;text-align:center;">{{ $tType }}</span>
            @php $statusLabel = match($tripStatus) { 'active' => 'Ongoing', 'upcoming' => 'Upcoming', 'past' => 'Finished', default => ucfirst($tripStatus) }; @endphp
            <span style="background:{{ $statusColor }};color:#fff;font-size:11px;font-weight:600;padding:4px 12px;border-radius:20px;text-transform:uppercase;display:inline-block;">{{ $statusLabel }}</span>
        </div>

        {{-- Trip info overlay --}}
        <div style="position:absolute;bottom:14px;left:18px;right:18px;">
            <div style="font-size:19px;font-weight:700;color:#fff;margin-bottom:2px;line-height:1.3;">{{ $dest }}</div>
            @if (!$trip?->is_multi_city && ($destCountry = \App\Support\PlaceCatalog::countryFor($trip?->destination)))
            <div style="font-size:12px;font-weight:600;color:rgba(255,255,255,0.85);margin-bottom:6px;">
                {{ $destCountry }}
            </div>
            @else
            <div style="margin-bottom:6px;"></div>
            @endif
            @if($trip)
            @php
                $leg2From = $trip->is_multi_city && $trip->leg2_destination ? $toCode : null;
                $leg2To   = $trip->is_multi_city && $trip->leg2_destination ? ($trip->leg2_destination_code ?? '') : null;
                $leg2Sd   = $trip->is_multi_city && $trip->leg2_destination ? $trip->leg2_start_date?->format('M j') : null;
                $leg2Ed   = $trip->is_multi_city && $trip->leg2_destination ? $trip->leg2_end_date?->format('M j, Y') : null;
            @endphp
            <div style="display:flex;flex-direction:column;gap:4px;">
                @if($fromCode)
                <div style="display:flex;align-items:center;gap:14px;font-size:13px;color:rgba(255,255,255,0.9);flex-wrap:wrap;">
                    <span style="display:flex;align-items:center;gap:6px;"><i class="fa-solid fa-plane" style="font-size:11px;color:#F5C97A;"></i>{{ $fromCode }}{{ $toCode ? ' to '.$toCode : '' }}</span>
                    @if($leg2From && $leg2To)
                    <span style="display:flex;align-items:center;gap:6px;"><i class="fa-solid fa-plane" style="font-size:11px;color:#F5C97A;"></i>{{ $leg2From }} to {{ $leg2To }}</span>
                    @endif
                </div>
                @endif
                @if($dateFrom)
                <div style="display:flex;align-items:center;gap:14px;font-size:13px;color:rgba(255,255,255,0.9);flex-wrap:wrap;">
                    <span style="display:flex;align-items:center;gap:6px;"><i class="fa-regular fa-calendar-days" style="font-size:11px;color:#F5C97A;"></i>{{ $dateFrom }} – {{ $dateTo }}</span>
                    @if($leg2Sd && $leg2Ed)
                    <span style="display:flex;align-items:center;gap:6px;"><i class="fa-regular fa-calendar-days" style="font-size:11px;color:#F5C97A;"></i>{{ $leg2Sd }} – {{ $leg2Ed }}</span>
                    @endif
                </div>
                @endif
            </div>
            @endif
        </div>
    </div>

    {{-- Body --}}
    <div style="padding:20px 22px 22px;display:flex;flex-direction:column;flex:1;">

        @php
            $cardPct = $targetCost > 0 ? min(100, round($saved / $targetCost * 100, 1)) : 0;
            $cardDone = $saved >= $targetCost;

            $hasConversion = $this->hasCurrencyConversion();
            $destCode      = $this->destinationCurrency();
            $homeCode      = $this->homeCurrency();
            $homeSym       = $this->homeCurrencySymbol();
            $destSym       = $this->destinationCurrencySymbol();
            $rateLabel     = $this->conversionRateLabel();
            $destSaved     = $hasConversion ? $this->displayDestinationAmount($saved) : null;
            $destTarget    = $hasConversion ? $this->displayDestinationAmount($targetCost) : null;
        @endphp

        {{-- Progress label + pct --}}
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <span style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);">Progress</span>
            @if($cardDone)
            <span style="font-size:13px;font-weight:700;color:var(--success);">Completed</span>
            @else
            <span style="font-size:15px;font-weight:700;color:var(--dark);">{{ $cardPct }}%</span>
            @endif
        </div>

        {{-- Progress bar --}}
        <div style="height:6px;background:var(--border-light);border-radius:99px;overflow:hidden;margin-bottom:18px;">
            {{-- 'progress', not 'spend': this bar fills as the goal is *reached*,
                 so the ramp runs the other way and a nearly-saved goal reads
                 teal. A finished one keeps the existing success green, which
                 pairs with the "Completed" label above. --}}
            <div style="height:100%;width:{{ $cardPct }}%;background:{{ $cardDone ? 'var(--success)' : meter_color($cardPct, 'progress') }};border-radius:99px;transition:width 0.3s,background .3s;"></div>
        </div>

        {{-- Saved / Target --}}
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
            <div>
                <div style="font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;">Saved Amount</div>
                <div style="font-size:22px;font-weight:800;color:#C8874A;line-height:1.2;">{{ $this->displayAmount($saved) }}</div>
                @if($destSaved)
                <div style="font-size:12px;font-weight:600;color:var(--muted);margin-top:3px;" title="Destination currency equivalent">
                    ≈ {{ $destSaved }}
                </div>
                @endif
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px;">Target Goal</div>
                <div style="font-size:22px;font-weight:800;color:var(--dark);line-height:1.2;">{{ $this->displayAmount($targetCost) }}</div>
                @if($destTarget)
                <div style="font-size:12px;font-weight:600;color:var(--muted);margin-top:3px;" title="Destination currency equivalent">
                    ≈ {{ $destTarget }}
                </div>
                @endif
            </div>
        </div>

        {{-- Currency Conversion Badge --}}
        @if($hasConversion && $rateLabel)
        {{-- Themed in style.css (.sg-rate) — tinted from each theme's primary. --}}
        <div class="sg-rate">
            <div class="sg-rate-label">
                <i class="fa-solid fa-arrow-right-arrow-left"></i>
                <span>{{ $rateLabel }}</span>
            </div>
            <span class="sg-rate-code">{{ $destCode }}</span>
        </div>
        @endif

        {{-- Button --}}
        <div style="margin-top:auto;">
            @if($cardDone)
            <div style="width:100%;background:var(--border-light);color:var(--muted);border-radius:12px;padding:14px;font-size:14px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:7px;font-family:'Hanken Grotesk',sans-serif;">
                Goal Reached
            </div>
            @elseif($isPastGoal)
            <button type="button" disabled title="This trip has already finished — savings can no longer be added."
                    style="width:100%;background:var(--border-light);color:var(--muted);border:none;border-radius:12px;padding:14px;font-size:14px;font-weight:700;cursor:not-allowed;display:flex;align-items:center;justify-content:center;gap:7px;font-family:'Hanken Grotesk',sans-serif;">
                Trip Finished
            </button>
            @else
            <button wire:click="openDeposit"
                    style="width:100%;background:var(--primary);color:#fff;border:none;border-radius:12px;padding:14px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;font-family:'Hanken Grotesk',sans-serif;transition:background .18s,gap .18s;"
                    onmouseenter="this.style.background='var(--primary-dark)';this.style.gap='9px'" onmouseleave="this.style.background='var(--primary)';this.style.gap='7px'">
                Add Savings
            </button>
            @endif
        </div>
    </div>
    @endif

    {{-- Deposit modal --}}
    @if ($showHistory)
    @php $history = $this->historyEntries(); @endphp
    <div style="position:fixed;inset:0;background:rgba(0,0,0,0.55);backdrop-filter:blur(3px);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;" wire:click.self="closeHistory">
        <div style="background:var(--bg-white);border:1.5px solid var(--border);border-radius:22px;width:100%;max-width:420px;padding:28px;max-height:85vh;display:flex;flex-direction:column;">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
                <div style="width:40px;height:40px;border-radius:12px;background:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fa-solid fa-clock-rotate-left" style="color:#fff;font-size:16px;"></i>
                </div>
                <div>
                    <div style="font-size:18px;font-weight:700;color:var(--dark);">Savings History</div>
                    <div style="font-size:12px;color:var(--muted);">{{ $dest }}</div>
                </div>
            </div>
            <div style="overflow-y:auto;flex:1;">
                @forelse($history as $h)
                @php $isDep = $h['type'] === 'deposit'; @endphp
                <div style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border);">
                    <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;background:{{ $isDep ? 'rgba(22,163,74,0.14)' : 'var(--primary-light)' }};">
                        <i class="fa-solid {{ $isDep ? 'fa-coins' : 'fa-bullseye' }}" style="font-size:13px;color:{{ $isDep ? '#16A34A' : 'var(--primary)' }};"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;color:var(--dark);line-height:1.4;">
                            <strong>{{ $h['mine'] ? 'You' : $h['who'] }}</strong>
                            {{ $isDep ? 'added savings' : 'set up a savings goal' }}
                        </div>
                        <div style="font-size:11px;color:var(--muted);">{{ $h['at']?->format('M j, Y · g:i A') }}</div>
                    </div>
                    <div style="font-size:13px;font-weight:700;white-space:nowrap;color:{{ $isDep ? '#16A34A' : 'var(--muted)' }};">
                        {{ $isDep ? '+' : '' }}{{ $this->displayHomeAmount($h['amount']) }}
                    </div>
                </div>
                @empty
                <p style="color:var(--muted);font-size:13px;text-align:center;padding:24px 0;margin:0;">No savings activity yet.</p>
                @endforelse
            </div>
            <button wire:click="closeHistory" type="button"
                    style="margin-top:18px;width:100%;background:transparent;color:var(--muted);border:1.5px solid var(--border);border-radius:12px;padding:12px;font-size:13px;font-weight:700;cursor:pointer;font-family:'Hanken Grotesk',sans-serif;">
                Close
            </button>
        </div>
    </div>
    @endif

    @if ($showDeposit)
    <div style="position:fixed;inset:0;background:rgba(0,0,0,0.55);backdrop-filter:blur(3px);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;" wire:click.self="closeDeposit">
        <div style="background:var(--bg-white);border:1.5px solid var(--border);border-radius:22px;width:100%;max-width:400px;padding:28px;">

            <div style="display:flex;align-items:center;gap:12px;margin-bottom:22px;">
                <div style="width:40px;height:40px;border-radius:12px;background:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fa-solid fa-piggy-bank" style="color:#fff;font-size:16px;"></i>
                </div>
                <div>
                    <div style="font-size:18px;font-weight:700;color:var(--dark);">Add Savings</div>
                    <div style="font-size:12px;color:var(--muted);">{{ $dest }}</div>
                </div>
            </div>

            @php
                $homeRate = $this->homeRate() ?? 1.0;
                $destRate = $this->destinationRate() ?? 1.0;
                $targetHome = $homeRate > 0 ? ($targetCost / $homeRate) : $targetCost;
                $savedHome  = $homeRate > 0 ? ($saved / $homeRate) : $saved;
                $depositRemainingHome = max(0, $targetHome - $savedHome);
                $destToHomeRate = $destRate > 0 ? ($destRate / $homeRate) : 1.0;
            @endphp
            <div style="margin-bottom:14px;">
                <div x-data="{
                        display: '',
                        max: {{ round($depositRemainingHome, 2) }},
                        destToHomeRate: {{ $destToHomeRate }},
                        get numVal() {
                            let raw = this.display.replace(/[^0-9.]/g, '');
                            let parts = raw.split('.');
                            return parseFloat(parts[0] + (parts[1] !== undefined ? '.' + parts[1] : '')) || 0;
                        },
                        get destConverted() {
                            if (!this.destToHomeRate || this.numVal <= 0) return '0.00';
                            return (this.numVal / this.destToHomeRate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        },
                        update(e) {
                            let raw = e.target.value.replace(/[^0-9.]/g, '');
                            let parts = raw.split('.');
                            let val = parseFloat(parts[0] + (parts[1] !== undefined ? '.' + parts[1] : '')) || 0;
                            if (val > this.max) {
                                raw = String(this.max);
                                parts = raw.split('.');
                            }
                            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                            this.display = parts.join('.');
                            $wire.set('depositAmount', parseFloat(raw) || 0);
                        }
                    }"
                     style="display:flex;align-items:center;gap:10px;background:var(--bg-white);border:1.5px solid var(--border);border-radius:14px;padding:14px 16px;transition:border-color .18s,box-shadow .18s;"
                     onfocusin="this.style.borderColor='var(--primary)';this.style.boxShadow='0 0 0 4px rgba(147,75,25,0.08)'" onfocusout="this.style.borderColor='var(--border)';this.style.boxShadow='none'">
                    <span style="font-size:14px;font-weight:600;color:var(--muted);flex-shrink:0;">{{ $homeSym }}</span>
                    <input type="text" inputmode="decimal"
                           aria-label="Amount to save ({{ $homeCode }})"
                           x-model="display" @input="update($event)"
                           style="flex:1;border:none;outline:none;font-size:15px;font-weight:600;color:var(--dark);background:transparent;font-family:'Hanken Grotesk',sans-serif;"
                           placeholder="0.00">
                </div>
                @if($hasConversion)
                <div x-data="{ destToHomeRate: {{ $destToHomeRate }} }" x-show="$wire.depositAmount > 0" x-cloak style="font-size:12px;color:var(--primary);font-weight:600;margin-top:8px;display:flex;align-items:center;gap:6px;background:var(--primary-light);padding:6px 12px;border-radius:8px;">
                    <i class="fa-solid fa-arrow-right-arrow-left" style="font-size:10px;"></i>
                    <span>Converts to ≈ {{ $destSym }}<span x-text="(($wire.depositAmount || 0) / destToHomeRate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span> {{ $destCode }} for this trip</span>
                </div>
                @endif
                @error('depositAmount')<div style="color:#DC2626;font-size:12px;margin-top:5px;">{{ $message }}</div>@enderror
            </div>

            <div style="font-size:12px;color:var(--muted);margin-bottom:24px;">
                This will be saved toward your '{{ $dest }}' goal.
            </div>

            {{-- submitDeposit revalidates against a live exchange rate before
                 it writes, so the round-trip is long enough to look like a
                 dead button. Spinner only, no wording, matching the expense
                 form. The button is full-width, so swapping the label for the
                 icon doesn't change its size. --}}
            <button wire:click="submitDeposit" x-data
                    wire:target="submitDeposit" wire:loading.attr="disabled"
                    :disabled="!$wire.depositAmount || $wire.depositAmount <= 0"
                    :style="'width:100%;background:var(--primary);color:#fff;border:none;border-radius:12px;padding:14px;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-family:\'Hanken Grotesk\',sans-serif;margin-bottom:12px;transition:background .18s;' + ((!$wire.depositAmount || $wire.depositAmount <= 0) ? 'opacity:.5;cursor:not-allowed;' : 'cursor:pointer;')"
                    onmouseenter="if(!this.disabled)this.style.background='var(--primary-dark)'" onmouseleave="if(!this.disabled)this.style.background='var(--primary)'">
                <span wire:loading.remove wire:target="submitDeposit">Add Savings</span>
                <i class="fa-solid fa-spinner fa-spin" wire:loading wire:target="submitDeposit"></i>
            </button>

            <button wire:click="closeDeposit"
                    style="width:100%;background:transparent;color:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:14px;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-family:'Hanken Grotesk',sans-serif;cursor:pointer;transition:background .18s,border-color .18s;"
                    onmouseenter="this.style.background='var(--bg)';this.style.borderColor='var(--muted)'" onmouseleave="this.style.background='transparent';this.style.borderColor='var(--border)'">
                Cancel
            </button>

        </div>
    </div>
    @endif
</div>

