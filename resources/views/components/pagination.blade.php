@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-3 px-5 py-3 border-t border-slate-100 dark:border-slate-800 text-sm">
  <div class="text-slate-500">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ number_format($paginator->total(), 0, ',', '.') }}</div>
  <div class="flex gap-1">
    @if ($paginator->onFirstPage())<span class="btn btn-sm opacity-40">‹</span>@else<a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}">‹</a>@endif
    @foreach ($elements as $el)
      @if (is_string($el))<span class="btn btn-sm opacity-40">…</span>@endif
      @if (is_array($el))
        @foreach ($el as $page => $url)
          @if ($page == $paginator->currentPage())<span class="btn btn-sm bg-brand-600 border-brand-600 text-white">{{ $page }}</span>
          @else<a class="btn btn-sm" href="{{ $url }}">{{ $page }}</a>@endif
        @endforeach
      @endif
    @endforeach
    @if ($paginator->hasMorePages())<a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}">›</a>@else<span class="btn btn-sm opacity-40">›</span>@endif
  </div>
</nav>
@endif
