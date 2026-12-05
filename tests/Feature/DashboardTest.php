<?php

namespace Tests\Feature;

use App\Models\FotoDokumentasi;
use App\Models\Khs;
use App\Models\Kr;
use App\Models\Pk;
use App\Models\TahapPenagihan;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $supervisor;
    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(UserSeeder::class);

        $this->admin = User::where('email', 'admin@fielddoc.test')->firstOrFail();
        $this->supervisor = User::where('email', 'supervisor@fielddoc.test')->firstOrFail();
        $this->worker = User::where('email', 'worker@fielddoc.test')->firstOrFail();

        $khs = Khs::create([
            'nomor_khs' => 'KHS-DASHBOARD',
            'judul_kontrak' => 'Kontrak dashboard',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'status_kontrak' => 'AKTIF',
        ]);
        $kr = Kr::create(['khs_id' => $khs->id, 'nomor_kr' => 'KR-DASHBOARD']);
        $draft = TahapPenagihan::create([
            'kr_id' => $kr->id,
            'nomor_tahap' => 'Tahap Draft',
            'status_penagihan' => 'DRAFT',
        ]);
        $paid = TahapPenagihan::create([
            'kr_id' => $kr->id,
            'nomor_tahap' => 'Tahap Cair',
            'status_penagihan' => 'DICAIRKAN',
        ]);
        $inProgress = Pk::create([
            'tahap_id' => $draft->id,
            'worker_id' => $this->worker->id,
            'nomor_pk' => 'PK-DASHBOARD-1',
            'nama_pekerjaan' => 'Pekerjaan berlangsung',
            'nilai_pekerjaan' => 15000000,
            'status_konstruksi' => 'PROSES',
        ]);
        Pk::create([
            'tahap_id' => $paid->id,
            'worker_id' => $this->worker->id,
            'nomor_pk' => 'PK-DASHBOARD-2',
            'nama_pekerjaan' => 'Pekerjaan selesai',
            'nilai_pekerjaan' => 8500000,
            'status_konstruksi' => 'SELESAI_100',
        ]);
        FotoDokumentasi::create([
            'pk_id' => $inProgress->id,
            'uploader_id' => $this->worker->id,
            'file_path_url' => 'foto_dokumentasi/dashboard.jpg',
            'status_verifikasi' => 'PENDING',
        ]);
    }

    public function test_admin_sees_minimal_dashboard_metrics_and_add_kr_shortcut(): void
    {
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total KR Aktif')
            ->assertSee('PK Dalam Proses')
            ->assertSee('PK Selesai 100%')
            ->assertSee('Tahap Penagihan Berjalan')
            ->assertSee('+ Tambah KR')
            ->assertSee(route('kr.index'), false)
            ->assertDontSee('Tambah KHS')
            ->assertDontSee('Aktivitas pekerjaan')
            ->assertDontSee('Status penagihan')
            ->assertDontSee('Aktivitas terbaru')
            ->assertDontSee('Foto menunggu verifikasi');
    }

    public function test_worker_dashboard_only_includes_modules_allowed_by_their_role(): void
    {
        $this->actingAs($this->worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PK Dalam Proses')
            ->assertSee('PK Selesai 100%')
            ->assertDontSee('Total KR Aktif')
            ->assertDontSee('Tahap Penagihan Berjalan')
            ->assertDontSee('+ Tambah KR')
            ->assertDontSee(route('kr.index'), false)
            ->assertDontSee('Tambah KHS');
    }

    public function test_worker_dashboard_counts_pks_assigned_to_any_worker(): void
    {
        $otherWorker = User::factory()->create();
        $otherWorker->assignRole('worker');
        Pk::create([
            'tahap_id' => TahapPenagihan::where('nomor_tahap', 'Tahap Draft')->value('id'),
            'worker_id' => $otherWorker->id,
            'nomor_pk' => 'PK-DASHBOARD-OTHER-WORKER',
            'nama_pekerjaan' => 'Pekerjaan worker lain',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'PROSES',
        ]);

        $this->actingAs($this->worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', function ($metrics): bool {
                $this->assertSame(2, $metrics[0]['value']);
                $this->assertSame(1, $metrics[1]['value']);

                return true;
            });
    }

    public function test_supervisor_dashboard_has_read_only_kr_metrics(): void
    {
        $this->actingAs($this->supervisor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total KR Aktif')
            ->assertSee('PK Dalam Proses')
            ->assertSee('PK Selesai 100%')
            ->assertSee('Tahap Penagihan Berjalan')
            ->assertSee(route('kr.index'), false)
            ->assertDontSee('+ Tambah KR')
            ->assertDontSee('Tambah KHS');
    }
}
