<?php

namespace App\Support;

/**
 * Domain constants shared by controllers, validation rules and views.
 */
final class Logsheet
{
    /** Work order statuses that no longer count as open work. */
    public const CLOSED = ['Disetujui', 'Ditolak', 'Selesai'];

    /** All work order statuses, in workflow order. */
    public const STATUSES = [
        'Draf',
        'Ditugaskan',
        'Dalam Proses',
        'Menunggu Persetujuan',
        'Disetujui',
        'Ditolak',
        'Selesai',
    ];

    /** Allowed work order status transitions: current status => next statuses. */
    public const NEXT = [
        'Draf' => ['Ditugaskan'],
        'Ditugaskan' => ['Dalam Proses'],
        'Dalam Proses' => ['Menunggu Persetujuan'],
        'Menunggu Persetujuan' => ['Disetujui', 'Ditolak'],
        'Ditolak' => ['Dalam Proses'],
        'Disetujui' => ['Selesai'],
    ];

    /** Status transitions an Operator may perform on their own work orders. */
    public const OPERATOR_TRANSITIONS = ['Dalam Proses', 'Menunggu Persetujuan'];

    public const PRIORITIES = ['Normal', 'Tinggi', 'Kritis'];

    public const FREQUENCIES = ['Sekali', 'Mingguan', 'Bulanan', 'Triwulanan', 'Tahunan'];

    /** Built-in preventive maintenance templates: code => [name, category, checklist]. */
    public const PM_REFERENCES = [
        'REF-HVAC' => [
            'Inspeksi Sistem HVAC',
            'HVAC',
            "Bersihkan filter udara\nUkur suhu udara keluar\nPeriksa kondisi belt dan kipas",
        ],
        'REF-KAPASITOR' => [
            'Inspeksi Panel Kapasitor',
            'Electrical',
            "Inspeksi sambungan kabel\nPeriksa indikator dan alarm\nUkur arus tiap fasa",
        ],
        'REF-POMPA' => [
            'Inspeksi Pompa Transfer',
            'Mechanical',
            "Periksa kebocoran\nUkur tekanan hisap dan tekan\nCatat kondisi getaran",
        ],
    ];

    /** Master data kinds: kind => [title, parent kind, note label]. */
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
