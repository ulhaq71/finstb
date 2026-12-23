<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use App\Services\MenuDefaults;
use App\View\Icons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/** Kelola menu sidebar: tambah grup/menu, ubah urutan, ikon, peran, sembunyikan. */
class MenuController extends Controller
{
    public function index()
    {
        return view('menu.index', [
            'groups' => Menu::whereNull('parent_id')->with('children')->orderBy('urutan')->get(),
            'routes' => MenuDefaults::routeOptions(),
            'pages' => Page::orderBy('judul')->get(),
            'icons' => array_keys(Icons::PATHS),
            'roles' => User::ROLES,
        ]);
    }

    private function rules(Request $r): array
    {
        $tipe = $r->input('tipe');
        return [
            'parent_id' => ['nullable', Rule::exists('menus', 'id')->whereNull('parent_id')],
            'label' => 'required|max:80',
            'icon' => ['nullable', Rule::in(array_keys(Icons::PATHS))],
            'tipe' => 'required|in:group,route,url,page',
            'target' => match ($tipe) {
                'route' => ['required', Rule::in(array_keys(MenuDefaults::routeOptions()))],
                'url' => ['required', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
                'page' => ['required', Rule::exists('pages', 'slug')],
                default => ['nullable'],
            },
            'roles' => 'nullable|array', 'roles.*' => Rule::in(array_keys(User::ROLES)),
        ];
    }

    private function bersihkan(Request $r, array $d): array
    {
        if ($d['tipe'] === 'group') { $d['parent_id'] = null; $d['target'] = null; }
        elseif (empty($d['parent_id'])) abort(422, 'Menu harus berada di dalam grup.');
        $d['roles'] = !empty($d['roles']) && count($d['roles']) < count(User::ROLES) ? array_values($d['roles']) : null;
        $d['tab_baru'] = $r->boolean('tab_baru');
        $d['aktif'] = $r->has('aktif') ? $r->boolean('aktif') : true;
        return $d;
    }

    public function store(Request $r)
    {
        $d = $this->bersihkan($r, $r->validate($this->rules($r), [], ['target' => 'tujuan']));
        $d['urutan'] = (int) Menu::where('parent_id', $d['parent_id'])->max('urutan') + 10;
        $m = Menu::create($d);
        $this->flush();
        audit('menu_tambah', $m->label);
        return back()->with('ok', ($m->tipe === 'group' ? 'Grup' : 'Menu') . " \"{$m->label}\" ditambahkan.");
    }

    public function update(Request $r, Menu $menu)
    {
        $d = $this->bersihkan($r, $r->validate($this->rules($r), [], ['target' => 'tujuan']));
        if ($menu->sistem) {
            // Menu bawaan: jenis & tujuan tetap agar fitur inti tidak hilang; label, ikon, grup, peran, status boleh diubah.
            unset($d['tipe'], $d['target']);
            if ($menu->tipe === 'group') unset($d['parent_id']);
        }
        if ($menu->tipe === 'group' && ($d['tipe'] ?? 'group') !== 'group' && $menu->children()->exists()) return back()->with('err', 'Grup masih berisi menu.');
        if (isset($d['parent_id']) && $d['parent_id'] != $menu->parent_id) $d['urutan'] = (int) Menu::where('parent_id', $d['parent_id'])->max('urutan') + 10;
        $menu->update($d);
        $this->flush();
        audit('menu_ubah', $menu->label);
        return back()->with('ok', "Menu \"{$menu->label}\" diperbarui.");
    }

    public function destroy(Menu $menu)
    {
        if ($menu->sistem) return back()->with('err', 'Menu bawaan tidak dapat dihapus. Nonaktifkan saja untuk menyembunyikannya.');
        if ($menu->children()->where('sistem', true)->exists()) return back()->with('err', 'Grup berisi menu bawaan. Pindahkan menu tersebut terlebih dahulu.');
        $menu->delete();
        $this->flush();
        audit('menu_hapus', $menu->label);
        return back()->with('ok', 'Menu dihapus.');
    }

    public function geser(Menu $menu, string $arah)
    {
        $sib = Menu::where('parent_id', $menu->parent_id)->orderBy('urutan')->orderBy('id')->get()->values();
        $i = $sib->search(fn ($m) => $m->id === $menu->id);
        $j = $arah === 'naik' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < $sib->count()) {
            $tmp = $sib[$i]; $sib[$i] = $sib[$j]; $sib[$j] = $tmp;
            foreach ($sib as $k => $m) $m->update(['urutan' => ($k + 1) * 10]);
            $this->flush();
        }
        return back();
    }

    public function reset()
    {
        MenuDefaults::seed(true);
        audit('menu_reset');
        return back()->with('ok', 'Menu dikembalikan ke susunan bawaan. Menu tambahan Anda telah dihapus.');
    }

    private function flush(): void { Cache::forget('finstb.menus'); }
}
