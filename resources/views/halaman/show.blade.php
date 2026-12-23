<x-app :title="$p->judul">
  @if (auth()->user()->hasRole('admin'))<div class="flex justify-end no-print"><a href="{{ route('halaman.edit', $p) }}" class="btn"><x-icon name="pencil" class="w-4 h-4" /> Ubah halaman</a></div>@endif
  <article class="card card-body max-w-4xl prose-finstb">{!! $html !!}</article>
</x-app>
