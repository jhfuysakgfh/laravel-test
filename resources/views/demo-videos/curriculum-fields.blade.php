@php
    $retryClasses = isset($retryVideo)
        ? $retryVideo->additionalClassSubjects->pluck('class_id')->prepend($retryVideo->classSubject?->class_id)->all()
        : [];
    $selectedClasses = array_map('strval', (array) old('class_ids', $retryClasses));
    $selectedSubject = old('subject_id', $retryVideo->classSubject->subject_id ?? null);
    $classGroups = $classes->groupBy(function ($offerings) {
        $grade = $offerings->first()->academicClass->grade_number;

        return match (true) {
            $grade >= 1 && $grade <= 5 => 'Classes 1–5',
            $grade >= 6 && $grade <= 8 => 'Classes 6–8',
            $grade >= 9 && $grade <= 10 => 'Classes 9–10',
            $grade >= 11 && $grade <= 12 => 'Classes 11–12',
            default => 'Other classes',
        };
    }, preserveKeys: true);
@endphp
<fieldset>
    <legend>Classes</legend>
    @if($classes->isEmpty())
        <p class="field-help">No active classes with subjects are available for uploads.</p>
    @else
        <details id="video-classes">
            <summary>Select one or more classes</summary>
            @foreach($classGroups as $group => $groupClasses)
                <fieldset>
                    <legend>{{ $group }}</legend>
                    @foreach($groupClasses as $classId => $offerings)
                        @php($class = $offerings->first()->academicClass)
                        <label>
                            <input type="checkbox" name="class_ids[]" value="{{ $classId }}"
                                   data-subjects="{{ $offerings->pluck('subject_id')->implode(',') }}"
                                   @checked(in_array((string) $classId, $selectedClasses, true))>
                            {{ $class->name }}@if($class->board) &middot; {{ $class->board->name }}@endif
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
        </details>
    @endif
    @error('class_ids')<p class="teacher-field-error">{{ $message }}</p>@enderror
    @error('class_id')<p class="teacher-field-error">{{ $message }}</p>@enderror
</fieldset>

<label for="video-subject">Subject</label>
<select id="video-subject" name="subject_id" required @disabled($classes->isEmpty()) @error('subject_id') aria-invalid="true" @enderror>
    <option value="">Select classes first</option>
    @foreach($classes->collapse()->pluck('subject')->unique('id')->sortBy('name') as $subject)
        <option value="{{ $subject->id }}" @selected((string) $selectedSubject === (string) $subject->id)>{{ $subject->name }}</option>
    @endforeach
</select>
@error('subject_id')<p class="teacher-field-error">{{ $message }}</p>@enderror

<label for="video-topic">Topic</label>
<input id="video-topic" name="topic" value="{{ old('_upload_form') === 'video' ? old('topic') : ($retryVideo->topic ?? '') }}" maxlength="150" required>
