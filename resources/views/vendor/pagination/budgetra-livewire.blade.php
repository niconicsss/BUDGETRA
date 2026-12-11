{{-- The Saved Trips pager for Livewire lists: same look as budgetra.blade.php,
     but each button changes page without a reload. Picked by a component's
     paginationView(). --}}
@if ($paginator->hasPages())
@php $pg = budgetra_pager($paginator); $pagerPages = $pg['pages']; $pagerCurrent = $pg['current']; $pagerStep = $pg['step']; $pagerNum = $pg['num']; $pagerOn = $pg['on']; $pagerOff = $pg['off']; $pagerDead = $pg['dead']; @endphp
@php $pagerName = $paginator->getPageName(); @endphp
<nav class="tab-pager" role="navigation" aria-label="Pages">
    <button type="button" wire:click="previousPage('{{ $pagerName }}')" @disabled($paginator->onFirstPage())
            style="{{ $pagerStep . ($paginator->onFirstPage() ? $pagerDead : 'cursor:pointer;') }}">
        <i class="fa-solid fa-chevron-left" style="font-size:11px;"></i> Prev
    </button>

    @foreach ($pagerPages as $p)
        @if ($p === '…')
            <span class="tab-pager-gap">&hellip;</span>
        @elseif ($p === $pagerCurrent)
            <span style="{{ $pagerNum . $pagerOn }}" aria-current="page">{{ $p }}</span>
        @else
            <button type="button" wire:key="pager-{{ $pagerName }}-{{ $p }}" wire:click="gotoPage({{ $p }}, '{{ $pagerName }}')" style="{{ $pagerNum . $pagerOff }}">{{ $p }}</button>
        @endif
    @endforeach

    <button type="button" wire:click="nextPage('{{ $pagerName }}')" @disabled(!$paginator->hasMorePages())
            style="{{ $pagerStep . ($paginator->hasMorePages() ? 'cursor:pointer;' : $pagerDead) }}">
        Next <i class="fa-solid fa-chevron-right" style="font-size:11px;"></i>
    </button>
</nav>
@endif
