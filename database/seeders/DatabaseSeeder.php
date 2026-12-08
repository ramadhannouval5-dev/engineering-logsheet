<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $admin = $this->user('admin', 'Admin Engineering', 'Admin');
        $operators = [
            $this->user('operator', 'Raka Pratama', 'Operator'),
            $this->user('nadia', 'Nadia Putri', 'Operator'),
            $this->user('bima', 'Bima Wijaya', 'Operator'),
            $this->user('sari', 'Sari Lestari', 'Operator'),
        ];

        $civil = $this->catalog('divisi', 'CIV', 'Civil');
        $electric = $this->catalog('divisi', 'ELC', 'Electrical');
        $mechanic = $this->catalog('divisi', 'MEC', 'Mechanical');
        $hvac = $this->catalog('divisi', 'HVC', 'HVAC');
        $electronics = $this->catalog('divisi', 'ELS', 'Electronic');
        $water = $this->catalog('area', 'AB', 'Air Bersih', $mechanic, 'Basement');
        $chiller = $this->catalog('area', 'CH', 'Chiller', $hvac, 'Atap Tower A');
        $panel = $this->catalog('area', 'EL', 'Panel Listrik', $electric, 'Lantai LG');
        $roof = $this->catalog('area', 'RT', 'Roof Tank', $mechanic, 'Atap Tower B');
        $lighting = $this->catalog('area', 'LP', 'Penerangan', $electric, 'Area publik');
        $access = $this->catalog('area', 'AC', 'Akses Gedung', $electronics, 'Lobi');
        $public = $this->catalog('area', 'PB', 'Fasilitas Umum', $civil, 'Lantai dasar');
        $this->catalog('area', 'CT', 'Cooling Tower', $hvac, 'Atap Tower C');

        $pump = $this->catalog('equipment', 'AB-001', 'Air Bersih PDAM Induk', $water, 'Ruang pompa utama');
        $this->catalog('equipment', 'AB-002', 'Pompa Deepwell Tower C', $water, 'Basement 1');
        $ch = $this->catalog('equipment', 'CH-001', 'Chiller 400 TR A', $chiller, 'Ruang chiller');
        $this->catalog('equipment', 'CH-002', 'Chiller 400 TR B', $chiller);
        $el = $this->catalog('equipment', 'EL-001', 'Panel LVMDP Utama', $panel);
        $this->catalog('equipment', 'RT-001', 'Roof Tank Tower B', $roof);
        $parameters = [
            [$pump, $this->catalog('parameter', 'AB-VOL', 'Volume Air', $pump, 'm³'), 224.1],
            [$pump, $this->catalog('parameter', 'AB-P', 'Tekanan Air', $pump, 'bar'), 4.1],
            [$ch, $this->catalog('parameter', 'CH-TEMP', 'Suhu Air Keluar', $ch, '°C'), 7.2],
            [$el, $this->catalog('parameter', 'EL-VOLT', 'Tegangan', $el, 'V'), 220],
        ];
        $this->catalog('opsi', 'NORMAL', 'Normal', $parameters[2][1], 'Dalam rentang operasi');
        $this->catalog('opsi', 'ABNORMAL', 'Abnormal', $parameters[2][1], 'Perlu diperiksa');

        $tower = $this->catalog('tower-pm', 'TA', 'Tower A');
        $this->catalog('tower-pm', 'TB', 'Tower B');
        $this->catalog('tower-pm', 'TC', 'Tower C');
        $pmArea = $this->catalog('area-pm', 'TA-RM', 'Ruang Mekanikal', $tower, 'Basement');
        $pmEquipment = $this->catalog('equipment-pm', 'TA-PUMP-01', 'Pompa Sirkulasi A', $pmArea);
        $pmTemplate = $this->catalog('template-pm', 'PM-POMPA', 'Inspeksi Pompa Sirkulasi', null, 'Mechanical',
            "Periksa kebocoran\nCatat tekanan operasi\nPeriksa getaran dan suara");
        $this->catalog('template-pm', 'PM-LVMDP', 'Inspeksi Panel LVMDP', null, 'Electrical',
            "Periksa kondisi kabel\nUkur tegangan\nBersihkan ruang panel");

        foreach ($parameters as [$equipment, $parameter, $base]) {
            foreach (range(13, 0) as $day) {
                $date = today()->subDays($day)->addHours(7);
                DB::table('readings')->insertOrIgnore(['equipment_id' => $equipment, 'parameter_id' => $parameter,
                    'recorded_at' => $date, 'value' => round($base * (1 + sin($day * 1.22) * 0.045 + (13 - $day) * 0.004), 2)]);
            }
        }

        $examples = [
            ['Inspeksi panel distribusi Tower A', $panel, 0, -3, 'Kritis', 'Ditugaskan'],
            ['Pemeriksaan pompa transfer air bersih', $water, 1, -2, 'Tinggi', 'Dalam Proses'],
            ['Pengukuran suhu chiller utama', $chiller, 2, -1, 'Tinggi', 'Menunggu Persetujuan'],
            ['Inspeksi lampu koridor lantai 8', $lighting, 3, 3, 'Normal', 'Ditugaskan'],
            ['Pengecekan level Roof Tank B', $roof, 0, 1, 'Normal', 'Dalam Proses'],
            ['Uji fungsi akses pintu lobi', $access, 1, 2, 'Normal', 'Menunggu Persetujuan'],
            ['Pemeriksaan drainase fasilitas umum', $public, 2, 1, 'Normal', 'Selesai'],
            ['Pencatatan tekanan pompa PDAM', $water, 3, 3, 'Normal', 'Disetujui'],
        ];
        foreach (range(0, 5) as $month) {
            foreach (array_slice($examples, 0, [8, 6, 8, 5, 7, 4][$month]) as $index => [$title, $area, $op, $due, $priority, $status]) {
                $date = $month ? today()->startOfMonth()->subMonthsNoOverflow($month)->addDays($index % 3) : now()->subMinutes($index * 10);
                if ($month) {
                    $status = $index % 4 === 0 ? 'Disetujui' : 'Selesai';
                }
                $code = 'WO-DEMO-'.str_pad((string) ($month * 10 + $index + 1), 3, '0', STR_PAD_LEFT);
                if (DB::table('jobs_logsheet')->where('code', $code)->exists()) {
                    continue;
                }
                $job = DB::table('jobs_logsheet')->insertGetId(['code' => $code, 'title' => $title,
                    'area_id' => $area, 'operator_id' => $operators[$op], 'priority' => $priority, 'status' => $status,
                    'due_date' => ($month ? $date->copy()->addDays(2) : today()->addDays($due))->toDateString(),
                    'notes' => 'Catat hasil pemeriksaan dan kondisi peralatan sebelum mengubah status.',
                    'created_at' => $date, 'updated_at' => $date]);
                DB::table('job_events')->insert(['job_id' => $job, 'status' => $status, 'actor' => 'Admin Engineering', 'created_at' => $date]);
            }
        }
        $this->plan('work-order', 'Logsheet operasional Tower A', $water, null, $operators[0], 2, 'Sekali');
        $this->plan('work-order', 'Inspeksi chiller utama', $chiller, null, $operators[1], 4, 'Sekali');
        $this->plan('pm', 'Inspeksi berkala pompa sirkulasi', $pmEquipment, $pmTemplate, $operators[0], 7, 'Bulanan');
    }

    private function user(string $username, string $name, string $role): int
    {
        $users = DB::table('users');
        $id = (clone $users)->where('username', $username)->value('id');

        return $id ?? $users->insertGetId(['username' => $username, 'name' => $name, 'role' => $role,
            'email' => $username.'@logsheet.test', 'password' => Hash::make('DemoLogsheet2026!'),
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function catalog(string $kind, string $code, string $name, ?int $parent = null, ?string $note = null, ?string $checklist = null): int
    {
        $table = DB::table('catalog');
        $id = (clone $table)->where(['kind' => $kind, 'code' => $code])->value('id');

        return $id ?? $table->insertGetId(['kind' => $kind, 'code' => $code, 'name' => $name, 'parent_id' => $parent,
            'note' => $note, 'checklist' => $checklist, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function plan(string $kind, string $title, int $target, ?int $template, int $operator, int $days, string $frequency): void
    {
        $plans = DB::table('plans');
        $keys = ['kind' => $kind, 'title' => $title, 'target_id' => $target, 'template_id' => $template];
        if (! (clone $plans)->where($keys)->exists()) {
            $plans->insert($keys + ['operator_id' => $operator, 'due_date' => today()->addDays($days)->toDateString(),
                'frequency' => $frequency, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
