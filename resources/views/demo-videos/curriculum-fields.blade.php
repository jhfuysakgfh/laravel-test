@php
    $retryClasses = isset($retryVideo)
        ? $retryVideo->additionalClassSubjects->pluck('class_id')->prepend($retryVideo->classSubject?->class_id)->all()
        : [];
    $selectedSubject = old('subject_id', $retryVideo->classSubject->subject_id ?? null);
    $retryRanges = $classRanges->filter(fn ($classes) => $classes->keys()->diff($retryClasses)->isEmpty())->keys()->all();
    $selectedRanges = (array) old('class_ranges', $retryRanges);
@endphp
<fieldset>
    <legend>Classes</legend>
    @if($classRanges->isEmpty())
        <p class="field-help">No active classes with subjects are available for uploads.</p>
    @else
        <details id="video-classes">
            <summary>Select one or more class ranges</summary>
            @foreach($classRanges as $range => $rangeClasses)
                @php
                    $subjectIds = $rangeClasses->first()->pluck('subject_id')->filter(fn ($id) =>
                        $rangeClasses->every(fn ($offerings) => $offerings->contains('subject_id', $id)));
                @endphp
                <label>
                    <input type="checkbox" name="class_ranges[]" value="{{ $range }}"
                           data-subjects="{{ $subjectIds->implode(',') }}" @checked(in_array($range, $selectedRanges, true))>
                    {{ \App\Models\DemoVideo::CLASS_RANGES[$range] }}
                </label>
            @endforeach
        </details>
    @endif
    @error('class_ranges')<p class="teacher-field-error">{{ $message }}</p>@enderror
    @error('class_id')<p class="teacher-field-error">{{ $message }}</p>@enderror
</fieldset>

<label for="video-subject">Subject</label>
<select id="video-subject" name="subject_id" required @disabled($classRanges->isEmpty()) @error('subject_id') aria-invalid="true" @enderror>
    <option value="">Select classes first</option>
    @foreach($classes->collapse()->pluck('subject')->unique('id')->sortBy('name') as $subject)
        <option value="{{ $subject->id }}" @selected((string) $selectedSubject === (string) $subject->id)>{{ $subject->name }}</option>
    @endforeach
</select>
@error('subject_id')<p class="teacher-field-error">{{ $message }}</p>@enderror

<label for="video-topic">Topic</label>
<input id="video-topic" name="topic" value="{{ old('_upload_form') === 'video' ? old('topic') : ($retryVideo->topic ?? '') }}" maxlength="150" required>
