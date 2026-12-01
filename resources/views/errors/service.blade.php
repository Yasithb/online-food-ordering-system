{{-- Shown when a SOAP call fails (SOAP Fault or SOAP server not reachable). --}}
@extends('errors.layout')

@section('code', $status)
@section('emoji', $unavailable ? '🔌' : ($status === 404 ? '🔍' : ($status === 403 ? '🔒' : '🍳')))
@section('title', $unavailable ? 'Service temporarily unavailable' : ($status === 404 ? 'Not found' : ($status === 403 ? 'Access denied' : 'Something went wrong')))
@section('message', $message)

@section('extra')
    @if ($unavailable && app()->environment('local'))
        <div class="alert alert-warning text-start small">
            <strong>Developer hint:</strong> the website could not reach the SOAP server at
            <code>{{ config('soap.endpoint') }}</code>.<br>
            Start the application with <code>php artisan serve</code> - it starts the website
            (port 8000) <em>and</em> the SOAP server (port {{ config('soap.server.port') }}).
        </div>
    @endif
@endsection
