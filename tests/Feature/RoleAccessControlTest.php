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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $supervisor;
    private User $worker;
    private User $otherWorker;
    private Khs $khs;
    private Kr $kr;
    private TahapPenagihan $tahap;
    private Pk $pk;
    private FotoDokumentasi $foto;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed([RoleAndPermissionSeeder::class, UserSeeder::class]);

        $this->admin = User::where('email', 'admin@fielddoc.test')->firstOrFail();
        $this->supervisor = User::where('email', 'supervisor@fielddoc.test')->firstOrFail();
        $this->worker = User::where('email', 'worker@fielddoc.test')->firstOrFail();

        $this->otherWorker = User::create([
            'username' => 'worker-other',
            'nama_lengkap' => 'Worker Lain',
            'email' => 'worker-other@fielddoc.test',
            'password' => 'password',
            'role' => 'WORKER',
        ]);
        $this->otherWorker->assignRole('worker');

        $this->khs = Khs::create([
            'nomor_khs' => 'KHS-TEST',
            'judul_kontrak' => 'Kontrak Test',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'status_kontrak' => 'AKTIF',
        ]);
        $this->kr = Kr::create([
            'khs_id' => $this->khs->id,
            'nomor_kr' => 'KR-TEST',
        ]);
        $this->tahap = TahapPenagihan::create([
            'kr_id' => $this->kr->id,
            'nomor_tahap' => 'Tahap Test',
            'status_penagihan' => 'DRAFT',
        ]);
        $this->pk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->worker->id,
            'nomor_pk' => 'PK-TEST',
            'nama_pekerjaan' => 'Pekerjaan Test',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'PROSES',
        ]);
        $this->foto = FotoDokumentasi::create([
            'pk_id' => $this->pk->id,
            'uploader_id' => $this->worker->id,
            'file_path_url' => 'foto_dokumentasi/existing.jpg',
            'status_verifikasi' => 'PENDING',
        ]);
    }

    public function test_seeded_accounts_and_admin_permissions_are_available(): void
    {
        $this->post(route('login'), [
            'email' => 'admin@fielddoc.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->admin);

        foreach ([
            'manage users', 'manage profile', 'view khs', 'manage khs', 'view kr', 'manage kr',
            'view tahap', 'manage tahap', 'lock tahap', 'create pk', 'edit pk', 'view pk',
            'view pk details', 'assign worker', 'upload foto', 'delete foto', 'view foto',
            'verify foto', 'export zip',
        ] as $permission) {
            $this->assertTrue($this->admin->can($permission), "Admin lacks {$permission}.");
        }

        $this->actingAs($this->admin)->get(route('users.index'))->assertOk();
        $this->patch(route('tahap.lock', $this->tahap), ['is_locked' => true])
            ->assertRedirect();
        $this->assertDatabaseHas('tahap_penagihans', [
            'id' => $this->tahap->id,
            'is_locked' => true,
        ]);
        $this->patch(route('tahap.lock', $this->tahap), ['is_locked' => false])
            ->assertRedirect();
        $this->assertDatabaseHas('tahap_penagihans', [
            'id' => $this->tahap->id,
            'is_locked' => false,
        ]);
    }

    public function test_role_seeder_renames_legacy_worker_role_case_sensitively(): void
    {
        $workerRole = $this->worker->roles()->firstOrFail();
        $workerRole->update(['name' => 'Worker']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->assertSame('worker', $this->worker->fresh()->roles()->firstOrFail()->name);
        $this->assertTrue($this->worker->fresh()->hasRole('worker'));
    }

    public function test_admin_can_manage_standalone_kr_records(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('kr.index'))->assertOk()->assertSee('KR-TEST');
        $this->get(route('kr.show', $this->kr))->assertOk()->assertSee('Tahap Test');
        $this->get(route('kr.create'))->assertOk()->assertSee('KHS Induk');
        $this->get(route('kr.edit', $this->kr))->assertOk();

        $response = $this->post(route('kr.store'), [
            'khs_id' => $this->khs->id,
            'nomor_kr' => 'KR-BARU',
            'spesifikasi_teknis' => 'Spesifikasi baru',
        ]);

        $newKr = Kr::where('nomor_kr', 'KR-BARU')->firstOrFail();
        $response->assertRedirect(route('kr.show', $newKr));
        $this->put(route('kr.update', $newKr), [
            'khs_id' => $this->khs->id,
            'nomor_kr' => 'KR-DIPERBARUI',
            'spesifikasi_teknis' => 'Spesifikasi diperbarui',
        ])->assertRedirect(route('kr.show', $newKr));
        $this->assertDatabaseHas('krs', [
            'id' => $newKr->id,
            'nomor_kr' => 'KR-DIPERBARUI',
        ]);

        $this->delete(route('kr.destroy', $newKr))->assertRedirect(route('kr.index'));
        $this->assertDatabaseMissing('krs', ['id' => $newKr->id]);
    }

    public function test_admin_can_change_pk_construction_status_from_detail_endpoint(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('pk.show', $this->pk))->assertOk()->assertSee('Ubah status konstruksi');
        $this->patch(route('pk.status', $this->pk), ['status_konstruksi' => 'SELESAI_100'])
            ->assertRedirect(route('pk.show', $this->pk));
        $this->assertDatabaseHas('pks', [
            'id' => $this->pk->id,
            'status_konstruksi' => 'SELESAI_100',
        ]);
        $this->get(route('pk.show', $this->pk))
            ->assertOk()
            ->assertSee('Status: Selesai 100%')
            ->assertSee('Pekerjaan telah selesai')
            ->assertDontSee('Upload Foto Dokumentasi Lapangan')
            ->assertDontSee('Hapus Foto');
        $this->post(route('foto.store', $this->pk), [])->assertForbidden();
        $this->delete(route('foto.destroy', $this->foto))->assertForbidden();
        $this->patch(route('foto.verify', $this->foto), ['status_verifikasi' => 'VALID'])->assertForbidden();

        $this->patch(route('pk.status', $this->pk), ['status_konstruksi' => 'PROSES'])
            ->assertRedirect(route('pk.show', $this->pk));
        $this->assertDatabaseHas('pks', [
            'id' => $this->pk->id,
            'status_konstruksi' => 'PROSES',
        ]);
        $this->get(route('pk.show', $this->pk))
            ->assertOk()
            ->assertSee('Status: Dalam proses')
            ->assertSee('Pekerjaan sedang berjalan');

        $this->patch(route('pk.status', $this->pk), ['status_konstruksi' => 'INVALID'])
            ->assertSessionHasErrors('status_konstruksi');
    }

    public function test_supervisor_can_manage_pks_and_verify_photos(): void
    {
        $this->actingAs($this->supervisor);

        $this->get(route('khs.index'))->assertOk();
        $this->get(route('khs.show', $this->khs))->assertOk();
        $this->get(route('pk.index'))->assertOk();
        $this->get(route('kr.index'))->assertOk()->assertSee('KR-TEST')->assertDontSee('+ Tambah KR');
        $this->get(route('kr.show', $this->kr))
            ->assertOk()
            ->assertSee('KR-TEST')
            ->assertDontSee(route('kr.edit', $this->kr));
        $this->get(route('pk.create'))->assertOk()->assertDontSee('worker_id');
        $this->get(route('pk.edit', $this->pk))
            ->assertOk()
            ->assertDontSee('worker_id')
            ->assertDontSee('status_konstruksi');
        $this->get(route('tahap.index'))->assertOk()->assertSee('Lock');

        $this->post(route('pk.store'), [
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->otherWorker->id,
            'nomor_pk' => 'PK-ASSIGNED',
            'nama_pekerjaan' => 'Pekerjaan Baru',
            'nilai_pekerjaan' => 2000,
            'status_konstruksi' => 'PROSES',
        ])->assertRedirect();
        $this->assertDatabaseHas('pks', [
            'nomor_pk' => 'PK-ASSIGNED',
            'worker_id' => null,
            'status_konstruksi' => 'PROSES',
        ]);
        $this->patch(route('foto.verify', $this->foto), ['status_verifikasi' => 'VALID'])
            ->assertRedirect();
        $this->assertDatabaseHas('foto_dokumentasis', [
            'id' => $this->foto->id,
            'status_verifikasi' => 'VALID',
        ]);
        $this->patch(route('pk.status', $this->pk), ['status_konstruksi' => 'SELESAI_100'])
            ->assertRedirect(route('pk.show', $this->pk));
        $this->assertDatabaseHas('pks', [
            'id' => $this->pk->id,
            'status_konstruksi' => 'SELESAI_100',
        ]);

        $this->patch(route('tahap.lock', $this->tahap), ['is_locked' => true])
            ->assertRedirect();
        $this->assertDatabaseHas('tahap_penagihans', [
            'id' => $this->tahap->id,
            'is_locked' => true,
        ]);

        $this->get(route('kr.create'))->assertForbidden();
        $this->get(route('kr.edit', $this->kr))->assertForbidden();
        $this->put(route('khs.update', $this->khs), [])->assertForbidden();
        $this->post(route('foto.store', $this->pk), [])->assertForbidden();
        $this->patch(route('foto.verify', $this->foto), ['status_verifikasi' => 'INVALID'])->assertForbidden();
    }

    public function test_worker_can_view_all_pks_and_upload_or_delete_photos_while_unlocked(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put($this->foto->file_path_url, 'test image');
        $otherPk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->otherWorker->id,
            'nomor_pk' => 'PK-OTHER',
            'nama_pekerjaan' => 'Pekerjaan Worker Lain',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'PROSES',
        ]);

        $this->actingAs($this->worker);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PK Dalam Proses');
        $this->get(route('pk.index'))
            ->assertOk()
            ->assertSee('PK-TEST')
            ->assertSee('PK-OTHER');
        $this->get(route('pk.show', $this->pk))->assertOk();
        $this->get(route('pk.show', $otherPk))->assertOk();
        $this->patch(route('pk.status', $otherPk), ['status_konstruksi' => 'SELESAI_100'])
            ->assertForbidden();

        $this->post(route('foto.store', $otherPk), ['foto' => UploadedFile::fake()->image('lapangan.jpg')])
            ->assertRedirect();
        $uploadedFoto = FotoDokumentasi::where('pk_id', $otherPk->id)
            ->latest('id')
            ->firstOrFail();

        $this->delete(route('foto.destroy', $uploadedFoto))->assertRedirect();
        $this->assertDatabaseMissing('foto_dokumentasis', ['id' => $uploadedFoto->id]);
        $otherWorkersPhoto = FotoDokumentasi::create([
            'pk_id' => $otherPk->id,
            'uploader_id' => $this->otherWorker->id,
            'file_path_url' => 'foto_dokumentasi/other-worker.jpg',
            'status_verifikasi' => 'PENDING',
        ]);
        Storage::disk('public')->put($otherWorkersPhoto->file_path_url, 'test image');
        $this->get(route('foto.view', $otherWorkersPhoto))->assertOk();
        $this->delete(route('foto.destroy', $otherWorkersPhoto))->assertRedirect();
        $this->assertDatabaseMissing('foto_dokumentasis', ['id' => $otherWorkersPhoto->id]);

        $completedPk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->otherWorker->id,
            'nomor_pk' => 'PK-SELESAI',
            'nama_pekerjaan' => 'Pekerjaan selesai',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'SELESAI_100',
        ]);
        $completedPhoto = FotoDokumentasi::create([
            'pk_id' => $completedPk->id,
            'uploader_id' => $this->otherWorker->id,
            'file_path_url' => 'foto_dokumentasi/completed.jpg',
            'status_verifikasi' => 'PENDING',
        ]);
        $this->post(route('foto.store', $completedPk), ['foto' => UploadedFile::fake()->image('completed.jpg')])
            ->assertForbidden();
        $this->delete(route('foto.destroy', $completedPhoto))->assertForbidden();

        $this->tahap->update(['is_locked' => true]);
        $this->post(route('foto.store', $this->pk), ['foto' => UploadedFile::fake()->image('locked.jpg')])
            ->assertForbidden();
        $this->delete(route('foto.destroy', $this->foto))->assertForbidden();

        $this->get(route('foto.view', $this->foto))->assertOk();
        $this->get(route('pk.edit', $this->pk))->assertForbidden();
        $this->get(route('khs.index'))->assertForbidden();
        $this->get(route('tahap.index'))->assertForbidden();
        $this->get(route('kr.index'))->assertForbidden();
        $this->get(route('kr.show', $this->kr))->assertForbidden();
        $this->patch(route('foto.verify', $this->foto), ['status_verifikasi' => 'VALID'])
            ->assertForbidden();
    }
}
