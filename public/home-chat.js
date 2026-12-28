(() => {
    const chat = document.querySelector('#help-chat');
    const log = chat.querySelector('.chat-history');
    const input = chat.querySelector('input');
    const links = chat.querySelector('template').content;
    const faq = topic => document.querySelector('#faq-' + topic + ' p').textContent;
    const answers = [
        [/\b(app|android|ios|iphone)\b/i, 'The Seekhoza mobile app is coming soon. You can use this website in your phone’s browser today.'],
        [/contact|support|email|human|admin|agent/i, 'For personal help, email our team. Please leave out passwords and payment details.', 'support'],
        [/refund|money back/i, faq('refund'), 'support'],
        [/refer|invite|reward|points/i, faq('referral'), 'referral'],
        [/password|forgot|reset/i, 'Use the password recovery page to request a reset link by email.', 'reset', 'support'],
        [/log\s*in|sign\s*in|access my account/i, 'Use the sign-in page for your account type.', 'studentLogin', 'teacherLogin'],
        [/curriculum|syllabus|subject missing/i, faq('curriculum'), 'support'],
        [/\bearn|payout|commission|platform fee|teacher.*fee/i, faq('earnings'), 'support'],
        [/fee|cost|pric|pay|charge|receipt|free/i, faq('fees'), 'faq'],
        [/live|join.*class|schedule|batch|timing/i, 'Check the batch schedule before enrolling. When your session starts, join it from your student dashboard.', 'studentLogin'],
        [/demo|preview/i, 'Sign in as a student to browse demo lessons and compare teaching styles before enrolling.', 'studentLogin'],
        [/notes|materials|resources|class chat/i, 'Open your course to find study resources. Use class chat to ask your teacher about a lesson.', 'studentLogin'],
        [/teach|tutor|instructor|publish/i, faq('teacher'), 'teacher'],
        [/learn|student|enro|study|course/i, faq('student'), 'student'],
        [/register|sign\s*up|account|join/i, 'Choose the type of account you want to create.', 'student', 'teacher'],
        [/^(hi|hello|hey|help)\b/i, 'Hello! I can explain classes, registration, teaching fees and refunds. What would you like to know?'],
    ];

    function message(text, fromUser = false) {
        const bubble = document.createElement('div');
        bubble.textContent = text;
        if (fromUser) bubble.className = 'question';
        log.append(bubble);
        return bubble;
    }

    function ask(question) {
        question = question.trim();
        if (!question) return;
        message(question, true);
        const [, reply, ...actions] = answers.find(([pattern]) => pattern.test(question))
            || [null, 'I don’t have an answer for that yet. Try the FAQs or email our support team.', 'faq', 'support'];
        const bubble = message(reply);
        const targets = new Set(actions.map(key =>
            links.querySelector('[data-link="' + key + '"]') || links.querySelector('[data-link="dashboard"]')
        ));
        for (const target of targets) bubble.append(target.cloneNode(true));
        log.scrollTop = log.scrollHeight;
    }

    chat.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        ask(input.value);
        input.value = '';
        input.focus();
    });
    chat.querySelectorAll('.chat-topics button').forEach(button => {
        button.addEventListener('click', () => ask(button.textContent));
    });
    log.addEventListener('click', event => {
        if (event.target.closest('a')) chat.hidePopover();
    });
})();
