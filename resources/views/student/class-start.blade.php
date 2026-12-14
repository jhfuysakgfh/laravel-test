@if ($instructor?->class_start_date)
    <span> &middot; Class start date <time datetime="{{ $instructor->class_start_date->toDateString() }}">{{ $instructor->class_start_date->format('j M Y') }}</time></span>
@endif
