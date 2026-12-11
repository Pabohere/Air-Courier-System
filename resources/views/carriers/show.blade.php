@extends('layouts.app')
@section('title', __('Carrier details'))
@section('content')
<div class="page-heading"><h1>{{ $carrier->name }}</h1></div>
<details class="workflow-details"><summary>{{ __('Edit carrier details') }}</summary><section class="card"><div class="card-body"><form method="post" action="{{ route('carriers.update', $carrier) }}">@csrf @method('PUT') @include('carriers.form')</form></div></section></details>
<section class="card"><div class="card-head"><h2>{{ __('Carrier trips') }}</h2></div><div class="table-wrap"><table><thead><tr><th>{{ __('Dispatch') }}</th><th>{{ __('Date / flight') }}</th><th>{{ __('Parcels') }}</th><th>{{ __('Completed deliveries') }}</th></tr></thead><tbody>@forelse($dispatches as $dispatch) @php($assigned = $dispatch->shipments->filter(fn ($parcel) => $dispatch->second_carrier_id === $carrier->id ? (int) $parcel->carrier_position === 2 : (int) $parcel->carrier_position !== 2))<tr><td><a href="{{ route('dispatches.show', $dispatch) }}">{{ $dispatch->reference }}</a></td><td>{{ $dispatch->dispatch_date->format('d M Y') }} · {{ $dispatch->flight }}</td><td>{{ $assigned->count() }}</td><td>{{ $assigned->whereIn('status', ['Collected', 'Delivered'])->count() }}</td></tr>@empty<tr><td colspan="4">{{ __('No linked trips yet.') }}</td></tr>@endforelse</tbody></table></div><x-pagination :paginator="$dispatches" /></section>
@endsection
