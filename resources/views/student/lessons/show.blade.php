@extends('layouts.workspace', ['user' => auth()->user()])

@section('title', $lesson->title)

@section('content')
    <a class="desk-back" href="{{ route('student.chapters.lessons', ['chapterId' => $lesson->chapter_id]) }}">&larr; Back to lessons</a>
    <header class="desk-heading">
        <div>
            <h1>{{ $lesson->title }}</h1>
            <p>{{ $lesson->chapter->classSubject->academicClass->name }} &middot; {{ $lesson->chapter->classSubject->subject->name }}</p>
            @if ($lesson->description)
                <p>{{ $lesson->description }}</p>
            @endif
            <p>Lesson {{ $lesson->lesson_number }} &middot; {{ $lesson->estimated_minutes }} {{ Str::plural('minute', $lesson->estimated_minutes) }}</p>
        </div>
    </header>

    <section class="workspace-card" aria-labelledby="lesson-content-heading">
        <div class="section-heading">
            <h2 id="lesson-content-heading">Lesson content</h2>
            <div class="lesson-languages" role="group" aria-label="Lesson language" hidden>
                <button class="desk-button" type="button" data-lesson-language="en" aria-controls="lesson-en" aria-pressed="true">English</button>
                <button class="desk-button" type="button" data-lesson-language="hi" aria-controls="lesson-hi" aria-pressed="false" lang="hi">हिंदी</button>
            </div>
        </div>

        @foreach (['en' => ['Lesson explanation', 'Learning objectives', 'Key points', 'English content is not available yet.'],
                   'hi' => ['पाठ की व्याख्या', 'सीखने के उद्देश्य', 'मुख्य बिंदु', 'हिंदी सामग्री अभी उपलब्ध नहीं है।']] as $language => [$explanation, $objectives, $points, $empty])
            @php($content = $lesson->contents->firstWhere('language', $language))
            <div id="lesson-{{ $language }}" lang="{{ $language }}">
                @if ($content)
                    <h3>{{ $explanation }}</h3>
                    <p class="lesson-copy">{{ $content->content }}</p>
                    @if (filled($content->learning_objectives))
                        <h3>{{ $objectives }}</h3>
                        <p class="lesson-copy">{{ $content->learning_objectives }}</p>
                    @endif
                    @if (filled($content->key_points))
                        <h3>{{ $points }}</h3>
                        <p class="lesson-copy">{{ $content->key_points }}</p>
                    @endif
                @else
                    <p class="empty">{{ $empty }}</p>
                @endif
            </div>
        @endforeach
    </section>

    <script>
        const languageOptions = document.querySelector('.lesson-languages');
        const languageButtons = [...languageOptions.querySelectorAll('button')];
        const languagePanels = languageButtons.map(button => document.getElementById(button.getAttribute('aria-controls')));

        function selectLanguage(language) {
            languageButtons.forEach((button, index) => {
                const selected = button.dataset.lessonLanguage === language;
                button.setAttribute('aria-pressed', String(selected));
                languagePanels[index].hidden = !selected;
            });
        }

        selectLanguage('en');
        languageOptions.hidden = false;
        languageOptions.addEventListener('click', event => {
            const button = event.target.closest('[data-lesson-language]');
            if (button) selectLanguage(button.dataset.lessonLanguage);
        });
    </script>
@endsection
