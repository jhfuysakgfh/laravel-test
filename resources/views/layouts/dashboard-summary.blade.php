<section class="desk-summary" aria-label="Dashboard shortcuts">
    @foreach($metrics as [$label, $count, $action, $href, $icon])
        <a class="desk-metric" href="{{ $href }}">
            <span class="desk-metric-label"><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</span>
            <strong>{{ is_numeric($count) ? number_format($count) : $count }}</strong>
            <span class="desk-metric-action">{{ $action }} <span aria-hidden="true">&rarr;</span></span>
        </a>
    @endforeach
</section>
