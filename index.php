<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fuzzy Logic Nilai SMA</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #007bff;
        }

        .upload-box {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            margin-bottom: 20px;
        }

        .btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn:hover {
            background: #0056b3;
        }

        .btn-success {
            background: #28a745;
        }

        .btn-success:hover {
            background: #1e7e34;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        input[type="file"] {
            margin: 10px 0;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 100%;
            max-width: 300px;
        }

        .info {
            background: #e7f3ff;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 14px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #dc3545;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }

        th {
            background: #007bff;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .baik {
            background: #28a745;
            color: white;
        }

        .sedang {
            background: #ffc107;
            color: #333;
        }

        .buruk {
            background: #dc3545;
            color: white;
        }

        .loading {
            text-align: center;
            padding: 20px;
            color: #007bff;
        }

        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #007bff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        hr {
            margin: 20px 0;
        }

        @media (max-width: 768px) {
            th, td {
                padding: 8px;
                font-size: 12px;
            }
            .container {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>📊 Fuzzy Logic Klasifikasi Nilai Siswa</h1>

    <div class="upload-box">
        <form id="uploadForm" enctype="multipart/form-data">
            <input type="file" id="fileInput" name="file_csv" accept=".csv" required>
            <br><br>
            <button type="submit" class="btn btn-success" id="submitBtn">
                🚀 Proses Data
            </button>
        </form>
    </div>

    <div class="info">
        <strong>📌 Format CSV yang benar:</strong><br>
        Baris pertama (header): <code>Nama,Matematika,Bahasa Inggris,Bahasa Indonesia,Sejarah,PKN</code><br>
        Baris selanjutnya (data): <code>Andi,85,75,90,80,70</code><br>
        <br>
        <strong>📝 Contoh file CSV:</strong>
        <pre style="background:#f4f4f4; padding:10px; margin-top:5px; overflow-x:auto;">
Nama,Matematika,Bahasa Inggris,Bahasa Indonesia,Sejarah,PKN
Andi Saputra,85,75,90,80,70
Budi Santoso,50,45,55,40,60
Citra Dewi,95,85,90,88,92</pre>
        <strong>💡 Tips:</strong> Simpan file dengan ekstensi .csv (misal: data_siswa.csv)
    </div>

    <div id="result"></div>
</div>

<script>
document.getElementById('uploadForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const fileInput = document.getElementById('fileInput');
    const submitBtn = document.getElementById('submitBtn');
    
    if (!fileInput.files[0]) {
        alert('Pilih file CSV terlebih dahulu!');
        return;
    }
    
    // Cek ekstensi file
    const fileName = fileInput.files[0].name;
    if (!fileName.toLowerCase().endsWith('.csv')) {
        alert('File harus berekstensi .csv');
        return;
    }

    const formData = new FormData();
    formData.append('file_csv', fileInput.files[0]);

    const resultDiv = document.getElementById('result');
    resultDiv.innerHTML = '<div class="loading"><span class="spinner"></span> ⏳ Memproses data dengan Fuzzy Logic...</div>';
    
    // Disable button
    submitBtn.disabled = true;
    submitBtn.textContent = '⏳ Memproses...';

    try {
        const response = await fetch('proses_fuzzy.php', {
            method: 'POST',
            body: formData
        });
        
        // Cek response status
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const text = await response.text();
        
        // Coba parse JSON
        let data;
        try {
            data = JSON.parse(text);
        } catch(e) {
            console.error('Response text:', text);
            throw new Error('Response bukan format JSON. Error: ' + e.message);
        }
        
        if (data.success) {
            resultDiv.innerHTML = `
                <div class="alert-success">✅ ${data.message}</div>
                ${data.tableHtml || ''}
            `;
        } else {
            resultDiv.innerHTML = `<div class="alert-error">❌ ${data.message}</div>`;
        }
    } catch (error) {
        console.error('Error:', error);
        resultDiv.innerHTML = `<div class="alert-error">
            ❌ Error: ${error.message}<br><br>
            <strong>Solusi:</strong><br>
            1. Pastikan file CSV formatnya benar<br>
            2. Cek koneksi internet<br>
            3. Refresh halaman dan coba lagi<br>
            4. Cek file proses_fuzzy.php ada di folder yang sama
        </div>`;
    } finally {
        // Enable button
        submitBtn.disabled = false;
        submitBtn.textContent = '🚀 Proses Data';
    }
});
</script>
</body>
</html>