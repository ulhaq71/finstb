<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Halaman kustom (Markdown) yang bisa ditautkan dari menu, mis. SOP keuangan, info rekening pembayaran, FAQ. */
class PageController extends Controller
{
    public function show(string $slug)
    {
        $p = Page::where('slug', $slug)->where('aktif', true)->firstOrFail();
        if (!$p->bolehUntuk($this->user()->role)) abort(403);
        $html = Str::markdown((string) $p->konten, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        return view('halaman.show', compact('p', 'html'));
    }

    public function index() { return view('halaman.index', ['rows' => Page::orderBy('judul')->get()]); }
    public function create() { return view('halaman.form', ['p' => new Page(['aktif' => true]), 'roles' => User::ROLES]); }
    public function edit(Page $page) { return view('halaman.form', ['p' => $page, 'roles' => User::ROLES]); }

    public function store(Request $r)
    {
        $d = $this->valid($r, new Page());
        $p = Page::create($d);
        if ($r->boolean('tambah_menu') && ($g = (int) $r->grup)) {
            Menu::create(['parent_id' => $g, 'label' => mb_substr($p->judul, 0, 80), 'icon' => 'document', 'tipe' => 'page', 'target' => $p->slug,
                'roles' => $p->roles, 'urutan' => (int) Menu::where('parent_id', $g)->max('urutan') + 10]);
            Cache::forget('finstb.menus');
        }
        audit('halaman_tambah', $p->slug);
        return redirect()->route('halaman.show', $p->slug)->with('ok', 'Halaman dibuat.');
    }

    public function update(Request $r, Page $page)
    {
        $old = $page->slug;
        $page->update($this->valid($r, $page));
        if ($old !== $page->slug) Menu::where('tipe', 'page')->where('target', $old)->update(['target' => $page->slug]);
        Cache::forget('finstb.menus');
        audit('halaman_ubah', $page->slug);
        return redirect()->route('halaman.show', $page->slug)->with('ok', 'Halaman diperbarui.');
    }

    public function destroy(Page $page)
    {
        Menu::where('tipe', 'page')->where('target', $page->slug)->delete();
        $page->delete();
        Cache::forget('finstb.menus');
        audit('halaman_hapus', $page->slug);
        return redirect()->route('halaman.index')->with('ok', 'Halaman dan tautan menunya dihapus.');
    }

    private function valid(Request $r, Page $p): array
    {
        $r->merge(['slug' => Str::slug($r->slug ?: $r->judul)]);
        $d = $r->validate([
            'judul' => 'required|max:150',
            'slug' => ['required', 'max:80', Rule::unique('pages')->ignore($p->id)],
            'konten' => 'nullable|max:100000',
            'roles' => 'nullable|array', 'roles.*' => Rule::in(array_keys(User::ROLES)),
        ]);
        $d['roles'] = !empty($d['roles']) && count($d['roles']) < count(User::ROLES) ? array_values($d['roles']) : null;
        $d['aktif'] = $r->boolean('aktif');
        return $d;
    }
}
