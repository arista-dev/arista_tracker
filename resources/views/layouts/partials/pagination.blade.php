{{-- Usage: @include('layouts.partials.pagination', ['paginator' => $rows, 'label' => 'tracking']) --}}
<div class="card-footer d-flex align-items-center flex-wrap gap-2">
    <p class="m-0 text-secondary">
        @if ($paginator->total() > 0)
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label ?? 'data' }}
        @else
            Tidak ada {{ $label ?? 'data' }}
        @endif
    </p>
    @if ($paginator->lastPage() > 1)
        @php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
            $from = max(1, $current - 2);
            $to = min($last, $current + 2);
        @endphp
        <ul class="pagination m-0 ms-auto">
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link" href="{{ $paginator->previousPageUrl() ?? '#' }}" aria-label="Previous"><i class="ti ti-chevron-left"></i></a>
            </li>
            @if ($from > 1)
                <li class="page-item"><a class="page-link" href="{{ $paginator->url(1) }}">1</a></li>
                @if ($from > 2)
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                @endif
            @endif
            @for ($p = $from; $p <= $to; $p++)
                <li class="page-item {{ $p === $current ? 'active' : '' }}"><a class="page-link" href="{{ $paginator->url($p) }}">{{ $p }}</a></li>
            @endfor
            @if ($to < $last)
                @if ($to < $last - 1)
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                @endif
                <li class="page-item"><a class="page-link" href="{{ $paginator->url($last) }}">{{ $last }}</a></li>
            @endif
            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                <a class="page-link" href="{{ $paginator->nextPageUrl() ?? '#' }}" aria-label="Next"><i class="ti ti-chevron-right"></i></a>
            </li>
        </ul>
    @endif
</div>
