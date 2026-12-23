{{-- Form menu (tambah / ubah). $m = Menu|null, $groups, $routes, $pages, $icons, $roles --}}
@php($m = $m ?? null)
@php($isSys = $m?->sistem)
<div x-data="{ tipe: '{{ old('tipe', $m->tipe ?? ($asGroup ?? false ? 'group' : 'route')) }}', icon: '{{ $m->icon ?? 'document' }}' }" class="space-y-4">
  <div @class(["grid gap-4", "sm:grid-cols-2" => !($narrow ?? false)])>
    <div><label class="label">Label</label><input name="label" value="{{ $m->label ?? '' }}" class="input" required maxlength="80"></div>
    <div><label class="label">Jenis</label>
      <select name="tipe" x-model="tipe" class="input" @disabled($isSys)>
        <option value="group">Grup (judul bagian)</option><option value="route">Halaman Finstb</option><option value="page">Halaman kustom</option><option value="url">Tautan luar (URL)</option>
      </select>
      @if ($isSys)<input type="hidden" name="tipe" value="{{ $m->tipe }}"><p class="hint">Menu bawaan: jenis & tujuan tidak dapat diubah.</p>@endif
    </div>
  </div>
  <div x-show="tipe !== 'group'" @class(["grid gap-4", "sm:grid-cols-2" => !($narrow ?? false)])>
    <div><label class="label">Di dalam grup</label><select name="parent_id" class="input">@foreach ($groups as $g)<option value="{{ $g->id }}" @selected(($m->parent_id ?? null) == $g->id)>{{ $g->label }}</option>@endforeach</select></div>
    <div>
      <label class="label">Tujuan</label>
      @if ($isSys)
        <input type="hidden" name="target" value="{{ $m->target }}"><div class="input bg-slate-50 dark:bg-slate-800">{{ $routes[$m->target] ?? $m->target }}</div>
      @else
        <select x-show="tipe === 'route'" :disabled="tipe !== 'route'" name="target" class="input">@foreach ($routes as $k => $v)<option value="{{ $k }}" @selected(($m->target ?? '') === $k)>{{ $v }}</option>@endforeach</select>
        <select x-show="tipe === 'page'" x-cloak :disabled="tipe !== 'page'" name="target" class="input">@forelse ($pages as $p)<option value="{{ $p->slug }}" @selected(($m->target ?? '') === $p->slug)>{{ $p->judul }}</option>@empty<option value="">— buat halaman kustom dulu —</option>@endforelse</select>
        <input x-show="tipe === 'url'" x-cloak :disabled="tipe !== 'url'" name="target" value="{{ ($m->tipe ?? '') === 'url' ? $m->target : '' }}" class="input" placeholder="https://siakad.kampus.ac.id">
      @endif
    </div>
  </div>
  <div x-show="tipe !== 'group'">
    <label class="label">Ikon</label>
    <input type="hidden" name="icon" :value="icon">
    <div class="flex flex-wrap gap-1.5">
      @foreach ($icons as $ic)
        <button type="button" @click="icon='{{ $ic }}'" :class="icon === '{{ $ic }}' ? 'ring-2 ring-brand-500 bg-brand-50 dark:bg-brand-900/40' : ''" class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800" title="{{ $ic }}"><x-icon :name="$ic" class="w-4 h-4" /></button>
      @endforeach
    </div>
  </div>
  <div>
    <label class="label">Tampil untuk peran <span class="font-normal text-slate-400">(tidak dicentang = semua peran)</span></label>
    <div class="flex flex-wrap gap-4">@foreach ($roles as $k => $v)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $k }}" class="rounded text-brand-600" @checked(in_array($k, $m->roles ?? [], true))> {{ $v }}</label>@endforeach</div>
    <p class="hint">Menu ke halaman Finstb tetap hanya muncul bagi peran yang berhak membuka halaman itu.</p>
  </div>
  <div class="flex flex-wrap gap-5">
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" class="rounded text-brand-600" @checked($m->aktif ?? true)> Tampilkan</label>
    <label x-show="tipe === 'url'" class="flex items-center gap-2 text-sm"><input type="checkbox" name="tab_baru" value="1" class="rounded text-brand-600" @checked($m->tab_baru ?? true)> Buka di tab baru</label>
  </div>
</div>
