<div class="curriculum-request-chapter" data-chapter-item="{{ $index }}">
    <label>
        Additional chapter name
        <input @if ($index !== null) name="additional_chapters[{{ $index }}]" @endif
               value="{{ is_string($chapter) ? $chapter : '' }}"
               @error('additional_chapters.'.$index) aria-invalid="true" @enderror>
    </label>
    <button type="button" class="desk-button" data-remove-chapter hidden>Remove chapter</button>
</div>
