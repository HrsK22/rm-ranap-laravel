<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <title>
        Rekam Medis {{ $pendaftaran->no_registrasi }}
    </title>

    <style>
        @page {
            margin: 18px 20px 20px 20px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #111;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            line-height: 1.28;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            vertical-align: top;
        }

        /*
        |--------------------------------------------------------------------------
        | KOP FORMULIR
        |--------------------------------------------------------------------------
        */

        .kop {
            width: 100%;
            margin-bottom: 3px;
        }

        .kop td {
            border: 0;
        }

        .kop-logo {
            width: 13%;
            text-align: center;
            vertical-align: middle;
        }

        .kop-identitas-rs {
            width: 49%;
            text-align: center;
            vertical-align: middle;
            padding: 0 5px;
        }

        .kop-stiker {
            width: 38%;
            vertical-align: middle;
            padding-left: 5px;
        }

        .logo-img {
            width: 55px;
            height: 55px;
            object-fit: contain;
        }

        .logo-fallback {
            display: inline-block;
            width: 46px;
            height: 46px;
            border: 1.5px solid #111;
            border-radius: 50%;
            line-height: 46px;
            text-align: center;
            font-size: 8px;
            font-weight: bold;
        }

        .rs-prefix {
            font-family: DejaVu Serif, serif;
            font-size: 10px;
            font-weight: bold;
            line-height: 1;
        }

        .rs-name {
            font-family: DejaVu Serif, serif;
            font-size: 15px;
            font-weight: bold;
            line-height: 1.05;
        }

        .rs-address {
            margin-top: 2px;
            font-size: 8px;
            line-height: 1.25;
        }

        .sticker-box {
            border: 1.2px solid #111;
            border-radius: 12px;
            padding: 5px 7px 4px 7px;
            min-height: 52px;
        }

        .sticker-table {
            width: 100%;
        }

        .sticker-table td {
            border: 0;
            padding: 1px 0;
            font-size: 7.5px;
        }

        .sticker-label {
            width: 26%;
            font-weight: bold;
            white-space: nowrap;
        }

        .sticker-note {
            margin-top: 3px;
            text-align: center;
            font-size: 6.5px;
            font-style: italic;
        }

        /*
        |--------------------------------------------------------------------------
        | JUDUL
        |--------------------------------------------------------------------------
        */

        .judul-form {
            margin: 4px 0 2px 0;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        /*
        |--------------------------------------------------------------------------
        | IDENTITAS PASIEN PADA RESUME
        |--------------------------------------------------------------------------
        */

        .identity-box {
            border: 1px solid #111;
            border-bottom: 0;
            padding: 3px 5px 4px 5px;
        }

        .identity-table {
            width: 100%;
            border-collapse: collapse;
        }

        .identity-table td {
            border: 0;
            padding: 1.5px 0;
            font-size: 8px;
            line-height: 1.3;
            vertical-align: top;
        }

        .identity-label {
            width: 17%;
            white-space: nowrap;
        }

        .identity-separator {
            width: 2%;
            text-align: center;
        }

        .identity-value {
            width: 31%;
        }

        .identity-date-label {
            width: 17%;
            white-space: nowrap;
        }

        .identity-date-value {
            width: 31%;
        }

        /*
        |--------------------------------------------------------------------------
        | RESUME MEDIS
        |--------------------------------------------------------------------------
        */

        .resume {
            table-layout: fixed;
            border: 1px solid #111;
        }

        .resume td,
        .resume th {
            border: 1px solid #111;
            padding: 2.5px 4px;
        }

        .resume-label {
            width: 18%;
            font-size: 7.5px;
            line-height: 1.2;
            font-weight: normal;
        }

        .large-field {
            min-height: 34px;
            line-height: 1.35;
        }

        .medium-field {
            min-height: 24px;
            line-height: 1.35;
        }

        .writing-lines {
            background-image:
                linear-gradient(
                    to bottom,
                    transparent 15px,
                    #aaa 16px
                );
            background-size: 100% 16px;
        }

        /*
        |--------------------------------------------------------------------------
        | INDIKASI DIRAWAT / DIAGNOSA MASUK
        |--------------------------------------------------------------------------
        */

        .dual-clinical-row {
            padding: 0 !important;
        }

        .dual-clinical-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .dual-clinical-table td {
            border: 0;
            padding: 4px 5px;
            width: 50%;
            min-height: 28px;
            font-size: 8px;
            line-height: 1.35;
        }

        .dual-clinical-table td + td {
            border-left: 1px solid #111;
        }

        .dual-clinical-label {
            font-weight: normal;
        }

        /*
        |--------------------------------------------------------------------------
        | DIAGNOSIS / TINDAKAN
        |--------------------------------------------------------------------------
        */

        .clinical-list {
            width: 100%;
            border-collapse: collapse;
        }

        .clinical-list td {
            border: 0;
            border-bottom: 0.5px solid #999;
            padding: 2px 3px;
            font-size: 7.5px;
        }

        .clinical-code {
            width: 18%;
            white-space: nowrap;
        }

        .clinical-name {
            width: 70%;
        }

        .clinical-type {
            width: 12%;
            text-align: right;
            white-space: nowrap;
            font-size: 7px;
        }

        /*
        |--------------------------------------------------------------------------
        | CARA PULANG
        |--------------------------------------------------------------------------
        */

        .cara-pulang {
            padding: 3px 4px !important;
        }

        /*
        |--------------------------------------------------------------------------
        | TANDA TANGAN
        |--------------------------------------------------------------------------
        */

        .signature-table {
            margin-top: 2px;
            border: 1px solid #111;
        }

        .signature-table td {
            border: 1px solid #111;
            padding: 3px 5px;
            height: 54px;
        }

        .signature-patient {
            width: 50%;
        }

        .signature-doctor {
            width: 50%;
            text-align: center;
        }

        .signature-space {
            height: 25px;
        }

        .signature-line {
            display: inline-block;
            min-width: 150px;
            border-bottom: 1px solid #111;
        }

        .form-code {
            margin-top: 2px;
            text-align: right;
            font-size: 7px;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | PAGE CPPT
        |--------------------------------------------------------------------------
        */

        .cppt-page {
            page-break-before: always;
        }

        .cppt-title {
            margin: 4px 0 3px 0;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .cppt {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border: 1px solid #111;
        }

        .cppt thead {
            display: table-header-group;
        }

        .cppt th,
        .cppt td {
            border: 1px solid #111;
            vertical-align: top;
        }

        .cppt th {
            padding: 4px 2px;
            text-align: center;
            font-size: 6.7px;
            line-height: 1.12;
            height: 42px;
            vertical-align: middle;
        }

        .cppt td {
            padding: 4px;
            font-size: 7.5px;
            line-height: 1.35;
        }

        .col-date {
            width: 10%;
            text-align: center;
        }

        .col-profesi {
            width: 11%;
            text-align: center;
        }

        .col-soap {
            width: 49%;
        }

        .col-instruksi {
            width: 17%;
        }

        .col-verifikasi {
            width: 13%;
            text-align: center;
        }

        .cppt-row {
            page-break-inside: avoid;
        }

        .cppt-date-main {
            font-weight: bold;
        }

        .cppt-time-main {
            margin-top: 2px;
            font-size: 7.5px;
        }

        .cppt-version {
            margin-top: 8px;
            font-size: 6px;
            color: #555;
        }

        .profession-name {
            margin-top: 6px;
            font-size: 6.6px;
            line-height: 1.25;
        }

        .profession-room {
            margin-top: 7px;
            font-size: 6.5px;
        }

        .soap-item {
            margin-bottom: 7px;
        }

        .soap-item:last-child {
            margin-bottom: 0;
        }

        .soap-prefix {
            display: inline-block;
            width: 13px;
            font-weight: bold;
        }

        .verify-title {
            font-size: 7px;
        }

        .verify-time {
            margin-top: 6px;
            font-size: 6.5px;
            line-height: 1.25;
        }

        .verify-name {
            margin-top: 9px;
            font-size: 6.4px;
            line-height: 1.2;
        }

        .cppt-form-code {
            margin-top: 2px;
            text-align: right;
            font-size: 7px;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | UTILITIES
        |--------------------------------------------------------------------------
        */

        .center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }
    </style>
</head>

<body>

@php
    $logoPath = public_path(
        'assets/images/logo-rsumc.png'
    );

    $formatDate = function ($date) {
        return $date
            ? $date->format('d-m-Y')
            : '-';
    };

    $blockchainDateTime = function ($timestamp) {
        if (!$timestamp) {
            return null;
        }

        return \Carbon\Carbon::createFromTimestamp(
            (int) $timestamp
        )->setTimezone(config('app.timezone'));
    };

    $jenisKelamin = match (
        $pendaftaran->pasien->jenis_kelamin
    ) {
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        default => '-',
    };

    $resume = $arsipData['resume'];

    $cpptMysqlMap = $pendaftaran
        ->cpptsAktif
        ->keyBy(
            fn ($item) =>
                (int) $item->cppt_ke
                . ':'
                . (int) $item->versi
        );

    $tanggalVerifikasiRm =
        $blockchainDateTime(
            $arsipData['metadata']['waktuVerifikasiRekamMedisDpjp']
            ?? null
        );
@endphp


{{-- ====================================================================== --}}
{{-- RINGKASAN PASIEN PULANG                                                --}}
{{-- ====================================================================== --}}

<table class="kop">
    <tr>
        <td class="kop-logo">
            @if(is_file($logoPath))
                <img
                    src="{{ $logoPath }}"
                    class="logo-img"
                    alt="Logo Rumah Sakit Umum Muhammadiyah Kota Cirebon"
                >
            @else
                <div class="logo-fallback">
                    RSUMC
                </div>
            @endif
        </td>

        <td class="kop-identitas-rs">
            <div class="rs-prefix">
                RSU
            </div>

            <div class="rs-name">
                MUHAMMADIYAH
            </div>

            <div class="rs-address">
                Jl. Dr. Wahidin Sudirohusodo No. 79<br>
                Cirebon
            </div>
        </td>

        <td class="kop-stiker">
            <div class="sticker-box">
                <table class="sticker-table">
                    <tr>
                        <td class="sticker-label">
                            No. RM
                        </td>

                        <td>
                            :
                            {{ $pendaftaran->pasien->no_rm }}
                        </td>
                    </tr>

                    <tr>
                        <td class="sticker-label">
                            Nama
                        </td>

                        <td>
                            :
                            {{ $pendaftaran->pasien->nama_lengkap }}
                        </td>
                    </tr>

                    <tr>
                        <td class="sticker-label">
                            Tgl. Lahir
                        </td>

                        <td>
                            :
                            {{ $pendaftaran->pasien->tanggal_lahir
                                ? \Carbon\Carbon::parse(
                                    $pendaftaran->pasien->tanggal_lahir
                                )->format('d-m-Y')
                                : '-' }}
                        </td>
                    </tr>
                </table>

                <div class="sticker-note">
                    (Mohon diisi atau tempel stiker jika ada)
                </div>
            </div>
        </td>
    </tr>
</table>


<div class="judul-form">
    Ringkasan Pasien Pulang
</div>


<div class="identity-box">
    <table class="identity-table">

        <tr>
            <td class="identity-label">
                Nama Pasien
            </td>

            <td class="identity-separator">
                :
            </td>

            <td colspan="4">
                {{ $pendaftaran->pasien->nama_lengkap }}
            </td>
        </tr>

        <tr>
            <td class="identity-label">
                Jenis Kelamin
            </td>

            <td class="identity-separator">
                :
            </td>

            <td colspan="4">
                {{ $jenisKelamin }}
            </td>
        </tr>

        <tr>
            <td class="identity-label">
                Alamat
            </td>

            <td class="identity-separator">
                :
            </td>

            <td colspan="4">
                {{ $pendaftaran->pasien->alamat ?? '-' }}
            </td>
        </tr>

        <tr>
            <td class="identity-label">
                Tanggal Masuk
            </td>

            <td class="identity-separator">
                :
            </td>

            <td class="identity-value">
                {{ $formatDate(
                    $pendaftaran->tanggal_masuk
                ) }}
            </td>

            <td class="identity-date-label">
                Tanggal Keluar
            </td>

            <td class="identity-separator">
                :
            </td>

            <td class="identity-date-value">
                {{ $formatDate(
                    $pendaftaran->tanggal_keluar
                ) }}
            </td>
        </tr>

        <tr>
            <td class="identity-label">
                Ruang Perawatan Terakhir
            </td>

            <td class="identity-separator">
                :
            </td>

            <td colspan="4">
                {{ $pendaftaran->kasur?->ruangan?->nama_ruangan ?? '-' }}

                @if($pendaftaran->kasur?->nomor_kasur)
                    / Bed {{ $pendaftaran->kasur->nomor_kasur }}
                @endif
            </td>
        </tr>

    </table>
</div>


<table class="resume">

    {{-- Indikasi Dirawat dan Diagnosa Masuk --}}
    <tr>
        <td colspan="4" class="dual-clinical-row">

            <table class="dual-clinical-table">
                <tr>
                    <td>
                        <span class="dual-clinical-label">
                            Indikasi Dirawat :
                        </span>

                        {{ filled(
                            $resume['indikasiDirawat']
                            ?? null
                        )
                            ? $resume['indikasiDirawat']
                            : '-' }}
                    </td>

                    <td>
                        <span class="dual-clinical-label">
                            Diagnosa Masuk :
                        </span>

                        {{ filled(
                            $resume['diagnosaMasuk']
                            ?? null
                        )
                            ? $resume['diagnosaMasuk']
                            : '-' }}
                    </td>
                </tr>
            </table>

        </td>
    </tr>

    {{-- Riwayat Penyakit --}}
    <tr>
        <td class="resume-label">
            Ringkasan<br>
            Riwayat Penyakit
        </td>

        <td colspan="3">
            <div class="large-field writing-lines">
                {!! nl2br(
                    e(
                        filled(
                            $resume['ringkasanRiwayatPenyakit']
                            ?? null
                        )
                            ? $resume['ringkasanRiwayatPenyakit']
                            : '-'
                    )
                ) !!}
            </div>
        </td>
    </tr>

    {{-- Pemeriksaan Fisik --}}
    <tr>
        <td class="resume-label">
            Pemeriksaan<br>
            Fisik
        </td>

        <td colspan="3">
            <div class="large-field writing-lines">
                {!! nl2br(
                    e(
                        filled(
                            $resume['pemeriksaanFisik']
                            ?? null
                        )
                            ? $resume['pemeriksaanFisik']
                            : '-'
                    )
                ) !!}
            </div>
        </td>
    </tr>

    {{-- Lab --}}
    <tr>
        <td class="resume-label">
            Lab./USG/EKG/<br>
            CTG
        </td>

        <td colspan="3">
            <div class="medium-field writing-lines">
                {!! nl2br(
                    e(
                        filled(
                            $resume['labUsgEkgCtg']
                            ?? null
                        )
                            ? $resume['labUsgEkgCtg']
                            : '-'
                    )
                ) !!}
            </div>
        </td>
    </tr>

    {{-- Alergi --}}
    <tr>
        <td class="resume-label">
            Alergi<br>
            (reaksi obat)
        </td>

        <td colspan="3">
            {{ filled($resume['alergi'] ?? null)
                ? $resume['alergi']
                : '-' }}
        </td>
    </tr>

    {{-- Diet --}}
    <tr>
        <td class="resume-label">
            Diet
        </td>

        <td colspan="3">
            {{ filled($resume['diet'] ?? null)
                ? $resume['diet']
                : '-' }}
        </td>
    </tr>

    {{-- Edukasi --}}
    <tr>
        <td class="resume-label">
            Instruksi/Anjuran<br>
            Edukasi
        </td>

        <td colspan="3">
            <div class="medium-field writing-lines">
                {!! nl2br(
                    e(
                        filled(
                            $resume['instruksiEdukasi']
                            ?? null
                        )
                            ? $resume['instruksiEdukasi']
                            : '-'
                    )
                ) !!}
            </div>
        </td>
    </tr>

    {{-- Diagnosis --}}
    <tr>
        <td class="resume-label">
            Diagnosis
        </td>

        <td colspan="3">
            <table class="clinical-list">
                @forelse(
                    $arsipData['diagnosis']
                    as $diagnosis
                )
                    <tr>
                        <td class="clinical-code">
                            {{ $diagnosis['kode'] }}
                        </td>

                        <td class="clinical-name">
                            {{ $diagnosis['nama'] }}
                        </td>

                        <td class="clinical-type">
                            ICD 10
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            -
                        </td>
                    </tr>
                @endforelse

                <tr>
                    <td colspan="3">
                        &nbsp;
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Tindakan --}}
    <tr>
        <td class="resume-label">
            Tindakan /<br>
            Prosedur
        </td>

        <td colspan="3">
            <table class="clinical-list">
                @forelse(
                    $arsipData['tindakan']
                    as $tindakan
                )
                    <tr>
                        <td class="clinical-code">
                            {{ $tindakan['kode'] }}
                        </td>

                        <td class="clinical-name">
                            {{ $tindakan['nama'] }}
                        </td>

                        <td class="clinical-type">
                            ICD 9CM
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            -
                        </td>
                    </tr>
                @endforelse

                <tr>
                    <td colspan="3">
                        &nbsp;
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Terapi --}}
    <tr>
        <td class="resume-label">
            Terapi /<br>
            Pengobatan<br>
            selama di rumah<br>
            sakit
        </td>

        <td colspan="3">
            <div class="large-field writing-lines">
                {!! nl2br(
                    e(
                        filled(
                            $resume['terapiSelamaDirawat']
                            ?? null
                        )
                            ? $resume['terapiSelamaDirawat']
                            : '-'
                    )
                ) !!}
            </div>
        </td>
    </tr>

    {{-- Cara Pulang --}}
    <tr>
        <td class="resume-label">
            Cara Pulang
        </td>

        <td colspan="3" class="cara-pulang">
            {{ filled($resume['caraPulang'] ?? null)
                ? $resume['caraPulang']
                : '-' }}
        </td>
    </tr>

