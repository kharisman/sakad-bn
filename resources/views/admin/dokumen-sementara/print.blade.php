<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $document->jenis === 'transkrip_sementara' ? 'Transkrip Sementara' : 'Ijazah Sementara' }} - {{ $document->mahasiswa->nim }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 18mm; color: #111; background: #fff; font-family: "Times New Roman", serif; font-size: 11pt; line-height: 1.45; }
        .header { padding-bottom: 12px; border-bottom: 4px double #111; text-align: center; }
        .header img { width: 70px; float: left; }
        .header h1 { margin: 0; font-size: 19pt; }
        .header p { margin: 4px 0 0; }
        .title { margin: 24px 0 18px; text-align: center; text-transform: uppercase; }
        .title h2 { margin: 0; font-size: 15pt; text-decoration: underline; }
        .title p { margin: 3px; }
        .info { width: 100%; margin: 10px 0 20px; }
        .info td { padding: 3px; vertical-align: top; }
        .info td:first-child { width: 175px; }
        .info td:nth-child(2) { width: 15px; }
        table.grades { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        .grades th, .grades td { padding: 5px 7px; border: 1px solid #111; }
        .grades th { background: #eee; text-align: center; }
        .center { text-align: center; }
        .statement { margin: 25px auto; max-width: 760px; text-align: justify; font-size: 12pt; }
        .signature { width: 270px; margin: 35px 0 0 auto; text-align: center; }
        .signature .space { height: 65px; }
        .watermark { position: fixed; inset: 42% 0 auto; z-index: -1; color: rgba(180, 0, 0, .12); text-align: center; font: bold 52pt Arial; transform: rotate(-22deg); }
        .notice { margin-top: 28px; padding-top: 8px; border-top: 1px solid #777; text-align: center; font-size: 9pt; font-style: italic; }
        .print { position: fixed; right: 20px; bottom: 20px; padding: 10px 18px; border: 0; border-radius: 7px; background: #4338ca; color: #fff; cursor: pointer; }
        @media print { body { padding: 10mm 14mm; } .print { display: none; } }
    </style>
</head>
<body>
    <button class="print" onclick="window.print()">Cetak / Simpan PDF</button>
    @if($document->status !== 'terbit')
        <div class="watermark">{{ $document->status === 'draft' ? 'DRAFT' : 'DIBATALKAN' }}</div>
    @endif

    <header class="header">
        <img src="{{ asset('images/logo-universitas-abdurahman.png') }}" alt="Logo">
        <h1>UNIVERSITAS ABDURAHMAN</h1>
        <p>{{ strtoupper($document->mahasiswa->prodi->nama ?? 'PROGRAM STUDI') }}</p>
    </header>

    <section class="title">
        <h2>{{ $document->jenis === 'transkrip_sementara' ? 'Transkrip Akademik Sementara' : 'Ijazah Sementara' }}</h2>
        <p>Nomor: {{ $document->nomor_dokumen }}</p>
    </section>

    @if($document->jenis === 'ijazah_sementara')
        <div class="statement">
            Universitas Abdurahman dengan ini menerangkan bahwa <strong>{{ $document->mahasiswa->user->name }}</strong>,
            NIM <strong>{{ $document->mahasiswa->nim }}</strong>, telah menyelesaikan pendidikan pada
            Program Studi <strong>{{ $document->mahasiswa->prodi->nama ?? '-' }}</strong>
            @if($document->tanggal_lulus) pada tanggal <strong>{{ $document->tanggal_lulus->translatedFormat('d F Y') }}</strong>@endif.
            Kepadanya diberikan gelar <strong>{{ $document->gelar ?: '-' }}</strong>.
        </div>
        <table class="info">
            <tr><td>Nomor SK Yudisium</td><td>:</td><td>{{ $document->nomor_sk_yudisium ?: '-' }}</td></tr>
            <tr><td>Judul Tugas Akhir</td><td>:</td><td>{{ $document->judul_tugas_akhir ?: '-' }}</td></tr>
            <tr><td>Indeks Prestasi Kumulatif</td><td>:</td><td>{{ number_format($document->snapshot_nilai['ipk'] ?? 0, 2) }}</td></tr>
            <tr><td>Total SKS</td><td>:</td><td>{{ $document->snapshot_nilai['total_sks'] ?? 0 }} SKS</td></tr>
        </table>
    @else
        <table class="info">
            <tr><td>Nama Mahasiswa</td><td>:</td><td><strong>{{ $document->mahasiswa->user->name }}</strong></td></tr>
            <tr><td>Nomor Induk Mahasiswa</td><td>:</td><td>{{ $document->mahasiswa->nim }}</td></tr>
            <tr><td>Program Studi</td><td>:</td><td>{{ $document->mahasiswa->prodi->nama ?? '-' }}</td></tr>
            <tr><td>Tanggal Lulus</td><td>:</td><td>{{ $document->tanggal_lulus?->translatedFormat('d F Y') ?? '-' }}</td></tr>
        </table>
        <table class="grades">
            <thead><tr><th>No.</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Nilai</th><th>Bobot</th></tr></thead>
            <tbody>
                @forelse($document->snapshot_nilai['courses'] ?? [] as $index => $course)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td><td>{{ $course['kode'] }}</td><td>{{ $course['nama'] }}</td>
                        <td class="center">{{ $course['sks'] }}</td><td class="center">{{ $course['nilai_huruf'] }}</td><td class="center">{{ number_format($course['bobot'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="center">Belum ada nilai pada saat dokumen dibuat.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr><th colspan="3">Jumlah SKS / IPK</th><th>{{ $document->snapshot_nilai['total_sks'] ?? 0 }}</th><th colspan="2">{{ number_format($document->snapshot_nilai['ipk'] ?? 0, 2) }}</th></tr>
            </tfoot>
        </table>
    @endif

    @if($document->catatan)<p><strong>Catatan:</strong> {{ $document->catatan }}</p>@endif

    <div class="signature">
        <p>Abdurahman, {{ ($document->tanggal_terbit ?? now())->translatedFormat('d F Y') }}</p>
        <p>Kepala BAAK,</p>
        <div class="space"></div>
        <p><strong>_________________________</strong></p>
    </div>
    <div class="notice">Dokumen ini bersifat sementara dan berlaku sampai dokumen akademik resmi diterbitkan.</div>
</body>
</html>
