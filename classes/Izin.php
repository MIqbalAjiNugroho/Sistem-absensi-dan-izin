<?php
class Izin
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function ajukan(int $idKaryawan, string $jenis, string $mulai, string $selesai, string $alasan, ?string $bukti): void
    {
        $this->pdo->prepare('INSERT INTO izin (id_karyawan, jenis_izin, tanggal_mulai, tanggal_selesai, alasan, bukti_file)
                             VALUES (?, ?, ?, ?, ?, ?)')
                  ->execute([$idKaryawan, $jenis, $mulai, $selesai, $alasan, $bukti]);
    }

    public function proses(int $idIzin, string $status, string $catatan, int $idAdmin): bool
    {
        $q = $this->pdo->prepare("UPDATE izin
                                  SET status = ?, catatan_admin = ?, id_admin = ?, tanggal_diproses = NOW()
                                  WHERE id_izin = ? AND status = 'menunggu'");
        $q->execute([$status, $catatan, $idAdmin, $idIzin]);
        return $q->rowCount() > 0;
    }
}
