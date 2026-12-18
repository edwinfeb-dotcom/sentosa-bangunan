@if ($paginator->hasPages())
    @php
        $jumpInputId = 'sb-page-jump-' . substr(md5((string) url()->current() . '-' . $paginator->getPageName()), 0, 8);
        $formAction = request()->routeIs('catalog.index')
            ? route('catalog.index') . '#katalog-produk'
            : url()->current();
    @endphp
    <nav class="sb-pagination-wrap d-flex flex-column flex-lg-row justify-content-between align-items-center gap-3 w-100" aria-label="Navigasi halaman">
        <div class="small text-muted text-center text-lg-start">
            Menampilkan <span class="fw-semibold text-dark tabular-nums">{{ $paginator->firstItem() }}</span>
            s/d <span class="fw-semibold text-dark tabular-nums">{{ $paginator->lastItem() }}</span>
            dari <span class="fw-semibold text-dark tabular-nums">{{ $paginator->total() }}</span> data
        </div>

        <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
            {{-- Mobile compact prev / status / next --}}
            <ul class="pagination pagination-sm mb-0 d-flex d-md-none">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link">&lsaquo; Prev</span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Prev</a>
                    </li>
                @endif

                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link tabular-nums fw-semibold">
                        {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                    </span>
                </li>

                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next &rsaquo;</a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true">
                        <span class="page-link">Next &rsaquo;</span>
                    </li>
                @endif
            </ul>

            {{-- Desktop numbered pagination --}}
            <ul class="pagination pagination-sm mb-0 d-none d-md-flex flex-wrap">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.previous')">
                        <span class="page-link" aria-hidden="true">&lsaquo;</span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')">&lsaquo;</a>
                    </li>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="page-item active" aria-current="page"><span class="page-link tabular-nums">{{ $page }}</span></li>
                            @else
                                <li class="page-item"><a class="page-link tabular-nums" href="{{ $url }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')">&rsaquo;</a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.next')">
                        <span class="page-link" aria-hidden="true">&rsaquo;</span>
                    </li>
                @endif
            </ul>

            {{-- Loncat langsung ke halaman tertentu (Enter / Go) --}}
            <form method="GET" action="{{ $formAction }}" class="sb-page-jump-form d-inline-flex align-items-center gap-1 mb-0">
                @foreach (request()->except($paginator->getPageName()) as $qKey => $qVal)
                    @if (is_array($qVal))
                        @foreach ($qVal as $subKey => $subVal)
                            @if ($subVal !== null && $subVal !== '')
                                <input type="hidden" name="{{ $qKey }}[{{ $subKey }}]" value="{{ $subVal }}">
                            @endif
                        @endforeach
                    @elseif ($qVal !== null && $qVal !== '')
                        <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                    @endif
                @endforeach
                <label for="{{ $jumpInputId }}" class="small text-muted fw-semibold text-nowrap mb-0">Ke Hal.</label>
                <input id="{{ $jumpInputId }}"
                       type="number"
                       name="{{ $paginator->getPageName() }}"
                       min="1"
                       max="{{ $paginator->lastPage() }}"
                       value="{{ $paginator->currentPage() }}"
                       inputmode="numeric"
                       class="form-control form-control-sm text-center tabular-nums sb-page-jump-input"
                       aria-label="Ketik nomor halaman tujuan (1 sampai {{ $paginator->lastPage() }})">
                <span class="small text-muted tabular-nums text-nowrap">/ {{ $paginator->lastPage() }}</span>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-2">Go</button>
            </form>
        </div>
    </nav>
@endif
