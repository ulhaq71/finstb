@props(['params' => []])
<div class="inline-flex rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden" x-data>
  @foreach (['xlsx' => 'Excel', 'pdf' => 'PDF', 'csv' => 'CSV'] as $f => $l)
    <a href="{{ request()->fullUrlWithQuery(array_merge($params, ['export' => $f, 'page' => null])) }}" class="px-3 py-2 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 no-underline {{ !$loop->first ? 'border-l border-slate-200 dark:border-slate-700' : '' }}">
      @if ($loop->first)<x-icon name="download" class="w-3.5 h-3.5 inline -mt-0.5" />@endif {{ $l }}
    </a>
  @endforeach
</div>
