<?php

namespace Tests\Feature\Api;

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
use Tests\TestCase;

class WorkerMobileApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $supervisor;
    private User $worker;
    private User $otherWorker;
    private TahapPenagihan $tahap;
    private Pk $pk;
    private Pk $otherPk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleAndPermissionSeeder::class, UserSeeder::class]);

        $this->admin = User::where('email', 'admin@fielddoc.test')->firstOrFail();
        $this->supervisor = User::where('email', 'supervisor@fielddoc.test')->firstOrFail();
        $this->worker = User::where('email', 'worker@fielddoc.test')->firstOrFail();
        $this->otherWorker = User::factory()->create();
        $this->otherWorker->assignRole('worker');

        $khs = Khs::create([
            'nomor_khs' => 'KHS-API',
            'judul_kontrak' => 'Kontrak API',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'status_kontrak' => 'AKTIF',
        ]);
        $kr = Kr::create([
            'khs_id' => $khs->id,
            'nomor_kr' => 'KR-API',
        ]);
        $this->tahap = TahapPenagihan::create([
            'kr_id' => $kr->id,
            'nomor_tahap' => 'Tahap API',
            'status_penagihan' => 'DRAFT',
        ]);
        $this->pk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->worker->id,
            'nomor_pk' => 'PK-API-WORKER',
            'nama_pekerjaan' => 'Pekerjaan Worker',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'PROSES',
        ]);
        $this->otherPk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->otherWorker->id,
            'nomor_pk' => 'PK-API-OTHER',
            'nama_pekerjaan' => 'Pekerjaan Worker Lain',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'PROSES',
        ]);
    }

    public function test_worker_can_login_but_admin_and_supervisor_cannot_use_the_mobile_api(): void
    {
        $this->postJson('/api/login', [
            'email' => 'worker@fielddoc.test',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'nama_lengkap', 'email', 'role']])
            ->assertJsonPath('user.id', $this->worker->id)
            ->assertJsonPath('user.role', 'worker');

        foreach ([$this->admin, $this->supervisor] as $user) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertForbidden()
                ->assertExactJson([
                    'message' => 'Akses ditolak. Aplikasi mobile khusus petugas lapangan (Worker).',
                ]);
        }

        $this->postJson('/api/login', [
            'email' => 'worker@fielddoc.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertExactJson(['message' => 'Email atau password salah.']);
    }

    public function test_api_login_returns_json_errors_without_an_accept_header(): void
    {
        $this->post('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->post('/api/login', [
            'email' => 'worker@fielddoc.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertExactJson(['message' => 'Email atau password salah.']);

        $this->get('/api/pk')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_worker_pk_list_contains_all_active_pks(): void
    {
        $completedPk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->worker->id,
            'nomor_pk' => 'PK-API-COMPLETED',
            'nama_pekerjaan' => 'Pekerjaan Selesai',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'SELESAI_100',
        ]);

        $response = $this->withToken($this->workerToken())->getJson('/api/pk');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'id' => $this->pk->id,
                'status_konstruksi' => 'DALAM PROSES',
                'fotos_count' => 0,
                'is_locked' => false,
            ])
            ->assertJsonFragment(['id' => $this->otherPk->id])
            ->assertJsonMissing(['id' => $completedPk->id]);
    }

    public function test_logout_revokes_the_current_sanctum_token(): void
    {
        $token = $this->workerToken();

        $this->withToken($token)->postJson('/api/logout')
            ->assertOk()
            ->assertJson(['message' => 'Berhasil logout.']);

        $this->withToken($token)->getJson('/api/pk')->assertUnauthorized();
    }

    public function test_pk_detail_returns_photos_in_upload_order_for_any_worker(): void
    {
        $firstPhoto = $this->createPhoto($this->pk, $this->worker, 'foto/first.jpg', now()->subMinute());
        $secondPhoto = $this->createPhoto($this->pk, $this->worker, 'foto/second.jpg', now());

        $this->withToken($this->workerToken())
            ->getJson('/api/pk/'.$this->pk->id)
            ->assertOk()
            ->assertJsonPath('id', $this->pk->id)
            ->assertJsonPath('is_locked', false)
            ->assertJsonPath('fotos.0.urutan', 1)
            ->assertJsonPath('fotos.0.id', $firstPhoto->id)
            ->assertJsonPath('fotos.1.urutan', 2)
            ->assertJsonPath('fotos.1.id', $secondPhoto->id);

        $this->withToken($this->workerToken())
            ->getJson('/api/pk/'.$this->otherPk->id)
            ->assertOk()
            ->assertJsonPath('id', $this->otherPk->id);
    }

    public function test_worker_can_upload_and_delete_photos_only_while_the_stage_is_unlocked(): void
    {
        Storage::fake('public');
        $token = $this->workerToken();

        $uploadResponse = $this->withToken($token)->post('/api/pk/'.$this->pk->id.'/fotos', [
            'foto' => UploadedFile::fake()->image('mobile.jpg'),
            'latitude' => '0',
            'longitude' => '-7.25',
            'timestamp_exif' => '2026-12-02 10:00:00',
        ]);

        $uploadResponse->assertCreated()
            ->assertJsonPath('data.latitude', '0')
            ->assertJsonPath('data.longitude', '-7.25');

        $photo = FotoDokumentasi::where('pk_id', $this->pk->id)->firstOrFail();
        Storage::disk('public')->assertExists($photo->file_path_url);

        $this->withToken($token)->deleteJson('/api/fotos/'.$photo->id)
            ->assertOk()
            ->assertJson(['message' => 'Foto berhasil dihapus.']);
        Storage::disk('public')->assertMissing($photo->file_path_url);
        $this->assertDatabaseMissing('foto_dokumentasis', ['id' => $photo->id]);

        $otherWorkerPhoto = $this->createPhoto($this->otherPk, $this->otherWorker, 'foto/other.jpg', now());
        Storage::disk('public')->put($otherWorkerPhoto->file_path_url, 'image');
        $this->withToken($token)->deleteJson('/api/fotos/'.$otherWorkerPhoto->id)
            ->assertOk()
            ->assertJson(['message' => 'Foto berhasil dihapus.']);

        $this->withToken($token)->post('/api/pk/'.$this->otherPk->id.'/fotos', [
            'foto' => UploadedFile::fake()->image('other-upload.jpg'),
        ])->assertCreated();

        $completedPk = Pk::create([
            'tahap_id' => $this->tahap->id,
            'worker_id' => $this->otherWorker->id,
            'nomor_pk' => 'PK-API-COMPLETED-PHOTO',
            'nama_pekerjaan' => 'Pekerjaan Selesai',
            'nilai_pekerjaan' => 1000,
            'status_konstruksi' => 'SELESAI_100',
        ]);
        $completedPhoto = $this->createPhoto($completedPk, $this->otherWorker, 'foto/completed.jpg', now());
        Storage::disk('public')->put($completedPhoto->file_path_url, 'image');
        $this->withToken($token)->post('/api/pk/'.$completedPk->id.'/fotos', [
            'foto' => UploadedFile::fake()->image('completed-upload.jpg'),
        ])->assertForbidden();
        $this->withToken($token)->deleteJson('/api/fotos/'.$completedPhoto->id)->assertForbidden();

        $lockedPhoto = $this->createPhoto($this->pk, $this->worker, 'foto/locked.jpg', now());
        Storage::disk('public')->put($lockedPhoto->file_path_url, 'image');
        $this->tahap->update(['is_locked' => true]);
        $lockedMessage = 'Foto tidak dapat diubah karena PK selesai atau tahap penagihan dikunci.';

        $this->withToken($token)->post('/api/pk/'.$this->pk->id.'/fotos', [
            'foto' => UploadedFile::fake()->image('locked-upload.jpg'),
        ])->assertForbidden()->assertJson(['message' => $lockedMessage]);

        $this->withToken($token)->deleteJson('/api/fotos/'.$lockedPhoto->id)
            ->assertForbidden()
            ->assertJson(['message' => $lockedMessage]);
        Storage::disk('public')->assertExists($lockedPhoto->file_path_url);
        $this->assertDatabaseHas('foto_dokumentasis', ['id' => $lockedPhoto->id]);
    }

    private function workerToken(): string
    {
        return $this->postJson('/api/login', [
            'email' => 'worker@fielddoc.test',
            'password' => 'password',
        ])->assertOk()->json('token');
    }

    private function createPhoto(Pk $pk, User $uploader, string $path, $createdAt): FotoDokumentasi
    {
        return FotoDokumentasi::create([
            'pk_id' => $pk->id,
            'uploader_id' => $uploader->id,
            'file_path_url' => $path,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
            'status_verifikasi' => 'PENDING',
        ]);
    }
}
