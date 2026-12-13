@extends($user->role === 'admin' ? 'layouts.admin' : 'layouts.workspace')
@section('title', 'Course marketplace')

@section('content')
    @php
        $role = $user->role;
        $prefix = $role.'.marketplace.';
        $syllabuses = $curricula->keyBy('id');
        $money = fn ($paise) => '₹'.number_format($paise / 100, 2);
    @endphp
    <link rel="stylesheet" href="{{ asset('marketplace.css') }}">
    <div class="marketplace">
        <h1>{{ $role === 'student' ? 'Find a course' : 'Course marketplace' }}</h1>

        @if($role === 'admin')
            <details class="market-card">
                <summary>Publish a board syllabus</summary>
                <form method="post" action="{{ route($prefix.'curriculum') }}" class="market-form">
                    @csrf
                    <label>Board <input name="board" required maxlength="80" placeholder="CBSE or UP Board"></label>
                    <label>Class <input name="grade" type="number" min="1" max="12" required></label>
                    <label>Subject <input name="subject" required maxlength="100"></label>
                    <label>Academic session <input name="academic_session" placeholder="2026-27" pattern="[0-9]{4}-[0-9]{2}" required></label>
                    <label>Subject variant or code <input name="variant" maxlength="80"></label>
                    <label>Version <input name="version" type="number" min="1" max="65535" value="1" required></label>
                    <label>Official source URL <input name="source_url" type="url" required></label>
                    <label class="market-wide">Chapters and topics <textarea name="syllabus" rows="5" required></textarea></label>
                    <button>Publish curriculum</button>
                </form>
            </details>
            <details class="market-card">
                <summary>Published curricula ({{ $curricula->count() }})</summary>
                @foreach($curricula as $curriculum)
                    <p>{{ $curriculum->board }} · Class {{ $curriculum->grade }} · {{ $curriculum->subject }} {{ $curriculum->variant }} · {{ $curriculum->academic_session }} · v{{ $curriculum->version }} <a href="{{ $curriculum->source_url }}">Official source</a></p>
                @endforeach
            </details>
        @elseif($role === 'teacher')
            <details class="market-card" @if($courses->isEmpty()) open @endif>
                <summary>Submit a course</summary>
                @if($curricula->isEmpty())
                    <p>Courses can be submitted once an admin publishes a curriculum.</p>
                @else
                    <form method="post" action="{{ route($prefix.'course') }}" class="market-form">
                        @csrf
                        @include('marketplace.curriculum-select', ['selected' => old('curriculum_id'), 'required' => true])
                        <label>Course name <input name="title" value="{{ old('title') }}" required maxlength="150"></label>
                        <label>Teaching language <input name="language" value="{{ old('language') }}" required maxlength="80"></label>
                        <label>Monthly teaching fee in INR <input name="monthly_fee" value="{{ old('monthly_fee') }}" type="number" min="1" max="100000" step=".01" required></label>
                        <p>Seekhoza deducts a 10% platform fee from your teaching fee.</p>
                        <label>Description <textarea name="description" required>{{ old('description') }}</textarea></label>
                        <label>Syllabus coverage <textarea name="coverage" required placeholder="Full syllabus, selected chapters or revision">{{ old('coverage') }}</textarea></label>
                        <button>Submit for approval</button>
                    </form>
                @endif
            </details>
        @else
            <form class="market-card market-form" method="get" action="{{ route($prefix.'index') }}">
                @include('marketplace.curriculum-select', ['selected' => $filters['curriculum_id'] ?? null, 'required' => false])
                <label>Teaching language <input name="language" value="{{ $filters['language'] ?? '' }}" maxlength="80"></label>
                <button>Filter courses</button>
                <a href="{{ route($prefix.'index') }}">Clear filters</a>
            </form>
            @if($curricula->isNotEmpty())
                <details class="market-card">
                    <summary>Academic preferences</summary>
                    <form class="market-form" method="post" action="{{ route($prefix.'preferences') }}">
                        @csrf
                        @include('marketplace.curriculum-select', ['selected' => $preference->curriculum_id ?? null, 'required' => true])
                        <label>School medium <input name="medium" value="{{ $preference->medium ?? '' }}" maxlength="80"></label>
                        <label>Preferred teaching language <input name="language" value="{{ $preference->language ?? '' }}" maxlength="80"></label>
                        <button>Save preferences</button>
                    </form>
                </details>
            @endif
        @endif

        @if($role !== 'student')
            <details class="market-card">
                <summary>Curriculum requests</summary>
                @if($role === 'teacher')
                    <form class="market-form" method="post" action="{{ route($prefix.'request-curriculum') }}">
                        @csrf
                        <label>Board, class, subject and session <input name="title" maxlength="150" required></label>
                        <label>Official source URL <input type="url" name="source_url" required></label>
                        <label>Chapters and topics <textarea name="syllabus" required></textarea></label>
                        <button>Submit request</button>
                    </form>
                @endif
                @forelse($curriculumRequests as $proposal)
                    <h3>{{ $proposal->title }}</h3>
                    <p>{{ ucfirst(str_replace('_', ' ', $proposal->status)) }} · <a href="{{ $proposal->source_url }}">Official source</a></p>
                    <p class="market-syllabus">{{ $proposal->syllabus }}</p>
                    @if($role === 'admin')
                        <form method="post" action="{{ route($prefix.'review-curriculum', $proposal->id) }}">
                            @csrf
                            <button name="status" value="reviewed">Mark reviewed</button>
                            <button name="status" value="needs_correction">Request corrections</button>
                        </form>
                    @endif
                @empty
                    <p>No curriculum requests yet.</p>
                @endforelse
                {{ $curriculumRequests->links() }}
            </details>
        @endif

        @forelse($courses as $course)
            @php
                $curriculum = $syllabuses[$course->curriculum_id];
                $courseBatches = $batches->get($course->id, collect());
                $courseActive = $courseBatches->pluck('id')->intersect($activeBatches)->isNotEmpty();
                $studentPrice = \App\Services\MarketplaceEarnings::studentTotal((int) $course->monthly_paise);
            @endphp
            <article class="market-card">
                <h2>{{ $course->title }}</h2>
                <p>{{ $curriculum->board }} · Class {{ $curriculum->grade }} · {{ $curriculum->subject }} {{ $curriculum->variant }} · {{ $curriculum->academic_session }}</p>
                <p>{{ $course->teacher }} · {{ $course->language }} · <strong>{{ $money($role === 'student' ? $studentPrice : $course->monthly_paise) }} / month</strong>
                    @if($role !== 'student') · {{ ucfirst($course->status) }} @endif
                </p>
                @if($role !== 'student')
                    <p>Teacher platform fee (10%) {{ $money($studentPrice - $course->monthly_paise) }} · Teacher share before gateway charges {{ $money(2 * $course->monthly_paise - $studentPrice) }}@if($role === 'admin') · Student pays {{ $money($studentPrice) }} / month @endif</p>
                @endif
                <p>{{ $course->description }}</p>
                <p><strong>Coverage</strong> {{ $course->coverage }}</p>
                <details>
                    <summary>Official syllabus</summary>
                    <p class="market-syllabus">{{ $curriculum->syllabus }}</p>
                    <a href="{{ $curriculum->source_url }}">Official source</a>
                </details>
                @if($role === 'admin')
                    <form class="market-form" method="post" action="{{ route($prefix.'review-course', $course->id) }}">
                        @csrf
                        <div><button name="status" value="approved">Approve course and fee</button> <button name="status" value="rejected">Reject</button></div>
                    </form>
                @endif
                @include('marketplace.resources')
                @if($role === 'teacher')
                    <details>
                        <summary>Create a batch</summary>
                        <form class="market-form" method="post" action="{{ route($prefix.'batch', $course->id) }}">
                            @csrf
                            <label>Batch name <input name="name" required maxlength="150"></label>
                            <label>Start date <input type="date" name="starts_on" required></label>
                            <label>End date <input type="date" name="ends_on" required></label>
                            <button>Create batch</button>
                        </form>
                    </details>
                @endif
                @forelse($courseBatches as $batch)
                    @include('marketplace.batch')
                @empty
                    <p>No live batches scheduled.</p>
                @endforelse
            </article>
        @empty
            <p>No courses found.</p>
        @endforelse
        {{ $courses->links() }}

        <section class="market-card">
            <h2>{{ $role === 'teacher' ? 'Earnings ledger' : 'Payment history' }}</h2>
            @if($role !== 'student')
                <p><a href="{{ route($role.'.earnings.index') }}">View earnings and fee breakdown</a></p>
            @endif
            @if($totals && $payments->isNotEmpty())
                <p>@if($role === 'admin') {{ \App\Services\RazorpayMode::live() ? 'Captured live payments' : 'Captured test payments' }} {{ $money(round($totals->gross * 100)) }} · Platform share {{ $money($totals->platform ?? 0) }} · @endif Teacher share {{ $money($totals->teacher ?? 0) }}</p>
            @endif
            @if($payments->isEmpty())
                <p>No payments yet.</p>
            @else
                <div class="market-table" role="region" aria-label="Marketplace payments" tabindex="0"><table>
                    <thead><tr><th>Payment</th><th>Batch</th>@if($role !== 'teacher')<th>Amount</th>@endif<th>Status</th>@if($role === 'admin')<th>Platform share</th>@endif @if($role !== 'student')<th>Teacher share</th>@endif</tr></thead>
                    <tbody>
                        @foreach($payments as $payment)
                            <tr>
                                <td>#{{ $payment->id }} · {{ $payment->created_at->format('d M Y') }} @if($payment->method === 'simulation') · Test @endif</td>
                                <td>{{ $payment->course_title }} · {{ $payment->batch_name }}</td>
                                @if($role !== 'teacher')
                                    <td>{{ $money(round($payment->amount * 100)) }}</td>
                                @endif
                                <td>{{ ucfirst($payment->status) }}
                                    @if($role === 'student' && $payment->status === 'paid')
                                        · <a href="{{ route($prefix.'receipt', $payment->id) }}">Receipt</a>
                                    @endif
                                </td>
                                @if($role === 'admin')
                                    <td>{{ $payment->status === 'paid' ? $money($payment->commission_paise) : '—' }}</td>
                                @endif
                                @if($role !== 'student')
                                    <td>{{ $payment->status === 'paid' ? $money($payment->teacher_paise) : '—' }}</td>
                                @endif
                            </tr>
                            @php($refund = $refunds->get($payment->id))
                            @if($payment->status === 'paid' && $role === 'student' && !$refund)
                                <tr><td colspan="4">
                                    <details>
                                        <summary>Request refund</summary>
                                        <form class="market-form" method="post" action="{{ route($prefix.'request-refund', $payment->id) }}">
                                            @csrf
                                            <label>Reason <textarea name="reason" maxlength="2000" required></textarea></label>
                                            <button>Submit request</button>
                                        </form>
                                    </details>
                                </td></tr>
                            @elseif($refund && $role !== 'teacher')
                                <tr><td colspan="{{ $role === 'student' ? 4 : 6 }}">
                                    <p>Refund review · {{ ucfirst($refund->status) }}</p>
                                    @if($refund->review_note)
                                        <p>{{ $refund->review_note }}</p>
                                    @endif
                                    @if($role === 'admin' && $refund->status === 'pending')
                                        <p>{{ $refund->reason }}</p>
                                        <form class="market-form" method="post" action="{{ route($prefix.'review-refund', $payment->id) }}">
                                            @csrf
                                            <label>Review note <textarea name="review_note" maxlength="2000" required></textarea></label>
                                            <div><button name="status" value="eligible">Mark eligible</button> <button name="status" value="declined">Decline</button></div>
                                        </form>
                                    @endif
                                </td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table></div>
                {{ $payments->links() }}
            @endif
        </section>
    </div>
@endsection
