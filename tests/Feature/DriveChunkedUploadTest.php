<?php

namespace Tests\Feature;

use App\Models\DriveFile;
use App\Models\DriveFileRequest;
use App\Models\Role;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriveChunkedUploadTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::create([
            'name' => 'superadmin',
            'label' => 'Superadmin',
            'is_superadmin' => true,
        ]);

        return User::create([
            'name' => 'Admin Test',
            'username' => 'admintest',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
        ]);
    }

    public function test_chunked_upload_merges_into_single_identical_file_and_handles_retry(): void
    {
        Storage::fake('local');
        $user = $this->createSuperAdmin();

        // Build deterministic binary payload split into 3 chunks
        $part0 = str_repeat('A', 2048);
        $part1 = str_repeat('B', 2048);
        $part2 = str_repeat('C', 1024);
        $fullPayload = $part0 . $part1 . $part2;
        $totalSize = strlen($fullPayload);
        $uploadId = 'testupload1234567890';

        // Simulate parallel out-of-order arrival: chunk 2 arrives FIRST, then chunk 0, then chunk 1 twice (retry)
        $this->actingAs($user)->post('/admin/drive/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk' => UploadedFile::fake()->createWithContent('sample.mp4', $part2),
            'chunk_index' => 2,
            'total_chunks' => 3,
        ])->assertOk()->assertJson(['success' => true, 'chunk_index' => 2]);

        $this->actingAs($user)->post('/admin/drive/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk' => UploadedFile::fake()->createWithContent('sample.mp4', $part0),
            'chunk_index' => 0,
            'total_chunks' => 3,
        ])->assertOk()->assertJson(['success' => true, 'chunk_index' => 0]);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->actingAs($user)->post('/admin/drive/upload-chunk', [
                'upload_id' => $uploadId,
                'chunk' => UploadedFile::fake()->createWithContent('sample.mp4', $part1),
                'chunk_index' => 1,
                'total_chunks' => 3,
            ])->assertOk()->assertJson(['success' => true, 'chunk_index' => 1]);
        }

        // Complete / finalize into 1 single file
        $resComplete = $this->actingAs($user)->post('/admin/drive/upload-chunk/complete', [
            'upload_id' => $uploadId,
            'total_chunks' => 3,
            'total_size' => $totalSize,
            'filename' => 'sample.mp4',
            'mime_type' => 'video/mp4',
        ]);
        $resComplete->assertOk()->assertJson(['success' => true, 'completed' => true]);

        $driveFile = DriveFile::first();
        $this->assertNotNull($driveFile);
        $this->assertSame('sample.mp4', $driveFile->name);
        $this->assertSame($totalSize, $driveFile->size);

        // Verify stored as 1 single file, byte-for-byte identical, and temp chunk dir deleted
        $storedContent = Storage::disk('local')->get($driveFile->path);
        $this->assertSame(hash('sha256', $fullPayload), hash('sha256', $storedContent));
        $this->assertFalse(is_dir(Storage::disk('local')->path("drive/_chunks/u{$user->id}_{$uploadId}")));

        // Verify preview supports HTTP Range (206 Partial Content)
        $preview = $this->actingAs($user)->get("/admin/drive/{$driveFile->id}/preview", [
            'Range' => 'bytes=0-99',
        ]);
        $preview->assertStatus(206);
        $this->assertSame('bytes', $preview->headers->get('Accept-Ranges'));
    }

    public function test_cancel_chunked_upload_deletes_temp_part(): void
    {
        Storage::fake('local');
        $user = $this->createSuperAdmin();
        $uploadId = 'canceltest1234567890';

        $this->actingAs($user)->post('/admin/drive/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk' => UploadedFile::fake()->createWithContent('video.mp4', str_repeat('X', 1024)),
            'chunk_index' => 0,
            'total_chunks' => 2,
        ])->assertOk();

        $chunkDir = Storage::disk('local')->path("drive/_chunks/u{$user->id}_{$uploadId}");
        $this->assertTrue(is_dir($chunkDir));

        $this->actingAs($user)->post('/admin/drive/upload-chunk/cancel', [
            'upload_id' => $uploadId,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertFalse(is_dir($chunkDir));
    }

    public function test_file_request_chunked_upload_and_unlimited_storage_setting(): void
    {
        Storage::fake('local');
        $user = $this->createSuperAdmin();

        // Update setting to 0 GB (Unlimited)
        $this->actingAs($user)->put('/admin/settings', [
            'project_name' => 'My Drive',
            'site_name' => 'My Drive',
            'drive_max_storage_gb' => 0,
        ])->assertRedirect();

        $this->assertSame(0, (int) SiteSetting::first()->drive_max_storage);

        // Create unlimited file request (max_file_size = 0)
        $fr = DriveFileRequest::create([
            'user_id' => $user->id,
            'token' => 'tokentest123456',
            'title' => 'Upload Video',
            'max_files' => 5,
            'max_file_size' => 0,
            'is_active' => true,
        ]);

        $p0 = str_repeat('V', 1500);
        $p1 = str_repeat('W', 1500);
        $payload = $p0 . $p1;

        // Send out-of-order chunks then complete
        $this->post("/upload-request/{$fr->token}/chunk", [
            'upload_id' => 'frtest1234567890',
            'chunk' => UploadedFile::fake()->createWithContent('clip.mp4', $p1),
            'chunk_index' => 1,
            'chunk_offset' => 1500,
            'total_chunks' => 2,
            'total_size' => strlen($payload),
        ])->assertOk()->assertJson(['success' => true]);

        $this->post("/upload-request/{$fr->token}/chunk", [
            'upload_id' => 'frtest1234567890',
            'chunk' => UploadedFile::fake()->createWithContent('clip.mp4', $p0),
            'chunk_index' => 0,
            'chunk_offset' => 0,
            'total_chunks' => 2,
            'total_size' => strlen($payload),
        ])->assertOk()->assertJson(['success' => true]);

        $this->post("/upload-request/{$fr->token}/chunk/complete", [
            'upload_id' => 'frtest1234567890',
            'total_chunks' => 2,
            'total_size' => strlen($payload),
            'filename' => 'clip.mp4',
            'mime_type' => 'video/mp4',
        ])->assertOk()->assertJson(['success' => true, 'completed' => true]);

        $file = DriveFile::where('name', 'clip.mp4')->first();
        $this->assertNotNull($file);
        $this->assertSame(strlen($payload), $file->size);
        $this->assertSame($payload, Storage::disk('local')->get($file->path));
    }

    public function test_public_share_link_shows_google_drive_video_viewer_without_login(): void
    {
        Storage::fake('local');
        $user = $this->createSuperAdmin();

        $payload = str_repeat('M', 4096);
        Storage::disk('local')->put("drive/{$user->id}/demo.mp4", $payload);

        $video = DriveFile::create([
            'user_id' => $user->id,
            'name' => 'demo-video.mp4',
            'slug' => 'demo-video-abc123',
            'type' => 'file',
            'mime_type' => 'video/mp4',
            'size' => strlen($payload),
            'path' => "drive/{$user->id}/demo.mp4",
            'extension' => 'mp4',
        ]);

        // Create public share link as owner
        $shareRes = $this->actingAs($user)->postJson("/admin/drive/{$video->id}/share", [
            'type' => 'link',
            'permission' => 'view',
        ]);
        $shareRes->assertOk()->assertJson(['success' => true]);
        $token = $shareRes->json('share.token');
        $this->assertNotEmpty($token);

        // Verify share-link lookup returns existing link
        $this->actingAs($user)->getJson("/admin/drive/{$video->id}/share-link")
            ->assertOk()
            ->assertJson(['exists' => true]);

        // Log out (guest / unauthenticated public visitor!)
        auth()->logout();

        // Guest visits /shared/{token} -> sees HTML video player directly (no login redirect!)
        $viewerRes = $this->get("/shared/{$token}");
        $viewerRes->assertOk();
        $viewerRes->assertSee('demo-video.mp4');
        $viewerRes->assertSee('<video', false);
        $viewerRes->assertSee("/shared/{$token}/stream", false);

        // Guest streams video with HTTP Range (206 Partial Content) without login
        $streamRes = $this->get("/shared/{$token}/stream", ['Range' => 'bytes=0-199']);
        $streamRes->assertStatus(206);
        $this->assertSame('bytes', $streamRes->headers->get('Accept-Ranges'));

        // Guest downloads file without login
        $dlRes = $this->get("/shared/{$token}/download");
        $dlRes->assertOk();
    }
}
