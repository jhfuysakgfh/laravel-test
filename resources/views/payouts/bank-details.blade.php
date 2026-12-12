@extends('layouts.admin')

@section('title', 'Teacher bank details')

@section('content')
    <p><a href="{{ route('admin.payouts.index') }}">Back to monthly payouts</a></p>
    <section class="card">
        <h1>Bank details for {{ $name }}</h1>
        <dl>
            <dt>Account holder</dt><dd>{{ $details['holder'] }}</dd>
            <dt>Account number</dt><dd>{{ $details['number'] }}</dd>
            <dt>IFSC</dt><dd>{{ $details['ifsc'] }}</dd>
        </dl>
    </section>
@endsection
