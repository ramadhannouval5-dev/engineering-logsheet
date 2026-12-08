@props(['value'])
@php
$tone = match($value) {
    'Ditugaskan', 'Terjadwal', 'Dibuat' => 'violet',
    'Dalam Proses' => 'blue',
    'Menunggu Persetujuan', 'Tinggi' => 'amber',
    'Selesai', 'Disetujui', 'Aktif' => 'green',
    'Ditolak', 'Kritis', 'Terlambat' => 'red',
    default => 'gray',
};
@endphp
<span class="badge badge-{{ $tone }}"><span></span>{{ $value }}</span>