</table>


<table class="signature-table">
    <tr>
        <td class="signature-patient">
            Tanda Tangan dan Nama Pasien / Keluarga

            <div class="signature-space"></div>

            (
            <span class="signature-line">
                &nbsp;
            </span>
            )
        </td>

        <td class="signature-doctor">
            Tanggal
            {{ $tanggalVerifikasiRm
                ? $tanggalVerifikasiRm->format('d-m-Y')
                : '-' }}

            &nbsp;&nbsp;

            Jam
            {{ $tanggalVerifikasiRm
                ? $tanggalVerifikasiRm->format('H:i')
                : '-' }}

            <br>

            Tanda Tangan dan Nama DPJP

            <div class="signature-space"></div>

            (
            <span class="signature-line">
                {{ $pendaftaran->dpjp?->nama_lengkap ?? '-' }}
            </span>
            )
        </td>
    </tr>
</table>

<div class="form-code">
    RM 21
</div>


{{-- ====================================================================== --}}
{{-- CATATAN PERKEMBANGAN PASIEN TERINTEGRASI                              --}}
{{-- ====================================================================== --}}

<div class="cppt-page">

    <table class="kop">
        <tr>
            <td class="kop-logo">
                @if(is_file($logoPath))
                    <img
                        src="{{ $logoPath }}"
                        class="logo-img"
                        alt="Logo Rumah Sakit Umum Muhammadiyah Kota Cirebon"
                    >
                @else
                    <div class="logo-fallback">
                        RSUMC
                    </div>
                @endif
            </td>

            <td class="kop-identitas-rs">
                <div class="rs-prefix">
                    RSU
                </div>

                <div class="rs-name">
                    MUHAMMADIYAH
                </div>

                <div class="rs-address">
                    Jl. Dr. Wahidin Sudirohusodo No. 79<br>
                    Cirebon
                </div>
            </td>

            <td class="kop-stiker">
                <div class="sticker-box">
                    <table class="sticker-table">
                        <tr>
                            <td class="sticker-label">
                                No. RM
                            </td>

                            <td>
                                :
                                {{ $pendaftaran->pasien->no_rm }}
                            </td>
                        </tr>

                        <tr>
                            <td class="sticker-label">
                                Nama
                            </td>

                            <td>
                                :
                                {{ $pendaftaran->pasien->nama_lengkap }}
                            </td>
                        </tr>

                        <tr>
                            <td class="sticker-label">
                                Tgl. Lahir
                            </td>

                            <td>
                                :
                                {{ $pendaftaran->pasien->tanggal_lahir
                                    ? \Carbon\Carbon::parse(
                                        $pendaftaran->pasien->tanggal_lahir
                                    )->format('d-m-Y')
                                    : '-' }}
                            </td>
                        </tr>
                    </table>

                    <div class="sticker-note">
                        (Mohon diisi atau tempel stiker jika ada)
                    </div>
                </div>
            </td>
        </tr>
    </table>


    <div class="cppt-title">
        Catatan Perkembangan Pasien Terintegrasi
    </div>


    <table class="cppt">

        <thead>
            <tr>
                <th class="col-date">
                    TANGGAL<br>
                    / JAM
                </th>

                <th class="col-profesi">
                    PROFESI<br>
                    BAGIAN
                </th>

                <th class="col-soap">
                    HASIL PEMERIKSAAN, ANALISIS,
                    RENCANA PENATALAKSANAAN PASIEN
                </th>

                <th class="col-instruksi">
                    INSTRUKSI<br>
                    TENAGA<br>
                    KESEHATAN
                </th>

                <th class="col-verifikasi">
                    VERIFIKASI<br>
                    DPJP
                </th>
            </tr>
        </thead>

        <tbody>

            @forelse(
                $arsipData['cppts']
                as $cppt
            )
                @php
                    $key =
                        (int) $cppt['cpptKe']
                        . ':'
                        . (int) $cppt['versi'];

                    $cpptMysql =
                        $cpptMysqlMap->get($key);

                    $waktuCatatan =
                        $blockchainDateTime(
                            $cppt['waktuCatatan']
                            ?? null
                        );

                    $waktuVerifikasi =
                        $blockchainDateTime(
                            $cppt['waktuVerifikasiDpjp']
                            ?? null
                        );
                @endphp

                <tr class="cppt-row">

                    <td class="col-date">
                        <div class="cppt-date-main">
                            {{ $waktuCatatan
                                ? $waktuCatatan->format('d-m-Y')
                                : '-' }}
                        </div>

                        <div class="cppt-time-main">
                            {{ $waktuCatatan
                                ? $waktuCatatan->format('H:i')
                                : '-' }}
                        </div>

                        <div class="cppt-version">
                            CPPT {{ $cppt['cpptKe'] }}
                            V{{ $cppt['versi'] }}
                        </div>
                    </td>


                    <td class="col-profesi">
                        <div class="bold">
                            Perawat
                        </div>

                        @if($cpptMysql?->pembuat)
                            <div class="profession-name">
                                {{ $cpptMysql
                                    ->pembuat
                                    ->nama_lengkap }}
                            </div>
                        @endif

                        @if(
                            $pendaftaran
                                ->kasur
                                ?->ruangan
                                ?->nama_ruangan
                        )
                            <div class="profession-room">
                                {{ $pendaftaran
                                    ->kasur
                                    ->ruangan
                                    ->nama_ruangan }}
                            </div>
                        @endif
                    </td>


                    <td class="col-soap">

                        <div class="soap-item">
                            <span class="soap-prefix">
                                S:
                            </span>

                            {!! nl2br(
                                e(
                                    filled(
                                        $cppt['subjektif']
                                        ?? null
                                    )
                                        ? $cppt['subjektif']
                                        : '-'
                                )
                            ) !!}
                        </div>

                        <div class="soap-item">
                            <span class="soap-prefix">
                                O:
                            </span>

                            {!! nl2br(
                                e(
                                    filled(
                                        $cppt['objektif']
                                        ?? null
                                    )
                                        ? $cppt['objektif']
                                        : '-'
                                )
                            ) !!}
                        </div>

                        <div class="soap-item">
                            <span class="soap-prefix">
                                A:
                            </span>

                            {!! nl2br(
                                e(
                                    filled(
                                        $cppt['asesmen']
                                        ?? null
                                    )
                                        ? $cppt['asesmen']
                                        : '-'
                                )
                            ) !!}
                        </div>

                        <div class="soap-item">
                            <span class="soap-prefix">
                                P:
                            </span>

                            {!! nl2br(
                                e(
                                    filled(
                                        $cppt['plan']
                                        ?? null
                                    )
                                        ? $cppt['plan']
                                        : '-'
                                )
                            ) !!}
                        </div>

                    </td>


                    <td class="col-instruksi">
                        {!! nl2br(
                            e(
                                filled(
                                    $cppt['instruksi']
                                    ?? null
                                )
                                    ? $cppt['instruksi']
                                    : '-'
                            )
                        ) !!}
                    </td>


                    <td class="col-verifikasi">
                        <div class="verify-title">
                            Terverifikasi
                        </div>

                        <div class="verify-time">
                            {{ $waktuVerifikasi
                                ? $waktuVerifikasi->format('d-m-Y')
                                : '-' }}

                            <br>

                            {{ $waktuVerifikasi
                                ? $waktuVerifikasi->format('H:i')
                                : '-' }}
                        </div>

                        <div class="verify-name">
                            {{ $cpptMysql
                                ?->verifikator
                                ?->nama_lengkap
                                ?? $pendaftaran
                                    ->dpjp
                                    ?->nama_lengkap
                                ?? '-' }}
                        </div>
                    </td>

                </tr>

            @empty
                <tr>
                    <td colspan="5" class="center">
                        Tidak ada data CPPT.
                    </td>
                </tr>
            @endforelse

        </tbody>

    </table>

    <div class="cppt-form-code">
        RM 09.1
    </div>

</div>

</body>
</html>