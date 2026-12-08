<?php

namespace App;

final class Logsheet
{
    public const CLOSED = ['Disetujui', 'Ditolak', 'Selesai'];
    public const STATUSES = ['Draf', 'Ditugaskan', 'Dalam Proses', 'Menunggu Persetujuan', 'Disetujui', 'Ditolak', 'Selesai'];
    public const NEXT = [
        'Draf' => ['Ditugaskan'], 'Ditugaskan' => ['Dalam Proses'],
        'Dalam Proses' => ['Menunggu Persetujuan'], 'Menunggu Persetujuan' => ['Disetujui', 'Ditolak'],
        'Ditolak' => ['Dalam Proses'], 'Disetujui' => ['Selesai'],
    ];
    public const PRIORITIES = ['Normal', 'Tinggi', 'Kritis'];
    public const FREQUENCIES = ['Sekali', 'Mingguan', 'Bulanan', 'Triwulanan', 'Tahunan'];
    public const PM_REFERENCES = [
        'REF-HVAC' => ['Inspeksi Sistem HVAC', 'HVAC', "Bersihkan filter udara\nUkur suhu udara keluar\nPeriksa kondisi belt dan kipas"],
        'REF-KAPASITOR' => ['Inspeksi Panel Kapasitor', 'Electrical', "Inspeksi sambungan kabel\nPeriksa indikator dan alarm\nUkur arus tiap fasa"],
        'REF-POMPA' => ['Inspeksi Pompa Transfer', 'Mechanical', "Periksa kebocoran\nUkur tekanan hisap dan tekan\nCatat kondisi getaran"],
    ];
    public const CATALOG = [
        'divisi' => ['Divisi', null, 'Catatan'],
        'area' => ['Area', 'divisi', 'Lokasi'],
        'equipment' => ['Peralatan', 'area', 'Lokasi / spesifikasi'],
        'parameter' => ['Parameter', 'equipment', 'Satuan'],
        'opsi' => ['Opsi Parameter', 'parameter', 'Keterangan'],
        'tower-pm' => ['Tower PM', null, 'Lokasi'],
        'area-pm' => ['Area PM', 'tower-pm', 'Lokasi'],
        'equipment-pm' => ['Peralatan PM', 'area-pm', 'Spesifikasi'],
        'template-pm' => ['Template PM', null, 'Kategori'],
    ];
}
