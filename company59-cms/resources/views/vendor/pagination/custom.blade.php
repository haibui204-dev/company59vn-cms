@if ($paginator->hasPages())
    <div class="project-page-dots" style="margin-top: 2rem; display: flex; justify-content: center; align-items: center; gap: 0.5rem; list-style: none; padding: 0;">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span class="project-dot" style="background: rgba(0, 75, 147, 0.1); width: 34px; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: rgba(0, 75, 147, 0.4); cursor: not-allowed; height: 34px;">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="project-dot" aria-label="Trang trước" style="background: rgba(0, 75, 147, 0.1); width: 34px; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: var(--blue-primary); height: 34px; text-decoration: none;">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </a>
        @endif

        {{-- Pagination Elements --}}
        @foreach ($elements as $element)
            {{-- "Three Dots" Separator --}}
            @if (is_string($element))
                <span class="project-dot" style="background: transparent; color: var(--blue-primary); font-weight: bold;">{{ $element }}</span>
            @endif

            {{-- Array Of Links --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="project-dot active" style="width: 34px; height: 34px; border-radius: 4px; background: var(--blue-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold;">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="project-dot" style="width: 34px; height: 34px; border-radius: 4px; background: rgba(0, 75, 147, 0.1); color: var(--blue-primary); display: flex; align-items: center; justify-content: center; text-decoration: none; font-weight: bold;">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="project-dot" aria-label="Trang sau" style="background: rgba(0, 75, 147, 0.1); width: 34px; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: var(--blue-primary); height: 34px; text-decoration: none;">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </a>
        @else
            <span class="project-dot" style="background: rgba(0, 75, 147, 0.1); width: 34px; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: rgba(0, 75, 147, 0.4); cursor: not-allowed; height: 34px;">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </span>
        @endif
    </div>
@endif
