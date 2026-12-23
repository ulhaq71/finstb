<?php

use App\Models\AuditLog;
use App\Services\Settings;

if (!function_exists('rupiah')) {
    function rupiah($n): string { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }
}

if (!function_exists('rupiah_singkat')) {
    /** Rp 1,2 M / Rp 350 jt — untuk kartu statistik & grafik. */
    function rupiah_singkat($n): string
    {
        $n = (int) $n; $a = abs($n);
        if ($a >= 1_000_000_000) return 'Rp ' . number_format($n / 1_000_000_000, 1, ',', '.') . ' M';
        if ($a >= 1_000_000) return 'Rp ' . number_format($n / 1_000_000, 1, ',', '.') . ' jt';
        if ($a >= 1_000) return 'Rp ' . number_format($n / 1_000, 0, ',', '.') . ' rb';
        return rupiah($n);
    }
}

if (!function_exists('parse_rupiah')) {
    function parse_rupiah(?string $s): int { return (int) preg_replace('/\D/', '', (string) $s); }
}

if (!function_exists('tgl')) {
    function tgl($d, string $fmt = 'd/m/Y'): string
    {
        if (!$d) return '-';
        try { return \Illuminate\Support\Carbon::parse($d)->format($fmt); } catch (\Throwable) { return '-'; }
    }
}

if (!function_exists('tgl_panjang')) {
    function tgl_panjang($d): string
    {
        if (!$d) return '-';
        return \Illuminate\Support\Carbon::parse($d)->locale('id')->translatedFormat('j F Y');
    }
}

if (!function_exists('pct')) {
    function pct($a, $b): float { return $b > 0 ? round($a / $b * 100, 1) : 0.0; }
}

if (!function_exists('setting')) {
    function setting(string $key, $default = null) { return app(Settings::class)->get($key, $default); }
}

if (!function_exists('audit')) {
    function audit(string $aksi, ?string $detail = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(), 'aksi' => $aksi, 'detail' => $detail ? mb_substr($detail, 0, 500) : null,
            'ip' => request()->ip(), 'created_at' => now(),
        ]);
    }
}

if (!function_exists('add_months')) {
    function add_months(string $date, int $m): string
    {
        [$y, $mo, $d] = array_map('intval', explode('-', $date));
        $t = $mo - 1 + $m;
        $y += intdiv($t, 12); $mo = $t % 12 + 1;
        $d = min($d, (int) date('t', mktime(0, 0, 0, $mo, 1, $y)));
        return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }
}

if (!function_exists('wa_number')) {
    function wa_number(?string $hp): ?string
    {
        $d = preg_replace('/\D/', '', (string) $hp);
        if ($d === '') return null;
        if (str_starts_with($d, '0')) $d = '62' . substr($d, 1);
        elseif (str_starts_with($d, '8')) $d = '62' . $d;
        return (strlen($d) >= 10 && strlen($d) <= 15) ? $d : null;
    }
}

if (!function_exists('wa_link')) {
    function wa_link(string $number, string $text): string { return 'https://wa.me/' . $number . '?text=' . rawurlencode($text); }
}

if (!function_exists('wa_template')) {
    function wa_template(string $key, array $vars): string
    {
        $tpl = (string) setting('wa_' . $key, '');
        $vars += ['kampus' => setting('campus_name', '')];
        foreach ($vars as $k => $v) $tpl = str_replace('{' . $k . '}', (string) $v, $tpl);
        return $tpl;
    }
}

if (!function_exists('csv_cell')) {
    /** Netralkan injeksi formula pada ekspor CSV/Excel. */
    function csv_cell($v): string
    {
        $s = (string) $v;
        return ($s !== '' && strpos("=+-@\t\r", $s[0]) !== false) ? "'" . $s : $s;
    }
}

if (!function_exists('bulan_nama')) {
    function bulan_nama(int $i, bool $panjang = false): string
    {
        $p = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $s = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $panjang ? $p[$i] : $s[$i];
    }
}

if (!function_exists('like_escape')) {
    function like_escape(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }
}

if (!function_exists('terbilang')) {
    /** Angka ke kata (Bahasa Indonesia) untuk kuitansi. */
    function terbilang(int $n): string
    {
        $h = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($n < 12) return $h[$n];
        if ($n < 20) return terbilang($n - 10) . ' belas';
        if ($n < 100) return trim(terbilang(intdiv($n, 10)) . ' puluh ' . terbilang($n % 10));
        if ($n < 200) return trim('seratus ' . terbilang($n - 100));
        if ($n < 1000) return trim(terbilang(intdiv($n, 100)) . ' ratus ' . terbilang($n % 100));
        if ($n < 2000) return trim('seribu ' . terbilang($n - 1000));
        if ($n < 1000000) return trim(terbilang(intdiv($n, 1000)) . ' ribu ' . terbilang($n % 1000));
        if ($n < 1000000000) return trim(terbilang(intdiv($n, 1000000)) . ' juta ' . terbilang($n % 1000000));
        if ($n < 1000000000000) return trim(terbilang(intdiv($n, 1000000000)) . ' miliar ' . terbilang($n % 1000000000));
        return trim(terbilang(intdiv($n, 1000000000000)) . ' triliun ' . terbilang($n % 1000000000000));
    }
}

if (!function_exists('logo_path')) {
    /** Path absolut file logo yang diunggah di Pengaturan, atau null bila belum ada. */
    function logo_path(): ?string
    {
        $p = (string) setting('logo');
        if ($p === '' || !str_starts_with($p, 'branding/')) return null;
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        return $disk->exists($p) ? $disk->path($p) : null;
    }
}

if (!function_exists('logo_url')) {
    function logo_url(): ?string
    {
        return logo_path() ? route('logo', ['v' => substr(md5((string) setting('logo')), 0, 10)]) : null;
    }
}

if (!function_exists('logo_data_uri')) {
    /** Logo sebagai data URI, untuk PDF (dompdf tidak mengambil gambar lewat URL). */
    function logo_data_uri(): ?string
    {
        $f = logo_path();
        if (!$f) return null;
        $mime = match (strtolower(pathinfo($f, PATHINFO_EXTENSION))) { 'png' => 'image/png', 'webp' => 'image/webp', default => 'image/jpeg' };
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($f));
    }
}
