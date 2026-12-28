<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="{{ asset('seekhoza.png') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ucfirst(config('app.name')) }} | Teach anywhere. Learn everywhere.</title>
    <link rel="canonical" href="{{ rtrim(config('app.url'), '/') }}/">
    <meta name="description" content="Teach worldwide or choose your own teacher for live online classes on {{ config('app.name') }}. Teachers can publish courses, manage batches and track earnings.">
    <meta name="p:domain_verify" content="30004df7d7f2c2e8e5e8bc6cd10f61d5"/>
    <link rel="stylesheet" href="{{ asset('home.css') }}">
</head>
<body id="top">
@php
    $brand = ucfirst(config('app.name'));
    $features = [
        ['video', 'Live classes', 'Meet your teacher online.'],
        ['play', 'Demo lessons', 'Preview a teaching style.'],
        ['book', 'Study materials', 'Revisit notes and syllabi.'],
        ['chat', 'Class chat', 'Ask questions after class.'],
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
    <symbol id="cap" viewBox="0 0 24 24"><path d="M1 9 12 4l11 5-11 5zM5 11v6q7 5 14 0v-6M22 10v7"/></symbol>
    <symbol id="video" viewBox="0 0 24 24"><rect x="2" y="5" width="14" height="14" rx="3"/><path d="m16 10 6-4v12l-6-4"/></symbol>
    <symbol id="play" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/></symbol>
    <symbol id="book" viewBox="0 0 24 24"><path d="M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14"/></symbol>
    <symbol id="chat" viewBox="0 0 24 24"><path d="M5 18a10 9 0 1 1 6 3l-8 1zM8 10h8M8 14h5"/></symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></symbol>
</svg>
<div class="notice">
    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="3"/><path d="M11 18h2"/></svg>
    Mobile app coming soon
</div>
<header>
    <div class="wrap bar">
        <a class="logo" href="{{ url('/') }}">@include('layouts.logo'){{ $brand }}</a>
        <button class="menu" aria-controls="navigation" aria-expanded="false" aria-label="Toggle navigation">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
        <nav id="navigation" aria-label="Main">
            <a href="#classes">Classes</a>
            <a href="#students">For students</a>
            <a href="#refer-earn">Refer &amp; earn</a>
            <a href="#teachers">For teachers</a>
            <a href="#how-it-works">How it works</a>
            <a href="#faq">FAQs</a>
            <a href="#contact">Contact</a>
        </nav>
        @auth
            <a class="button" href="{{ route(auth()->user()->role.'.dashboard') }}">Go to your dashboard</a>
        @else
            <div class="actions">
                <details class="login">
                    <summary>Sign in</summary>
                    <div><a href="{{ route('student.login') }}">Student sign-in</a><a href="{{ route('teacher.login') }}">Teacher sign-in</a></div>
                </details>
                <a class="button" href="{{ route('register') }}">Get started</a>
            </div>
        @endauth
    </div>
</header>
<main>
    <section class="hero">
        <div class="wrap split">
            <div>
                <div class="tag"><svg aria-hidden="true"><use href="#cap"/></svg> Worldwide learning platform</div>
                <h1>Teach anywhere.<br><span>Learn everywhere.<svg viewBox="0 0 310 18" aria-hidden="true"><path fill="#ffbc31" d="M2 14Q119 -9 306 9Q312 11 306 14Q136 4 5 18Z"/></svg></span></h1>
                <p>Teach students around the world or learn from any teacher you choose. Watch demo lessons, compare schedules and meet live on {{ $brand }}.</p>
                @guest
                    <div class="actions">
                        <a class="button" href="#classes">Explore classes <svg aria-hidden="true"><use href="#arrow"/></svg></a>
                        <a class="button outline" href="{{ route('teacher.register') }}"><svg aria-hidden="true"><use href="#cap"/></svg>Become a teacher</a>
                    </div>
                @else
                    <a class="button" href="{{ route(auth()->user()->role.'.marketplace.index') }}">Explore courses</a>
                @endguest
            </div>
            <div class="art">
                <img src="{{ asset('worldwide-learning.svg') }}" alt="Teacher and student connected across the globe by video" width="580" height="420" fetchpriority="high">
            </div>
        </div>
    </section>
    <section class="wrap directory" id="classes" aria-labelledby="classes-title">
        <div>
            <strong>Academic classes</strong>
            <h2 id="classes-title">Find your class</h2>
            @guest
                <p>Select your class to start student registration.</p>
            @else
                <p>Browse the classes offered on {{ $brand }}.</p>
            @endguest
        </div>
        <div class="grades">
            @forelse($classes as $grade)
                @guest
                    <a style="--order:{{ min($loop->index, 11) }}" href="{{ route('register', ['role' => 'student', 'class' => $grade->id]) }}">
                        {{ $grade->name }}@if($grade->board) · {{ $grade->board->name }}@endif
                    </a>
                @else
                    <span style="--order:{{ min($loop->index, 11) }}">{{ $grade->name }}@if($grade->board) · {{ $grade->board->name }}@endif</span>
                @endguest
            @empty
                <p>Class registration is currently unavailable. <a href="#contact">Contact our team</a></p>
            @endforelse
        </div>
    </section>
    <section class="wrap study-options" aria-labelledby="boards-title">
        <div>
            <h2 id="boards-title">Available boards</h2>
            <ul>
                @foreach (\App\Models\Board::signupOptions() as $board)
                    <li style="--order:{{ min($loop->index, 10) }}">{{ $board }}</li>
                @endforeach
            </ul>
        </div>
        <div class="teaching-languages">
            <h2>Teachers by language</h2>
            <ul>
                <li><b aria-hidden="true" lang="hi">अ</b> Hindi</li>
                <li><b aria-hidden="true">A</b> English</li>
            </ul>
        </div>
    </section>
    <section class="wrap overview" id="features">
        <strong>Explore {{ $brand }}</strong>
        <h2>From your first demo to your next class</h2>
        <div class="features">
        @foreach($features as [$icon, $title, $description])
            <div><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg><div><h3>{{ $title }}</h3>{{ $description }}</div></div>
        @endforeach
        </div>
    </section>
    <section id="why-choose-us" aria-labelledby="why-title">
        <div class="wrap reasons">
            <div>
                <h2 id="why-title">Why choose {{ $brand }}?</h2>
            </div>
            <div>
                <svg viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="13"/><ellipse cx="16" cy="16" rx="6" ry="13"/>
                    <path d="M3 16h26M6 8q10 5 20 0M6 24q10-5 20 0"/>
                </svg>
                <h3>Worldwide connections</h3>
                <p>Meet online across cities and countries, wherever you teach or learn.</p>
            </div>
            <div>
                <svg viewBox="0 0 32 32" aria-hidden="true">
                    <circle cx="16" cy="16" r="13"/><path d="M16 8v8l6 4"/>
                </svg>
                <h3>Flexible schedules</h3>
                <p>Teachers set class times and students choose a batch that fits their week.</p>
            </div>
            <div>
                <svg viewBox="0 0 32 32" aria-hidden="true">
                    <rect x="6" y="4" width="20" height="24" rx="3"/>
                    <path d="M11 11h10M11 16h10M11 21h5"/>
                </svg>
                <h3>Clear expectations</h3>
                <p>Review the syllabus, teaching style and monthly fee before the first class.</p>
            </div>
        </div>
    </section>
    <section class="wrap split guide" id="students">
        <img loading="lazy" src="{{ asset('signup-classroom.png') }}" width="1254" height="1254" alt="Student watching a lesson on a laptop">
        <div>
            <strong>For students</strong>
            <h2>Choose your teacher.</h2>
            <p>Choose your curriculum and subjects, watch demo lessons and check the syllabus before you enrol.</p>
            <p>Compare monthly fees and batch schedules. Once enrolled, join sessions from your dashboard, download notes and follow up with your teacher in class chat.</p>
            @guest <a class="button" href="{{ route('student.register') }}">Create a student account</a> @endguest
        </div>
    </section>
    <section class="wrap split guide" id="refer-earn" aria-labelledby="refer-earn-title">
        <div>
            <strong>Refer &amp; earn</strong>
            <h2 id="refer-earn-title">Help another student get started.</h2>
            <p>Invite students to join {{ $brand }} and earn referral rewards when they subscribe.</p>
            <p>Request a withdrawal from your student dashboard when your reward balance reaches ₹500.</p>
            @auth
                @if(auth()->user()->role === 'student')
                    <a class="button" href="{{ route('student.referrals.index') }}">Open Refer &amp; Earn</a>
                @else
                    <a class="button" href="{{ route('student.login') }}">Student sign-in</a>
                @endif
            @else
                <a class="button" href="{{ route('student.register') }}">Create a student account</a>
            @endauth
        </div>
        <div class="art" aria-hidden="true">
            <svg id="refer-earn-illustration" viewBox="0 0 320 240" width="320" height="240" fill="none">
                <circle cx="160" cy="120" r="96" fill="#fff4d6"/>
                <g id="referral-left-person">
                    <circle cx="111" cy="102" r="27" fill="#ffbc31"/>
                    <path d="M63 190c5-35 22-52 48-52s43 17 48 52" stroke="#452395" stroke-width="12" stroke-linecap="round"/>
                </g>
                <g id="referral-right-person">
                    <circle cx="207" cy="102" r="27" fill="#ffbc31"/>
                    <path d="M159 190c5-35 22-52 48-52s43 17 48 52" stroke="#452395" stroke-width="12" stroke-linecap="round"/>
                </g>
                <path id="referral-share-arrow" d="m136 66 24-24 24 24M160 42v42" stroke="#452395" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                <circle id="referral-reward-coin" cx="160" cy="119" r="24" fill="#fff"/>
                <path d="M160 105v28m9-21c-2-4-5-6-9-6-5 0-9 3-9 7 0 12 18 5 18 16 0 4-4 8-9 8-4 0-8-2-10-6" stroke="#452395" stroke-width="4" stroke-linecap="round"/>
            </svg>
        </div>
    </section>
    <section id="teachers">
        <div class="wrap split guide">
            <div>
                <strong>For teachers</strong>
                <h2>Teach students worldwide.</h2>
                <p>Share a demo lesson, set your monthly teaching fee and submit your course for review.</p>
                @guest <a class="button" href="{{ route('teacher.register') }}">Become a teacher</a> @endguest
            </div>
            <ol>
                <li><h3>Plan your classes</h3>Create batches and schedule live sessions.</li>
                <li><h3>Support your students</h3>Upload resources and answer questions in class chat.</li>
                <li><h3>Track your earnings</h3>Review your income and manage payout details.</li>
            </ol>
        </div>
    </section>
    <section class="wrap preparation" id="how-it-works">
        <h2>How it works</h2>
        <fieldset>
            <legend>Choose your role</legend>
            @foreach([
                'student' => [
                    ['Watch demo lessons', 'M7 9h34v24H7z M18 40h12 M24 33v7', 'M20 15l10 6-10 6z'],
                    ['Choose a teacher and time', 'M7 12h34v28H7z M7 20h34 M15 7v10 M33 7v10', 'M17 29l5 5 9-9'],
                    ['Join your live class', 'M6 14h25v21H6z M31 21l11-6v19l-11-6z', 'M14 24h1 M19 19v10 M24 22v4'],
                ],
                'teacher' => [
                    ['Share a demo lesson', 'M7 27v12h34V27 M12 33h3 M33 33h3', 'M24 29V7 M15 16l9-9 9 9'],
                    ['Submit your course for review', 'M10 6h19l9 9v27H10z M29 6v10h9 M17 22h13', 'M18 31l4 4 9-9'],
                    ['Schedule classes after approval', 'M7 12h34v28H7z M7 20h34 M15 7v10 M33 7v10', 'M24 25v10 M19 30h10'],
                ],
            ] as $role => $steps)
                <input class="role-choice" type="radio" name="steps" id="check-{{ $role }}" @checked($loop->first)>
                <label for="check-{{ $role }}">{{ ucfirst($role) }}</label>
                <div class="steps" role="list">
                    @foreach($steps as [$title, $outline, $accent])
                        <div class="lesson-step" role="listitem">
                            <span class="step-icon" aria-hidden="true">
                                <svg viewBox="0 0 48 48">
                                    <path pathLength="1" d="{{ $outline }}"/>
                                    <path pathLength="1" d="{{ $accent }}"/>
                                </svg>
                                <b>{{ $loop->iteration }}</b>
                            </span>
                            <span>{{ $title }}</span>
                            @unless($loop->last)
                                <svg class="step-link" viewBox="0 0 200 36" preserveAspectRatio="none" aria-hidden="true">
                                    <path pathLength="1" d="M2 23Q96 -9 195 23m-10-10 10 10-14 3"/>
                                </svg>
                            @endunless
                        </div>
                    @endforeach
                </div>
            @endforeach
        </fieldset>
    </section>
    <section class="inspiration">
        <div class="wrap">
            <svg viewBox="0 0 280 190" aria-hidden="true">
                <path stroke-dasharray="6 8" d="M2 157C140 202 173 87 110 95S92 197 206 72"/>
                <path fill="#ffca50" stroke="#ffca50" d="m151 56 121-48-49 111-15-49z"/>
                <path stroke="#452395" d="m208 70 61-59"/>
            </svg>
            <h2>Every expert was once a beginner.<br><em>Every beginner deserves a teacher.</em></h2>
            <p>Ask the question you’ve been holding back. Share the lesson you wish someone had taught you.</p>
        </div>
    </section>
    <section class="wrap guide" id="faq" aria-labelledby="faq-title">
        <div class="faq-intro">
            <strong>Help centre</strong>
            <h2 id="faq-title">Frequently asked <span>questions</span></h2>
        </div>
        <div class="faq-support">
            <h3>Still have a question?</h3>
            <button type="button" popovertarget="help-chat">
                <svg aria-hidden="true"><use href="#chat"/></svg> Ask {{ $brand }}
            </button>
            <a href="mailto:admin@seekhoza.com">Email our team <svg aria-hidden="true"><use href="#arrow"/></svg></a>
        </div>
        <div class="faq-list">
            <details id="faq-student" name="questions">
                <summary>How do I find my first class?</summary>
                <p>Create a student account and choose your subjects. Watch a demo to see how a teacher explains a topic, then check the syllabus and class times before you enrol.</p>
            </details>
            <details id="faq-fees" name="questions">
                <summary>How much does a course cost?</summary>
                <p>Monthly fees vary by course. Check the student price before enrolling. You can find your payment receipts in the marketplace.</p>
            </details>
            <details id="faq-referral" name="questions">
                <summary>How does Refer &amp; Earn work?</summary>
                <p>Share your student invite link to earn referral rewards when an invited student subscribes. You can request a withdrawal when your reward balance reaches ₹500.</p>
            </details>
            <details id="faq-curriculum" name="questions">
                <summary>What if I can’t find my curriculum?</summary>
                <p>Submit a curriculum request from your account so the team can review it.</p>
            </details>
        </div>
        <div class="faq-list">
            <details id="faq-teacher" name="questions">
                <summary>How do I publish a course as a teacher?</summary>
                <p>Sign up as a teacher, choose your curriculum and submit the course details and monthly fee for review. Once approved, create a batch and schedule your first class.</p>
            </details>
            <details id="faq-earnings" name="questions">
                <summary>What fees do teachers pay?</summary>
                <p>{{ $brand }} deducts a 10% platform fee from your monthly teaching fee. Payment gateway charges may also apply.</p>
            </details>
            <details id="faq-refund" name="questions">
                <summary>How do I request a refund?</summary>
                <p>Open the relevant payment in the student marketplace and submit a refund request for review.</p>
            </details>
        </div>
    </section>
    @guest
        <section class="join">
            <div class="wrap">
                <h2>What would you like to do today?</h2>
                <div class="actions">
                    <a class="button" href="#classes">Explore classes <svg aria-hidden="true"><use href="#arrow"/></svg></a>
                    <a class="button outline" href="{{ route('teacher.register') }}">Become a teacher</a>
                </div>
            </div>
        </section>
    @endguest
</main>
<footer id="contact">
    <div class="wrap">
        <div class="footer-columns">
            <div>
                <a class="logo" href="#top">@include('layouts.logo'){{ $brand }}</a>
                <p>Teach anywhere. Learn everywhere.</p>
                <p>Mobile app coming soon</p>
            </div>
            <div>
                <h3>Explore</h3>
                <a href="#classes">Classes</a>
                <a href="#features">Platform features</a>
                <a href="#why-choose-us">Why choose us?</a>
                <a href="#how-it-works">How it works</a>
                <a href="#faq">FAQs</a>
            </div>
            <div>
                <h3>Your account</h3>
                @guest
                    <a href="{{ route('student.login') }}">Student sign-in</a>
                    <a href="{{ route('teacher.login') }}">Teacher sign-in</a>
                    <a href="{{ route('register') }}">Create an account</a>
                    <a href="{{ route('password.request') }}">Reset password</a>
                @else
                    <a href="{{ route(auth()->user()->role.'.dashboard') }}">Dashboard</a>
                    <a href="{{ route(auth()->user()->role.'.marketplace.index') }}">Marketplace</a>
                    @if(auth()->user()->role === 'student')
                        <a href="{{ route('student.referrals.index') }}">Refer &amp; earn</a>
                    @endif
                @endguest
            </div>
            <div>
                <h3>Get in touch</h3>
                <p>Need help with classes, payments or your account?</p>
                <a class="email" href="mailto:admin@seekhoza.com">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg>
                    admin@seekhoza.com
                </a>
            </div>
        </div>
        <div class="social-links" role="group" aria-label="Follow Seekhoza">
            <strong>Follow us</strong>
            <a href="https://www.pinterest.com/seekhoza/" target="_blank" rel="noopener noreferrer" aria-label="Pinterest" title="Pinterest">
                <img src="https://cdn.simpleicons.org/pinterest/BD081C" alt="" loading="lazy">
            </a>
            <a href="https://www.youtube.com/channel/UC8gFmwfavbsOcfDzIv4VxUw" target="_blank" rel="noopener noreferrer" aria-label="YouTube" title="YouTube">
                <img src="https://cdn.simpleicons.org/youtube/FF0000" alt="" loading="lazy">
            </a>
            <a href="https://www.linkedin.com/company/144258275/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" title="LinkedIn">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#0A66C2" d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.35V9h3.414v1.561h.049c.476-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 1 1 0-4.124 2.062 2.062 0 0 1 0 4.124zM7.119 20.452H3.555V9h3.564v11.452z"/></svg>
            </a>
            <a href="https://www.instagram.com/seekhoza/" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram">
                <img src="https://cdn.simpleicons.org/instagram/E4405F" alt="" loading="lazy">
            </a>
            <a href="https://www.facebook.com/profile.php?id=61597368281440" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook">
                <img src="https://cdn.simpleicons.org/facebook/0866FF" alt="" loading="lazy">
            </a>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $brand }}. All rights reserved.</span>
            <a href="#top">Back to top ↑</a>
        </div>
    </div>
</footer>
@include('home-chat')
<script>
    if ('IntersectionObserver' in window && matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        const observer = new IntersectionObserver(entries => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                entry.target.classList.add('arrived');
                observer.unobserve(entry.target);
            }
        });
        document.querySelectorAll('.directory, .study-options, .features > div, .reasons > div, .guide > div, .preparation, .guide img, .guide ol, .inspiration svg, .join .wrap')
            .forEach(element => observer.observe(element));
    }

    const menu = document.querySelector('.menu');
    function setMenu(open) {
        menu.setAttribute('aria-expanded', String(open));
    }
    menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) setMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            setMenu(false);
            menu.focus();
        }
    });
    const login = document.querySelector('.login');
    if (login) {
        document.addEventListener('click', event => {
            if (!login.contains(event.target)) login.open = false;
        });
        login.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                login.open = false;
                login.querySelector('summary').focus();
            }
        });
    }
</script>
</body>
</html>
