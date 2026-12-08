<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LogsheetTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_can_sign_in_and_open_core_pages(): void
    {
        $this->post('/masuk', ['username' => 'admin', 'password' => 'DemoLogsheet2026!'])->assertRedirect('/');
        foreach ([
            '/', '/work-order', '/work-order/baru', '/work-order/1', '/work-order/1/edit',
            '/laporan', '/pengguna', '/pengguna/baru', '/pengguna/1/edit', '/master/divisi',
            '/master/area', '/master/equipment', '/master/parameter', '/master/opsi',
            '/master/tower-pm', '/master/area-pm', '/master/equipment-pm', '/master/template-pm',
            '/master/template-pm/baru', '/jadwal/work-order', '/jadwal/work-order/baru',
            '/jadwal/pm', '/jadwal/pm/baru', '/jadwal/pm/3', '/monitoring',
        ] as $page) {
            $this->get($page)->assertOk();
        }

        $area = DB::table('catalog')->where('code', 'AB')->value('id');
        $equipment = DB::table('catalog')->where('code', 'AB-001')->value('id');
        $this->get("/monitoring/area/$area")->assertOk();
        $this->get("/monitoring/peralatan/$equipment")->assertOk()->assertSee('Riwayat Pembacaan');
        $this->get('/laporan/ekspor?late=1')->assertOk()->assertDownload('laporan-work-order.csv');
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_work_order_transitions_respect_role_and_create_history(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $operator = User::where('username', 'operator')->firstOrFail();
        $area = DB::table('catalog')->where('code', 'AB')->value('id');

        $this->actingAs($admin)->post('/work-order', [
            'title' => 'Uji operasional', 'area_id' => $area, 'operator_id' => $operator->id,
            'due_date' => today()->toDateString(), 'priority' => 'Tinggi',
        ])->assertRedirect();
        $job = DB::table('jobs_logsheet')->where('title', 'Uji operasional')->first();
        $this->assertNotNull($job);
        $url = "/work-order/{$job->id}/status";
        $this->actingAs($operator)->get('/work-order/2')->assertNotFound();
        $this->actingAs($operator)->patch($url, ['status' => 'Dalam Proses'])->assertRedirect();
        $this->patch($url, ['status' => 'Menunggu Persetujuan'])->assertRedirect();
        $this->patch($url, ['status' => 'Disetujui'])->assertForbidden();
        $this->actingAs($admin)->patch($url, ['status' => 'Disetujui'])->assertRedirect();
        $this->assertDatabaseHas('jobs_logsheet', ['id' => $job->id, 'status' => 'Disetujui']);
        $this->assertDatabaseHas('job_events', ['job_id' => $job->id, 'status' => 'Disetujui']);
    }

    public function test_monthly_pm_schedule_is_repeatable_and_requires_a_complete_checklist(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $operator = User::where('username', 'operator')->firstOrFail();
        $equipment = DB::table('catalog')->where('kind', 'equipment-pm')->value('id');
        $template = DB::table('catalog')->where('code', 'PM-POMPA')->value('id');
        $data = ['title' => 'Inspeksi tahunan uji', 'target_id' => $equipment, 'template_id' => $template,
            'operator_id' => $operator->id, 'due_date' => '2030-01-31', 'frequency' => 'Bulanan'];
        $this->actingAs($admin)->post('/jadwal/pm', $data)->assertRedirect('/jadwal/pm');
        $this->post('/jadwal/pm', $data)->assertRedirect('/jadwal/pm');
        $rows = DB::table('plans')->where('title', $data['title'])->orderBy('due_date')->get();
        $this->assertCount(12, $rows);
        $this->assertSame('2030-02-28', $rows[1]->due_date);
        $this->assertSame('2030-03-31', $rows[2]->due_date);
        $url = "/jadwal/pm/{$rows[0]->id}/checklist";
        $this->actingAs($operator)->patch($url, ['checked' => [0]])->assertSessionHasErrors('checked');
        $this->patch($url, ['checked' => [0, 1, 2], 'completion_notes' => 'Semua diperiksa'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('plans', ['id' => $rows[0]->id, 'status' => 'Selesai', 'completion_notes' => 'Semua diperiksa']);
    }

    public function test_readings_are_validated_against_equipment_and_persisted_once(): void
    {
        $operator = User::where('username', 'operator')->firstOrFail();
        $equipment = DB::table('catalog')->where('code', 'AB-001')->value('id');
        $ownParameter = DB::table('catalog')->where('code', 'AB-P')->value('id');
        $otherParameter = DB::table('catalog')->where('code', 'CH-TEMP')->value('id');
        $url = "/monitoring/peralatan/$equipment";
        $data = ['recorded_at' => now()->subDays(2)->setTime(10, 17)->format('Y-m-d\TH:i'), 'value' => '4.25'];
        $this->actingAs($operator)->post($url, $data + ['parameter_id' => $otherParameter])->assertSessionHasErrors('parameter_id');
        $this->post($url, $data + ['parameter_id' => $ownParameter])->assertRedirect("$url?parameter=$ownParameter");
        $this->post($url, $data + ['parameter_id' => $ownParameter])->assertSessionHasErrors('recorded_at');
    }

    public function test_linked_catalog_record_cannot_be_deleted(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $division = DB::table('catalog')->where('code', 'MEC')->value('id');
        $this->actingAs($admin)->delete("/master/divisi/$division")->assertSessionHas('notice');
        $this->assertDatabaseHas('catalog', ['id' => $division]);
    }
}
