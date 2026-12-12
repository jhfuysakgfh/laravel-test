<section class="{{ $role === 'admin' ? 'card' : 'workspace-card' }}" aria-labelledby="contact-alerts-heading"
         data-contact-alerts="{{ route($role.'.live-class-contact-alerts', absolute: false) }}">
    <h2 id="contact-alerts-heading">Contact-sharing alerts</h2>
    <p role="status" data-alert-status>Checking for alerts from connected caption feeds.</p>
    <ul data-alert-list></ul>
</section>

@push('scripts')
    <script src="{{ asset('live-class-contact-alerts.js') }}" defer></script>
@endpush
