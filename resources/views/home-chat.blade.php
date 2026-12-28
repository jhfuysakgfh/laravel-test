<button class="chat-launch" popovertarget="help-chat" aria-label="Chat with {{ $brand }} help">
    <svg aria-hidden="true"><use href="#chat"/></svg>
    <span>Ask {{ $brand }}</span>
</button>
<aside id="help-chat" popover aria-label="{{ $brand }} help">
    <div class="chat-heading">
        <svg aria-hidden="true"><use href="#cap"/></svg>
        <div><b>{{ $brand }} Help</b><small>Automated guide</small></div>
        <button popovertarget="help-chat" popovertargetaction="hide" aria-label="Close chat">&times;</button>
    </div>
    <div class="chat-history" role="log" aria-label="Conversation" aria-live="polite" tabindex="0">
        <div>Hi! What would you like to know about {{ $brand }}? Pick a topic or type a question.</div>
    </div>
    <div class="chat-topics">
        <button>Start learning</button>
        <button>Become a teacher</button>
        <button>Course fees</button>
        <button>Refer &amp; earn</button>
        <button>Contact support</button>
    </div>
    <form class="chat-form">
        <input type="text" placeholder="Ask a question…" aria-label="Your question" maxlength="400" autocomplete="off" required autofocus>
        <button aria-label="Send question"><svg aria-hidden="true"><use href="#arrow"/></svg></button>
    </form>
    <template>
        @guest
            <a data-link="student" href="{{ route('student.register') }}">Join as a student</a>
            <a data-link="referral" href="{{ route('student.register') }}">Create a student account</a>
            <a data-link="teacher" href="{{ route('teacher.register') }}">Join as a teacher</a>
            <a data-link="studentLogin" href="{{ route('student.login') }}">Student sign-in</a>
            <a data-link="teacherLogin" href="{{ route('teacher.login') }}">Teacher sign-in</a>
            <a data-link="reset" href="{{ route('password.request') }}">Reset password</a>
        @else
            <a data-link="dashboard" href="{{ route(auth()->user()->role.'.dashboard') }}">Open dashboard</a>
            @if(auth()->user()->role === 'student')
                <a data-link="referral" href="{{ route('student.referrals.index') }}">Open Refer &amp; Earn</a>
            @endif
        @endguest
        <a data-link="support" href="mailto:admin@seekhoza.com">admin@seekhoza.com</a>
        <a data-link="faq" href="#faq">Read the FAQs</a>
    </template>
</aside>
<script defer src="{{ asset('home-chat.js') }}"></script>
