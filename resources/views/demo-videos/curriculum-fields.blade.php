@php
    $retryClasses = isset($retryVideo)
        ? $retryVideo->additionalClassSubjects->pluck('class_id')->prepend($retryVideo->classSubject?->class_id)->all()
        : [];
    $selectedSubject = old('subject_id', $retryVideo->classSubject->subject_id ?? null);
    $retryRanges = $classRanges->filter(fn ($classes) => $classes->keys()->diff($retryClasses)->isEmpty())->keys()->all();
    $selectedRange = old('class_range', count($retryRanges) === 1 ? $retryRanges[0] : null);
@endphp
<label for="video-classes">Class range</label>
<select id="video-classes" name="class_range" required @disabled($classRanges->isEmpty()) @error('class_range') aria-invalid="true" @enderror>
    <option value="">{{ $classRanges->isEmpty() ? 'No class ranges available' : 'Select a class range' }}</option>
    @foreach($classRanges as $range => $rangeClasses)
        @php
            $subjectIds = $rangeClasses->first()->pluck('subject_id')->filter(fn ($id) =>
                $rangeClasses->every(fn ($offerings) => $offerings->contains('subject_id', $id)));
        @endphp
        <option value="{{ $range }}" data-subjects="{{ $subjectIds->implode(',') }}" @selected($range === $selectedRange)>
            {{ \App\Models\DemoVideo::CLASS_RANGES[$range] }}
        </option>
    @endforeach
</select>
@error('class_range')<p class="teacher-field-error">{{ $message }}</p>@enderror

<label for="video-subject">Subject</label>
<select id="video-subject" name="subject_id" required @disabled($classRanges->isEmpty()) @error('subject_id') aria-invalid="true" @enderror>
    <option value="">Select a class range first</option>
    @foreach($classes->collapse()->pluck('subject')->unique('id')->sortBy('name') as $subject)
        <option value="{{ $subject->id }}" @selected((string) $selectedSubject === (string) $subject->id)>{{ $subject->name }}</option>
    @endforeach
    <option value="other" @selected($selectedSubject === 'other')>Other</option>
</select>
@error('subject_id')<p class="teacher-field-error">{{ $message }}</p>@enderror

<div id="video-other-subject">
    <label for="video-subject-name">New subject name</label>
    <input id="video-subject-name" name="new_subject_name" value="{{ old('new_subject_name') }}" maxlength="100"
           aria-describedby="video-subject-name-help" @error('new_subject_name') aria-invalid="true" @enderror>
    <p id="video-subject-name-help" class="field-help">When you choose Other, enter the subject to add it to the selected class range.</p>
    @error('new_subject_name')<p class="teacher-field-error">{{ $message }}</p>@enderror
</div>

<label for="video-topic">Topic</label>
<input id="video-topic" name="topic" value="{{ old('_upload_form') === 'video' ? old('topic') : ($retryVideo->topic ?? '') }}" maxlength="150" required>
