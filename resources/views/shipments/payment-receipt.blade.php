<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('Payment receipt') }} PAY-{{ $payment->id }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/theme.css') }}"><link rel="stylesheet" href="{{ asset('css/receipt.css') }}">
</head>
<body class="receipt-screen" @if(request('print') === '1') data-print-on-open @endif>
<div class="print-toolbar receipt-toolbar"><a class="button secondary" href="{{ route('shipments.show', $shipment) }}">{{ __('Back') }}</a><button type="button" class="button" data-print>{{ __('Print receipt') }}</button></div>
<main class="receipt-ticket"><div class="receipt-main">
<h1>{{ __('Payment receipt') }}</h1>
<p><strong>{{ __('Receipt number') }}: PAY-{{ $payment->id }}</strong></p>
@php($snapshot = $payment->receipt_snapshot)
@if(!$snapshot)<p>{{ __('This older payment has no saved receipt snapshot. Current parcel details are shown.') }}</p>@endif
<dl class="summary-list">
<div><dt>{{ __('Parcel Number') }}</dt><dd>{{ $snapshot['tracking_number'] ?? $shipment->tracking_number }}</dd></div>
<div><dt>{{ __('Customer') }}</dt><dd>{{ $snapshot['sender_name'] ?? ($shipment->sender['name'] ?? '') }}</dd></div>
<div><dt>{{ __('Recipient') }}</dt><dd>{{ $snapshot['recipient_name'] ?? $shipment->recipient_name }}</dd></div>
<div><dt>{{ __('Payment date') }}</dt><dd>{{ $payment->payment_date->format('d M Y') }}</dd></div>
<div><dt>{{ __('Method') }}</dt><dd>{{ __($snapshot['method'] ?? $payment->method->name) }}</dd></div>
<div><dt>{{ __('Amount') }}</dt><dd>{{ $payment->amount }} {{ $payment->currency }}</dd></div>
@if($snapshot)<div><dt>{{ __('Outstanding balance') }}</dt><dd>{{ $snapshot['balance_after'] }} {{ $payment->currency }}</dd></div>@endif
<div><dt>{{ __('Staff') }}</dt><dd>{{ $snapshot['staff'] ?? $payment->staff->name }}</dd></div>
</dl></div></main>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body></html>
