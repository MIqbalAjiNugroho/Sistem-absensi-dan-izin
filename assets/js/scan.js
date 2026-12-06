
let scanner = null;
let sedangMemproses = false;

const tombolMulai = document.getElementById('btn-mulai');
const tombolStop = document.getElementById('btn-stop');
const hasil = document.getElementById('hasil');

// Menampilkan pesan
function tampilkanPesan(pesan, sukses) {
    hasil.hidden = false;
    hasil.className = sukses
        ? 'alert alert-success mt-3'
        : 'alert alert-danger mt-3';

    hasil.textContent = pesan;
}

// Memulai kamera
async function mulaiScan() {
    if (!window.Html5Qrcode) {
        tampilkanPesan('Library QR Scanner gagal dimuat.', false);
        return;
    }

    scanner = new Html5Qrcode('reader');

    try {
        await scanner.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: { width: 250, height: 250 }
            },
            async (decodedText) => {
                if (sedangMemproses) return;

                sedangMemproses = true;

                await hentikanScan();

                tampilkanPesan(
                    'QR terbaca. Sedang mengambil lokasi...',
                    true
                );

                ambilLokasiDanKirim(decodedText);
            }
        );

        tombolMulai.disabled = true;
        tombolStop.disabled = false;

    } catch (error) {
        scanner = null;
        tampilkanPesan(
            'Tidak dapat membuka kamera. Pastikan izin kamera diberikan dan akses menggunakan localhost atau HTTPS.',
            false
        );
    }
}

// Menghentikan kamera
async function hentikanScan() {
    if (scanner && scanner.isScanning) {
        try {
            await scanner.stop();
            scanner.clear();
        } catch (error) {
            console.error(error);
        }
    }

    tombolMulai.disabled = false;
    tombolStop.disabled = true;
}

// Mengambil lokasi GPS
function ambilLokasiDanKirim(kodeQR) {
    if (!navigator.geolocation) {
        tampilkanPesan('Browser tidak mendukung GPS.', false);
        sedangMemproses = false;
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (posisi) => {
            kirimAbsensi(
                kodeQR,
                posisi.coords.latitude,
                posisi.coords.longitude
            );
        },
        (error) => {
            tampilkanPesan(
                'Lokasi tidak dapat diakses. Aktifkan GPS dan izinkan akses lokasi.',
                false
            );

            sedangMemproses = false;
        },
        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }
    );
}

// Mengirim data ke PHP
async function kirimAbsensi(kodeQR, latitude, longitude) {
    const data = new FormData();

    data.append('aksi', 'absensi');
    data.append('kode', kodeQR);
    data.append('latitude', latitude);
    data.append('longitude', longitude);
    data.append('csrf', CSRF_TOKEN);

    try {
        const response = await fetch(URL_PROSES, {
            method: 'POST',
            body: data,
            credentials: 'same-origin'
        });

        const hasilJSON = await response.json();

        tampilkanPesan(
            hasilJSON.pesan,
            hasilJSON.status
        );

    } catch (error) {
        tampilkanPesan(
            'Terjadi kesalahan saat menghubungi server.',
            false
        );
    } finally {
        sedangMemproses = false;
    }
}

// Event tombol
tombolMulai.addEventListener('click', mulaiScan);
tombolStop.addEventListener('click', hentikanScan);

