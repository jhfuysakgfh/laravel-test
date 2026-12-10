@php($isCurrentForm = old('_upload_form') === $form)
<label for="{{ $form }}-class">Class</label>
<select id="{{ $form }}-class" name="class_id" required @disabled($classes->isEmpty()) @if($isCurrentForm && $errors->has('class_id')) aria-invalid="true" @endif>
    <option value="">{{ $classes->isEmpty() ? 'No classes available' : 'Select a class' }}</option>
    @foreach($classes as $classId => $classSubjects)
        @php($class = $classSubjects->first()->academicClass)
        <option value="{{ $classId }}" @selected((string) ($isCurrentForm ? old('class_id') : ($curriculumDefaults['class_id'] ?? null)) === (string) $classId)>
            {{ $class->name }}{{ $class->board ? ' · '.$class->board->name : '' }}
        </option>
    @endforeach
</select>
@if($classes->isEmpty())
    <p class="field-help">No active classes with subjects are available for uploads.</p>
@endif

<label for="{{ $form }}-subject">Subject</label>
<select id="{{ $form }}-subject" name="class_subject_id" data-preferred-subject="{{ $user->teaching_subject_id ?? '' }}" required @if($isCurrentForm && $errors->has('class_subject_id')) aria-invalid="true" @endif>
    <option value="">Select a subject</option>
    @foreach($classes as $classId => $classSubjects)
        @foreach($classSubjects->sortBy('subject.name') as $classSubject)
            <option value="{{ $classSubject->id }}" data-class-id="{{ $classId }}" data-subject-id="{{ $classSubject->subject_id }}" data-subject="{{ $classSubject->subject->name }}" @selected((string) ($isCurrentForm ? old('class_subject_id') : ($curriculumDefaults['class_subject_id'] ?? null)) === (string) $classSubject->id)>
                {{ $classSubject->academicClass->name }} · {{ $classSubject->subject->name }}
            </option>
        @endforeach
    @endforeach
</select>

<label for="{{ $form }}-topic">Topic</label>
<input id="{{ $form }}-topic" name="topic" value="{{ $isCurrentForm ? old('topic') : ($curriculumDefaults['topic'] ?? '') }}" maxlength="150" @if($isCurrentForm && $errors->has('topic')) aria-invalid="true" @endif required>

<script>
    (() => {
        const classInput = document.getElementById('{{ $form }}-class');
        const subjectInput = document.getElementById('{{ $form }}-subject');
        const subjectPlaceholder = subjectInput.options[0];
        const subjectOptions = Array.from(subjectInput.options).slice(1);

        function updateSubjects(usePreference = false) {
            const selected = subjectInput.value;
            const available = subjectOptions.filter(option => option.dataset.classId === classInput.value);
            subjectPlaceholder.textContent = classInput.value ? 'Select a subject' : 'Select a class first';
            subjectInput.replaceChildren(subjectPlaceholder, ...available);
            for (const option of available) {
                option.textContent = option.dataset.subject;
            }
            const preferred = usePreference
                ? available.find(option => option.dataset.subjectId === subjectInput.dataset.preferredSubject)
                : null;
            subjectInput.value = available.some(option => option.value === selected) ? selected : (preferred?.value ?? '');
            subjectInput.disabled = !classInput.value;
        }

        classInput.addEventListener('change', () => updateSubjects(true));
        updateSubjects();

    })();
</script>
