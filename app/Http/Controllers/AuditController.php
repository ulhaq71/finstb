<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Export;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $r)
    {
        $q = AuditLog::with('user')
            ->when($r->filled('aksi'), fn ($x) => $x->where('aksi', $r->aksi))
            ->when($r->filled('q'), fn ($x) => $x->where('detail', 'like', like_escape($r->q)))
            ->when($r->filled('dari'), fn ($x) => $x->where('created_at', '>=', $r->dari . ' 00:00:00'))
            ->when($r->filled('sampai'), fn ($x) => $x->where('created_at', '<=', $r->sampai . ' 23:59:59'))
            ->orderByDesc('id');
        if ($f = Export::format()) {
            return Export::table($f, 'audit_' . date('Ymd'), 'Jejak Audit', ['Waktu', 'Pengguna', 'Aksi', 'Detail', 'IP'],
                $q->limit(20000)->get()->map(fn ($a) => [$a->created_at?->format('d/m/Y H:i:s'), $a->user->username ?? '-', $a->aksi, $a->detail, $a->ip])->all());
        }
        return view('audit.index', ['rows' => $q->paginate(30)->withQueryString(), 'aksi' => AuditLog::distinct()->orderBy('aksi')->pluck('aksi')]);
    }
}
