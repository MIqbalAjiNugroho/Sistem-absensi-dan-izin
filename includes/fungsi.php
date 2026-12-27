<?php
// Fungsi bantu yang dipakai di banyak halaman
// Akses: internal

// Amankan teks sebelum ditampilkan di HTML
function h($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Alamat dashboard sesuai peran. $root = awalan folder ('' atau '../')
function url_dashboard($peran, $root = '')
{
    return $root . ($peran === 'admin' ? 'admin/dashboard.php' : 'karyawan/dashboard.php');
}

// Pindah halaman lalu hentikan skrip
function redirect($alamat)
{
    header('Location: ' . $alamat);
    exit;
}

// Daftar menu: [teks, alamat, ikon, keterangan]. Alamat tanpa garis miring di depan.
function daftar_menu($peran)
{
    if ($peran === 'admin') {
        return [
            ['Data Karyawan',    'admin/karyawan.php',         '👥', 'Kelola akun karyawan'],
            ['QR Absensi',       'admin/qr.php',               '🔳', 'Buat QR harian'],
            ['Persetujuan Izin', 'admin/izin_persetujuan.php', '✅', 'Setujui atau tolak izin'],
            ['Rekap Absensi',    'admin/rekap.php',            '📊', 'Laporan per bulan'],
            ['Kalender Libur',   'admin/kalender_libur.php',   '📅', 'Atur hari libur'],
            ['Koreksi Absensi',   'admin/koreksi.php',          '✏️', 'Ubah catatan absensi'],
            ['Pengaturan',       'admin/pengaturan.php',       '⚙️', 'Lokasi, radius, jam kerja'],
        ];
    }
    return [
        ['Scan Absen',      'karyawan/scan.php',        '📷', 'Absen masuk dan pulang'],
        ['Riwayat Absensi', 'karyawan/riwayat.php',     '🕘', 'Lihat catatan kehadiran'],
        ['Pengajuan Izin',  'karyawan/izin_ajukan.php', '📝', 'Ajukan izin dan pantau statusnya'],
        ['Izin Saya',      'karyawan/izin_saya.php',   '📄', 'Lihat riwayat izin yang diajukan'],
    ];
}

// ---------- Ringkasan kehadiran (dipakai dashboard karyawan) ----------
// Aturan hitung:
//   - Hari kerja  = Senin-Jumat yang bukan hari libur (tabel kalender_libur)
//   - Hadir       = ada jam_masuk di tabel absensi pada hari kerja
//   - Izin        = izin berstatus 'disetujui' pada hari kerja yang tidak hadir
//   - Alpa        = hari kerja yang sudah lewat, tidak hadir dan tidak izin
//   - Persentase  = hadir / seluruh hari kerja bulan ini
//   - Terlambat   = hari hadir dengan status_masuk 'terlambat' (tetap dihitung hadir)

function nama_bulan_id($nomor)
{
    $nama = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
             'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $nama[(int) $nomor];
}

function ringkasan_kehadiran(PDO $pdo, $id_karyawan, ?DateTimeImmutable $hari_ini = null)
{
    $hari_ini = $hari_ini ?? new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
    $awal  = $hari_ini->modify('first day of this month');
    $akhir = $hari_ini->modify('last day of this month');
    $f   = 'Y-m-d';
    $kini = $hari_ini->format($f);

    // 1. Hari libur bulan ini
    $stmt = $pdo->prepare('SELECT tanggal FROM kalender_libur WHERE tanggal BETWEEN ? AND ?');
    $stmt->execute([$awal->format($f), $akhir->format($f)]);
    $libur = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

    // Tanggal karyawan mulai bekerja
    $stmt = $pdo->prepare('SELECT tanggal_masuk FROM karyawan WHERE id_karyawan = ?');
    $stmt->execute([$id_karyawan]);
    $mulai_kerja = (string) $stmt->fetchColumn();

    // 2. Hari kerja = Senin-Jumat yang bukan libur, sejak tanggal masuk
    $hari_kerja = [];
    for ($d = $awal; $d <= $akhir; $d = $d->modify('+1 day')) {
        if ($d->format($f) >= $mulai_kerja && (int) $d->format('N') <= 5 && !isset($libur[$d->format($f)])) {
            $hari_kerja[$d->format($f)] = true;
        }
    }

    // 3. Hari hadir (+ terlambat)
    $stmt = $pdo->prepare('SELECT tanggal, status_masuk FROM absensi
                           WHERE id_karyawan = ? AND tanggal BETWEEN ? AND ? AND jam_masuk IS NOT NULL');
    $stmt->execute([$id_karyawan, $awal->format($f), $akhir->format($f)]);
    $hadir = [];
    $terlambat = 0;
    foreach ($stmt->fetchAll() as $r) {
        if (isset($hari_kerja[$r['tanggal']])) {
            $hadir[$r['tanggal']] = true;
            if ($r['status_masuk'] === 'terlambat') {
                $terlambat++;
            }
        }
    }

    // 4. Hari izin (hanya yang disetujui, dan tidak bertabrakan dengan hari hadir)
    $stmt = $pdo->prepare("SELECT tanggal_mulai, tanggal_selesai FROM izin
                           WHERE id_karyawan = ? AND status = 'disetujui'
                             AND tanggal_mulai <= ? AND tanggal_selesai >= ?");
    $stmt->execute([$id_karyawan, $akhir->format($f), $awal->format($f)]);
    $izin = [];
    foreach ($stmt->fetchAll() as $r) {
        $mulai   = max(new DateTimeImmutable($r['tanggal_mulai'], $hari_ini->getTimezone()), $awal);
        $selesai = min(new DateTimeImmutable($r['tanggal_selesai'], $hari_ini->getTimezone()), $akhir);
        for ($d = $mulai; $d <= $selesai; $d = $d->modify('+1 day')) {
            $k = $d->format($f);
            if (isset($hari_kerja[$k]) && !isset($hadir[$k])) {
                $izin[$k] = true;
            }
        }
    }

    // 5. Alpa = hari kerja yang sudah lewat, tidak hadir dan tidak izin
    $alpa = 0;
    foreach ($hari_kerja as $k => $_) {
        if ($k < $kini && !isset($hadir[$k]) && !isset($izin[$k])) {
            $alpa++;
        }
    }

    $total = count($hari_kerja);

    // 6. Absensi hari ini
    $stmt = $pdo->prepare('SELECT jam_masuk, jam_keluar, status_masuk, status_keluar
                           FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
    $stmt->execute([$id_karyawan, $kini]);
    $baris = $stmt->fetch() ?: [];

    return [
        'bulan'      => nama_bulan_id($hari_ini->format('n')) . ' ' . $hari_ini->format('Y'),
        'tanggal'    => $hari_ini->format('d') . ' ' . nama_bulan_id($hari_ini->format('n')) . ' ' . $hari_ini->format('Y'),
        'hari_kerja' => $total,
        'hadir'      => count($hadir),
        'izin'       => count($izin),
        'alpa'       => $alpa,
        'terlambat'  => $terlambat,
        'persen'     => $total > 0 ? (int) round(count($hadir) / $total * 100) : 0,
        'hari'       => [
            'hari_kerja'    => isset($hari_kerja[$kini]),
            'izin'          => isset($izin[$kini]),
            'masuk'         => !empty($baris['jam_masuk'])  ? substr($baris['jam_masuk'], 0, 5)  : null,
            'keluar'        => !empty($baris['jam_keluar']) ? substr($baris['jam_keluar'], 0, 5) : null,
            'status_masuk'  => $baris['status_masuk'] ?? null,
            'status_keluar' => $baris['status_keluar'] ?? null,
        ],
    ];
}