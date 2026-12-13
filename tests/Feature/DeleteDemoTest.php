<?php

namespace Tests\Feature;

use App\Models\DemoVideo;
use App\Models\User;
use App\Services\DemoPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_confirm_permanent_deletion_and_real_payments_survive(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $video = DemoVideo::create(['title' => 'Fractions', 'user_id' => $teacher->id, 'file_path' => 'demo-videos/math.mp4']);
        $video->forceFill(['review_status' => DemoVideo::APPROVED, 'syllabus_path' => 'demo-syllabi/math.pdf',
            'hls_directory' => "demo-video-streams/$video->id/main"])->save();
        $files = [$video->file_path, $video->syllabus_path, $video->hls_directory.'/master.m3u8'];
        foreach ($files as $file) {
            $disk->put($file, 'sample');
        }
        $disk->put('demo-videos/other.mp4', 'other');
        $video->subscriptions()->create(['student_id' => $student->id]);
        foreach ([0, 1] as $live) {
            DB::table('demo_test_checkout_orders')->insert([
                'student_id' => $student->id, 'demo_video_id' => $video->id, 'amount_paise' => 100,
                'is_live' => $live, 'razorpay_order_id' => 'order_'.$live, 'created_at' => now(),
            ]);
        }
        $url = route('admin.demo-videos.destroy', $video);
        $confirm = ['confirm_delete' => 'DELETE'];
        foreach ([$student, $teacher] as $user) {
            $this->actingAs($user)->delete($url, $confirm)->assertForbidden();
        }
        $this->actingAs($admin)->get('/admin/demo-videos')->assertOk()->assertSee('Delete permanently');
        $this->delete($url)->assertSessionHasErrors('confirm_delete');
        $disk->assertExists($files);
        $this->delete($url, $confirm)->assertSessionHas('success');
        $this->assertDatabaseMissing('demo_videos', ['id' => $video->id]);
        $this->assertDatabaseCount('demo_video_subscriptions', 0);
        $disk->assertMissing($files);
        $disk->assertExists('demo-videos/other.mp4');
        $this->assertModelExists($teacher);
        $order = DB::table('demo_test_checkout_orders')->sole();
        $this->assertNull($order->demo_video_id);
        config(['services.razorpay.live' => true]);
        DemoPayments::settle($order, ['order_id' => 'order_1', 'id' => 'pay_test', 'status' => 'captured',
            'currency' => 'INR', 'amount' => 100]);
        $this->assertDatabaseHas('portal_notifications', ['user_id' => $admin->id, 'title' => 'Payment received after demo deletion']);
        $this->assertDatabaseCount('demo_video_subscriptions', 0);
    }

    public function test_admin_can_remove_rejected_records_without_a_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $video = DemoVideo::create(['title' => 'Missing upload', 'file_path' => 'demo-videos/gone.mp4']);
        $video->forceFill(['review_status' => DemoVideo::REJECTED])->save();
        $this->actingAs($admin)->get('/admin/demo-videos?cleanup=1')->assertOk()->assertSee('Missing upload');
        $this->delete(route('admin.demo-videos.destroy', $video), ['confirm_delete' => 'DELETE'])->assertSessionHas('success');
        $this->assertModelMissing($video);
    }
}
