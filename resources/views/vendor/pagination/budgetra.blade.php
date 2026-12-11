{{-- Page links in the Saved Trips style (Prev, numbers, Next). For pages
     that reload: $paginator->links('vendor.pagination.budgetra'). --}}
@if ($paginator->hasPages())
@php $pg = budgetra_pager($paginator); $pagerPages = $pg['pages']; $pagerCurrent = $pg['current']; $pagerStep = $pg['step']; $pagerNum = $pg['num']; $pagerOn = $pg['on']; $pagerOff = $pg['off']; $pagerDead = $pg['dead']; @endphp
<nav class="tab-pager" role="navigation" aria-label="Pages">
    @if ($paginator->onFirstPage())
        <span style="{{ $pagerStep . $pagerDead }}" aria-disabled="true"><i class="fa-solid fa-chevron-left" style="font-size:11px;"></i> Prev</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="{{ $pagerStep }}cursor:pointer;"><i class="fa-solid fa-chevron-left" style="font-size:11px;"></i> Prev</a>
    @endif

    @foreach ($pagerPages as $p)
        @if ($p === '…')
            <span class="tab-pager-gap">&hellip;</span>
        @elseif ($p === $pagerCurrent)
            <span style="{{ $pagerNum . $pagerOn }}" aria-current="page">{{ $p }}</span>
        @else
            <a href="{{ $paginator->url($p) }}" style="{{ $pagerNum . $pagerOff }}">{{ $p }}</a>
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="{{ $pagerStep }}cursor:pointer;">Next <i class="fa-solid fa-chevron-right" style="font-size:11px;"></i></a>
    @else
        <span style="{{ $pagerStep . $pagerDead }}" aria-disabled="true">Next <i class="fa-solid fa-chevron-right" style="font-size:11px;"></i></span>
    @endif
</nav>
@endif
