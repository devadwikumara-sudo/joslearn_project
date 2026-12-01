@if ($paginator->hasPages())
    <nav class="alumni-pagination" role="navigation" aria-label="Navigasi halaman alumni">
        <p class="alumni-pagination-summary">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
            dari <strong>{{ $paginator->total() }}</strong> data
        </p>

        <div class="alumni-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="alumni-pagination-control alumni-pagination-disabled" aria-disabled="true" aria-label="Tidak ada halaman sebelumnya">
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <path d="m12.5 4.5-5 5.5 5 5.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    </svg>
                </span>
            @else
                <a class="alumni-pagination-control" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" title="Sebelumnya">
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <path d="m12.5 4.5-5 5.5 5 5.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    </svg>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="alumni-pagination-ellipsis" aria-hidden="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" aria-label="Halaman {{ $page }}">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="alumni-pagination-control" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" title="Berikutnya">
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <path d="m7.5 4.5 5 5.5-5 5.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    </svg>
                </a>
            @else
                <span class="alumni-pagination-control alumni-pagination-disabled" aria-disabled="true" aria-label="Tidak ada halaman berikutnya">
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <path d="m7.5 4.5 5 5.5-5 5.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/>
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
