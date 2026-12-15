<?php

namespace App\Http\Controllers;

use App\Services\RazorpayMode;

use App\Models\Payment;
use App\Services\BatchPayments;
use App\Services\MarketplaceEarnings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rules\File;
use Razorpay\Api\Api;
use Throwable;

class MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->validate([
            'curriculum_id' => 'nullable|integer|exists:curricula,id',
            'course_id' => 'nullable|integer|min:1',
            'language' => 'nullable|string|max:80',
        ]);
        $curricula = DB::table('curricula')->orderBy('board')->orderBy('grade')->orderBy('subject')->get();
        $preference = DB::table('student_academic_preferences')->where('student_id', $user->id)->first();
        $query = DB::table('marketplace_courses')->join('users', 'users.id', '=', 'marketplace_courses.teacher_id')
            ->select('marketplace_courses.*', 'users.name as teacher');
        if ($user->role === 'teacher') {
            $query->where('teacher_id', $user->id);
        } elseif ($user->role === 'student') {
            $query->where('marketplace_courses.status', 'approved')
                ->when($filters['course_id'] ?? null, fn ($q, $id) => $q->where('marketplace_courses.id', $id))
                ->when($filters['curriculum_id'] ?? null, fn ($q, $id) => $q->where('curriculum_id', $id))
                ->when($filters['language'] ?? null, fn ($q, $language) => $q->where('language', $language));
            if ($preference) {
                $query->orderByRaw('(case when curriculum_id = ? then 1 else 0 end) desc', [$preference->curriculum_id])
                    ->orderByRaw('(case when language = ? then 1 else 0 end) desc', [$preference->language]);
            }
        }

        $courses = $query->orderByDesc('marketplace_courses.id')->paginate(15)->withQueryString();
        $ids = $courses->pluck('id');
        $batches = DB::table('course_batches')->whereIn('course_id', $ids)->orderBy('starts_on')->get()->groupBy('course_id');
        $batchIds = $batches->flatten(1)->pluck('id');
        $sessions = DB::table('batch_sessions')->whereIn('batch_id', $batchIds)->whereNull('cancelled_at')
            ->orderBy('starts_at')->get()->groupBy('batch_id');
        $subscriptions = DB::table('batch_subscriptions')->where('student_id', $user->id)
            ->whereIn('batch_id', $batchIds)->get()->keyBy('batch_id');
        $resources = DB::table('course_resources')->whereIn('course_id', $ids)
            ->when($user->role === 'student', fn ($q) => $q->where('status', 'approved'))->get()->groupBy('course_id');
        $paymentQuery = Payment::forMarketplace()
            ->when($user->role === 'student', fn ($q) => $q->where('payments.user_id', $user->id))
            ->when($user->role === 'teacher', fn ($q) => $q->where('teacher_id', $user->id)->where('payments.status', 'paid'));
        $totals = $user->role === 'student' ? null : (clone $paymentQuery)->where('payments.status', 'paid')
            ->select(DB::raw('SUM(payments.amount) as gross, SUM(payments.commission_paise) as platform, SUM(payments.teacher_paise) as teacher'))
            ->first();
        $payments = $paymentQuery->orderByDesc('payments.id')->paginate(15, ['*'], 'payments_page')->withQueryString();
        $refunds = DB::table('marketplace_refund_requests')->whereIn('payment_id', $payments->pluck('id'))->get()->keyBy('payment_id');
        $activeBatches = BatchPayments::activeFor($user->id)->whereIn('batch_id', $batchIds)->pluck('batch_id');
        $curriculumRequests = DB::table('curriculum_requests')
            ->when($user->role === 'teacher', fn ($q) => $q->where('teacher_id', $user->id))
            ->when($user->role === 'student', fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('id')->simplePaginate(10, ['*'], 'requests_page')->withQueryString();

        return view('marketplace.index', compact('user', 'curricula', 'courses', 'batches', 'sessions', 'subscriptions',
            'resources', 'payments', 'activeBatches', 'preference', 'filters', 'curriculumRequests', 'totals', 'refunds'));
    }

    public function curriculum(Request $request)
    {
        $data = $request->validate([
            'board' => 'required|string|max:80', 'grade' => 'required|integer|between:1,12',
            'subject' => 'required|string|max:100', 'academic_session' => 'required|regex:/^\d{4}-\d{2}$/',
            'variant' => 'nullable|string|max:80', 'version' => 'required|integer|between:1,65535',
            'source_url' => 'required|url:https|max:2048', 'syllabus' => 'required|string|max:20000',
        ]);
        $data['variant'] ??= '';
        $identity = collect($data)->except(['source_url', 'syllabus'])->all();
        abort_if(DB::table('curricula')->where($identity)->exists(), 422, 'This curriculum version already exists.');
        DB::table('curricula')->insert($data);

        return back()->with('success', 'Curriculum published.');
    }

    public function preferences(Request $request)
    {
        $data = $request->validate([
            'curriculum_id' => 'required|exists:curricula,id', 'medium' => 'nullable|string|max:80',
            'language' => 'nullable|string|max:80',
        ]);
        DB::table('student_academic_preferences')->upsert(
            [['student_id' => $request->user()->id] + $data], ['student_id'], ['curriculum_id', 'medium', 'language'],
        );

        return back()->with('success', 'Academic preferences saved.');
    }

    public function requestCurriculum(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'source_url' => 'required|url:https|max:2048',
            'syllabus' => 'required|string|max:20000',
        ]);
        DB::table('curriculum_requests')->insert($data + ['teacher_id' => $request->user()->id]);

        return back()->with('success', 'Curriculum request submitted.');
    }

    public function reviewCurriculum(Request $request, int $proposal)
    {
        $data = $request->validate(['status' => 'required|in:reviewed,needs_correction']);
        abort_unless(DB::table('curriculum_requests')->find($proposal), 404);
        DB::table('curriculum_requests')->where('id', $proposal)->update($data);

        return back()->with('success', 'Curriculum request status saved.');
    }

    public function course(Request $request)
    {
        $data = $request->validate([
            'curriculum_id' => 'required|exists:curricula,id', 'title' => 'required|string|max:150',
            'description' => 'required|string|max:5000', 'language' => 'required|string|max:80',
            'coverage' => 'required|string|max:5000', 'monthly_fee' => 'required|numeric|decimal:0,2|between:1,100000',
        ]);
        $data['monthly_paise'] = (int) round($data['monthly_fee'] * 100);
        unset($data['monthly_fee']);
        DB::table('marketplace_courses')->insert($data + [
            'teacher_id' => $request->user()->id, 'commission_bps' => MarketplaceEarnings::PLATFORM_COMMISSION_BPS,
        ]);

        return back()->with('success', 'Course and pricing submitted for review.');
    }

    public function reviewCourse(Request $request, int $course)
    {
        $this->findCourse($course);
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        DB::table('marketplace_courses')->where('id', $course)->update([
            'status' => $data['status'], 'commission_bps' => MarketplaceEarnings::PLATFORM_COMMISSION_BPS,
        ]);

        return back()->with('success', 'Course review saved.');
    }

    public function batch(Request $request, int $course)
    {
        $this->findCourse($course, $request->user()->id);
        $data = $request->validate([
            'name' => 'required|string|max:150', 'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
        ]);
        DB::table('course_batches')->insert($data + ['course_id' => $course]);

        return back()->with('success', 'Batch created.');
    }

    public function schedule(Request $request, int $batch)
    {
        $record = DB::table('course_batches')->find($batch);
        abort_unless($record, 404);
        $this->findCourse($record->course_id, $request->user()->id);
        $data = $request->validate([
            'topic' => 'required|string|max:150', 'meeting_url' => 'required|url:https|max:2048',
            'starts_at' => 'required|date_format:Y-m-d\TH:i', 'ends_at' => 'required|date_format:Y-m-d\TH:i|after:starts_at',
        ]);
        $start = Carbon::parse($data['starts_at'], 'Asia/Kolkata');
        $end = Carbon::parse($data['ends_at'], 'Asia/Kolkata');
        abort_unless($start->isFuture() && $start->toDateString() >= $record->starts_on
            && $end->toDateString() <= $record->ends_on, 422, 'Schedule a future class within the batch dates.');
        DB::table('batch_sessions')->insert([
            'batch_id' => $batch, 'topic' => $data['topic'], 'meeting_url' => $data['meeting_url'],
            'starts_at' => $start->setTimezone(config('app.timezone')), 'ends_at' => $end->setTimezone(config('app.timezone')),
        ]);

        return back()->with('success', 'Live class scheduled.');
    }

    public function meeting(Request $request, int $session)
    {
        $meeting = DB::table('batch_sessions')->find($session);
        abort_unless($meeting && !$meeting->cancelled_at && now()->lt($meeting->ends_at), 404);
        $batch = DB::table('course_batches')->find($meeting->batch_id);
        $user = $request->user();
        $course = $this->findCourse($batch->course_id);
        if ($user->role === 'student') {
            abort_unless($course->status === 'approved' && now()->gte($meeting->starts_at)
                && BatchPayments::activeFor($user->id)->where('batch_id', $batch->id)->exists(), 404);
        } elseif ($user->role === 'teacher') {
            abort_unless((int) $course->teacher_id === $user->id, 404);
        }

        return redirect()->away($meeting->meeting_url, 302, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function cancel(Request $request, int $session)
    {
        $meeting = DB::table('batch_sessions')->find($session);
        abort_unless($meeting, 404);
        $batch = DB::table('course_batches')->find($meeting->batch_id);
        $this->findCourse($batch->course_id, $request->user()->id);
        abort_unless(DB::table('batch_sessions')->where('id', $session)
            ->whereNull('completed_at')->whereNull('cancelled_at')->update(['cancelled_at' => now()]), 422);

        return back()->with('success', 'Live class cancelled.');
    }

    public function complete(Request $request, int $session)
    {
        $meeting = DB::table('batch_sessions')->find($session);
        abort_unless($meeting, 404);
        $batch = DB::table('course_batches')->find($meeting->batch_id);
        $this->findCourse($batch->course_id, $request->user()->id);
        abort_unless(DB::table('batch_sessions')->where('id', $session)->where('ends_at', '<=', now())
            ->whereNull('completed_at')->whereNull('cancelled_at')->update(['completed_at' => now()]), 422);

        return back()->with('success', 'Topic marked complete.');
    }

    public function receipt(Request $request, int $payment)
    {
        $record = Payment::where('user_id', $request->user()->id)->where('status', 'paid')
            ->whereNotNull('batch_id')->findOrFail($payment);
        $batch = DB::table('course_batches')->find($record->batch_id);
        $course = $this->findCourse($batch->course_id);
        $receipt = implode("\n", [
            'Payment receipt #'.$record->id,
            'Course: '.$course->title,
            'Batch: '.$batch->name,
            'Amount: INR '.number_format($record->amount, 2),
            'Payment reference: '.$record->razorpay_payment_id,
            'Captured: '.$record->captured_at,
            $record->method === 'simulation' ? 'No money charged.' : 'Status: Paid',
        ]);

        return response($receipt, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="payment-'.$record->id.'.txt"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function requestRefund(Request $request, int $payment)
    {
        Payment::where('user_id', $request->user()->id)->where('status', 'paid')
            ->whereNotNull('batch_id')->findOrFail($payment);
        $data = $request->validate(['reason' => 'required|string|max:2000']);
        try {
            DB::table('marketplace_refund_requests')->insert($data + [
                'payment_id' => $payment, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['reason' => 'A refund request already exists for this payment.']);
        }

        return back()->with('success', 'Refund request sent to the admin.');
    }

    public function reviewRefund(Request $request, int $payment)
    {
        $data = $request->validate([
            'status' => 'required|in:eligible,declined',
            'review_note' => 'required|string|max:2000',
        ]);
        abort_unless(DB::table('marketplace_refund_requests')->where('payment_id', $payment)
            ->where('status', 'pending')->update($data + [
                'reviewed_by' => $request->user()->id, 'updated_at' => now(),
            ]), 404);

        return back()->with('success', 'Refund request reviewed.');
    }

    public function upload(Request $request, int $course)
    {
        $this->findCourse($course, $request->user()->id);
        $data = $request->validate(['kind' => 'required|in:demo,note', 'title' => 'required|string|max:150', 'topic' => 'required|string|max:150']);
        $file = $request->validate(['file' => ['required', $data['kind'] === 'demo'
            ? File::types(['mp4'])->max(config('demo-videos.max_upload_mib') * 1024)
            : File::types(['pdf'])->max('10mb')]])['file'];
        $path = $file->store('marketplace', 'local');
        abort_unless($path, 500);
        try {
            DB::table('course_resources')->insert($data + ['course_id' => $course, 'path' => $path]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Resource submitted for review.');
    }

    public function reviewResource(Request $request, int $resource)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        abort_unless(DB::table('course_resources')->find($resource), 404);
        DB::table('course_resources')->where('id', $resource)->update($data);

        return back()->with('success', 'Resource review saved.');
    }

    public function resource(Request $request, int $resource)
    {
        $item = DB::table('course_resources')->find($resource);
        abort_unless($item, 404);
        $user = $request->user();
        $course = $this->findCourse($item->course_id, $user->role === 'teacher' ? $user->id : null);
        if ($user->role === 'student') {
            abort_unless($course->status === 'approved' && $item->status === 'approved', 404);
            if ($item->kind === 'note') {
                abort_unless(BatchPayments::activeFor($user->id)->whereIn('batch_id',
                    DB::table('course_batches')->where('course_id', $course->id)->select('id'))->exists(), 404);
            }
        }

        $disk = Storage::disk('local');
        abort_unless($disk->exists($item->path), 404);

        return response()->file($disk->path($item->path), [
            'Content-Type' => $item->kind === 'demo' ? 'video/mp4' : 'application/pdf',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function checkout(Request $request, int $batch)
    {
        $record = DB::table('course_batches')->find($batch);
        $today = now('Asia/Kolkata')->toDateString();
        abort_unless($record && $record->ends_on >= $today, 404);
        $course = $this->findCourse($record->course_id);
        abort_unless($course->status === 'approved', 404);
        $teacherDay = DB::table('users')->where('id', $course->teacher_id)->value('class_start_date');
        abort_if($teacherDay && $teacherDay > $record->ends_on, 422, 'This batch ends before the teacher is available.');
        $subscription = DB::table('batch_subscriptions')->where('student_id', $request->user()->id)
            ->where('batch_id', $batch)->first();
        if ($subscription) {
            $closing = Carbon::parse($record->ends_on, 'Asia/Kolkata')->addDay();
            abort_if(Carbon::parse($subscription->expires_at)->gte($closing), 422, 'Your subscription already covers the rest of this batch.');
            abort_if(Carbon::parse($subscription->expires_at)->gt(now()->addWeek()), 409,
                'Renewal opens seven days before your subscription expires.');
        }

        $simulate = !RazorpayMode::live() && app()->environment('local', 'testing') && !config('services.razorpay.enabled');
        $teacherFee = (int) $course->monthly_paise;
        $platformFee = MarketplaceEarnings::platformFeePerSide($teacherFee);
        $amount = $teacherFee + $platformFee;
        $fees = MarketplaceEarnings::estimateFees($amount, MarketplaceEarnings::settings());
        $receipt = (string) Str::uuid();
        $orderId = 'simulated_'.$receipt;
        if (!$simulate) {
            abort_unless(RazorpayMode::ready(), 503, 'Marketplace checkout is currently unavailable.');
            $api = new Api(config('services.razorpay.key'), config('services.razorpay.secret'));
            $order = $api->order->create(['amount' => $amount, 'currency' => 'INR', 'receipt' => $receipt, 'partial_payment' => false]);
            abort_unless(($order['amount'] ?? null) === $amount && ($order['currency'] ?? null) === 'INR'
                && str_starts_with($order['id'] ?? '', 'order_'), 502, 'Unexpected Razorpay order details.');
            $orderId = $order['id'];
        }

        $payment = new Payment;
        $payment->forceFill([
            'user_id' => $request->user()->id, 'batch_id' => $batch, 'amount' => $amount / 100,
            'is_live' => RazorpayMode::live(), 'status' => 'created', 'razorpay_order_id' => $orderId, 'commission_bps' => MarketplaceEarnings::PLATFORM_COMMISSION_BPS,
            'commission_paise' => 2 * $platformFee, 'teacher_paise' => $teacherFee - $platformFee,
        ] + $fees)->save();

        if ($simulate) {
            BatchPayments::capture($payment, ['id' => 'simulated_'.$receipt, 'method' => 'simulation']);

            return back()->with('success', 'Your subscription is active. No money was charged.');
        }

        return view('marketplace.checkout', [
            'user' => $request->user(), 'course' => $course, 'orderId' => $orderId,
            'amount' => $amount,
        ]);
    }

    private function findCourse(int $id, ?int $teacher = null): object
    {
        $course = DB::table('marketplace_courses')->when($teacher, fn ($q) => $q->where('teacher_id', $teacher))->find($id);
        abort_unless($course, 404);

        return $course;
    }
}
