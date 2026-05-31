<?php
// Matikan error display, tapi log error
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Fungsi untuk mengirim response JSON
function sendResponse($success, $message, $data = null) {
    $response = ['success' => $success, 'message' => $message];
    if ($data !== null) {
        $response['tableHtml'] = $data;
    }
    echo json_encode($response);
    exit;
}

// Fungsi Fuzzy Logic
function hitungFuzzy($nilai) {
    if ($nilai >= 80) {
        return ['status' => 'Baik', 'kelas' => 'baik'];
    } elseif ($nilai >= 60) {
        return ['status' => 'Sedang', 'kelas' => 'sedang'];
    } else {
        return ['status' => 'Buruk', 'kelas' => 'buruk'];
    }
}

// Cek apakah file diupload
if (!isset($_FILES['file_csv'])) {
    sendResponse(false, 'Tidak ada file yang diupload');
}

if ($_FILES['file_csv']['error'] != 0) {
    $errors = [
        1 => 'File terlalu besar (max 2MB)',
        2 => 'File terlalu besar',
        3 => 'File hanya terupload sebagian',
        4 => 'Tidak ada file yang dipilih',
        6 => 'Folder temporary tidak ada',
        7 => 'Gagal menulis file ke disk',
        8 => 'Ekstensi PHP menghentikan upload'
    ];
    $errorMsg = $errors[$_FILES['file_csv']['error']] ?? 'Error tidak diketahui';
    sendResponse(false, 'Upload gagal: ' . $errorMsg);
}

// Cek ekstensi file
$fileName = $_FILES['file_csv']['name'];
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if ($fileExt != 'csv') {
    sendResponse(false, 'File harus berekstensi .csv (anda upload: ' . $fileExt . ')');
}

// Baca file CSV
$fileTmp = $_FILES['file_csv']['tmp_name'];
if (!file_exists($fileTmp)) {
    sendResponse(false, 'File temporary tidak ditemukan');
}

$file = fopen($fileTmp, "r");
if (!$file) {
    sendResponse(false, 'Gagal membaca file CSV');
}

// Baca header
$headers = fgetcsv($file);
if (!$headers || count($headers) < 2) {
    fclose($file);
    sendResponse(false, 'File CSV kosong atau format salah. Pastikan ada header kolom.');
}

// Cari posisi kolom
$namaKolom = -1;
$mapelKolom = [];

foreach ($headers as $i => $header) {
    $h = trim(strtolower($header));
    if (strpos($h, 'nama') !== false) {
        $namaKolom = $i;
    }
    if (strpos($h, 'matematika') !== false) {
        $mapelKolom['Matematika'] = $i;
    }
    if (strpos($h, 'inggris') !== false) {
        $mapelKolom['Bahasa Inggris'] = $i;
    }
    if (strpos($h, 'indonesia') !== false) {
        $mapelKolom['Bahasa Indonesia'] = $i;
    }
    if (strpos($h, 'sejarah') !== false) {
        $mapelKolom['Sejarah'] = $i;
    }
    if (strpos($h, 'pkn') !== false) {
        $mapelKolom['PKN'] = $i;
    }
}

// Validasi kolom nama
if ($namaKolom === -1) {
    fclose($file);
    sendResponse(false, 'Kolom Nama tidak ditemukan. Header CSV: ' . implode(', ', $headers) . '. Gunakan kolom dengan kata "Nama"');
}

// Validasi kolom mapel
$requiredMapel = ['Matematika', 'Bahasa Inggris', 'Bahasa Indonesia', 'Sejarah', 'PKN'];
$missingMapel = [];
foreach ($requiredMapel as $mapel) {
    if (!isset($mapelKolom[$mapel])) {
        $missingMapel[] = $mapel;
    }
}

if (!empty($missingMapel)) {
    fclose($file);
    sendResponse(false, 'Kolom tidak lengkap. Missing: ' . implode(', ', $missingMapel) . '. Header yang ditemukan: ' . implode(', ', $headers));
}

// Proses data
$rows = '';
$no = 1;
$total = 0;
$errors = [];

while (($data = fgetcsv($file)) !== false) {
    // Skip baris kosong
    if (count($data) < 2) continue;
    
    $nama = trim($data[$namaKolom] ?? '');
    if (empty($nama)) continue;
    
    try {
        // Hitung fuzzy untuk setiap mapel
        $hasil = [];
        foreach ($mapelKolom as $mapel => $idx) {
            $nilai = isset($data[$idx]) ? floatval($data[$idx]) : 0;
            $hasil[$mapel] = hitungFuzzy($nilai);
        }
        
        // Buat baris tabel HTML
        $rows .= '<tr>';
        $rows .= '<td>' . $no++ . '</td>';
        $rows .= '<td style="text-align:left"><strong>' . htmlspecialchars($nama) . '</strong></td>';
        $rows .= '<td><span class="badge ' . $hasil['Matematika']['kelas'] . '">' . $hasil['Matematika']['status'] . '</span></td>';
        $rows .= '<td><span class="badge ' . $hasil['Bahasa Inggris']['kelas'] . '">' . $hasil['Bahasa Inggris']['status'] . '</span></td>';
        $rows .= '<td><span class="badge ' . $hasil['Bahasa Indonesia']['kelas'] . '">' . $hasil['Bahasa Indonesia']['status'] . '</span></td>';
        $rows .= '<td><span class="badge ' . $hasil['Sejarah']['kelas'] . '">' . $hasil['Sejarah']['status'] . '</span></td>';
        $rows .= '<td><span class="badge ' . $hasil['PKN']['kelas'] . '">' . $hasil['PKN']['status'] . '</span></td>';
        $rows .= '</tr>';
        $total++;
    } catch (Exception $e) {
        $errors[] = "Error processing data: " . $e->getMessage();
    }
}

fclose($file);

if ($total == 0) {
    $errorMsg = 'Tidak ada data yang valid. ';
    if (!empty($errors)) {
        $errorMsg .= implode('; ', $errors);
    }
    sendResponse(false, $errorMsg . ' Pastikan file CSV memiliki data yang benar.');
}

// Buat tabel HTML
$tableHtml = '
<div style="overflow-x: auto;">
    <h3>📊 Hasil Klasifikasi (' . $total . ' siswa)</h3>
    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="background:#007bff; color:white;">
                <th style="padding:10px; border:1px solid #ddd;">No</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:left">Nama Siswa</th>
                <th style="padding:10px; border:1px solid #ddd;">📐 Matematika</th>
                <th style="padding:10px; border:1px solid #ddd;">🇬🇧 B. Inggris</th>
                <th style="padding:10px; border:1px solid #ddd;">🇮🇩 B. Indonesia</th>
                <th style="padding:10px; border:1px solid #ddd;">📖 Sejarah</th>
                <th style="padding:10px; border:1px solid #ddd;">⚖️ PKN</th>
            </tr>
        </thead>
        <tbody>' . $rows . '</tbody>
    </table>
</div>';

sendResponse(true, $total . ' data berhasil diproses dengan Fuzzy Logic', $tableHtml);
?>