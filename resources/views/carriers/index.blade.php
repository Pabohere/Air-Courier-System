@extends('layouts.app')
@section('title', __('Manage carriers'))
@section('content')
<div class="page-heading"><h1>{{ __('Manage carriers') }}</h1></div>
<section class="card"><div class="card-head"><h2>{{ __('Add carrier') }}</h2></div><div class="card-body"><form method="post" action="{{ route('carriers.store') }}">@csrf @include('carriers.form')</form></div></section>
<section class="card"><div class="card-head"><h2>{{ __('Carriers') }}</h2></div><form class="filters card-body" method="get"><label>{{ __('Search by name or phone') }}<input name="q" value="{{ $search }}" maxlength="150"></label><button class="button secondary">{{ __('Search') }}</button></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th></th></tr></thead><tbody>@forelse($carriers as $carrier)<tr><td><a href="{{ route('carriers.show', $carrier) }}">{{ $carrier->name }}</a></td><td>{{ $carrier->phone }}</td><td><a href="{{ route('carriers.show', $carrier) }}">{{ __('View →') }}</a></td></tr>@empty<tr><td colspan="3">{{ __('No carriers found.') }}</td></tr>@endforelse</tbody></table></div><x-pagination :paginator="$carriers" /></section>
@endsection
