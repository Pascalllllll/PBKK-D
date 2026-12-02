<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Halo {{ $nama }}</title>
</head>
<body>
    {{-- {{ }} meng-escape isi variabel, jadi tag HTML dari URL tampil sebagai teks --}}
    <h1>Halo, {{ $nama }}!</h1>
    <p>Nama ini diambil dari URL dan dikirim controller ke view.</p>
</body>
</html>
