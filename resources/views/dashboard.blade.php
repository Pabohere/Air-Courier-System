@extends('layouts.app')
@section('title', __('Home'))
@section('content')
<div class="dashboard-heading page-heading" data-side="{{ strtolower($branch->code) }}">
    <div>
        <p class="home-branch-label">{{ __('Current working branch') }}</p>
        <h1 id="home-active-branch">{{ __($branch->name) }}</h1>
        <p class="subtle"><span class="branch-timezone">{{ $branch->timezone }} · UTC{{ $branchNow->format('P') }} · </span><time data-branch-clock data-timezone="{{ $branch->timezone }}" datetime="{{ $branchNow->toIso8601String() }}">{{ $branchNow->format('d M Y · H:i:s') }}</time></p>
    </div>
    @if(auth()->user()->isAdmin())
        <nav class="home-branch-picker" aria-label="{{ __('Choose branch on Home') }}">
            @foreach($branches as $choice)
                <a href="{{ route('dashboard', ['branch_id' => $choice->id]) }}" @if($choice->id === $branchId) aria-current="page" @endif><strong>{{ $choice->code }}</strong><span>{{ __($choice->name) }}</span></a>
            @endforeach
        </nav>
    @endif
</div>

<section class="dashboard-work" aria-labelledby="daily-work-title">
    <h2 id="daily-work-title">{{ __('Daily work') }}</h2>
    <nav class="home-primary-actions" aria-labelledby="daily-work-title">
        @foreach([
            [__('Receive a Parcel'), route('shipments.create', ['origin_branch_id' => $branchId]), 'receive', null],
            [__('Send Parcels'), route('dispatches.index', ['origin_branch_id' => $branchId]), 'send', $toSend],
            [__('To receive'), route('branches.index', ['branch_id' => $branchId, 'tab' => 'incoming']), 'daily', $incoming],
            [__('Receive Money'), route('shipments.index', ['task' => 'payment']), 'books', null],
            [__('Give Parcel to Customer'), route('branches.index', ['branch_id' => $branchId, 'tab' => 'stored']), 'customers', $toCollect],
        ] as [$label, $url, $icon, $count])
            <a class="button" href="{{ $url }}">
                <x-workspace-icon :name="$icon" />
                <span class="home-action-label">{{ $label }}</span>
                @if($count !== null)
                    <span class="home-action-count">{{ $count }}<span class="sr-only"> {{ __('parcels') }}</span></span>
                @endif
            </a>
        @endforeach
    </nav>
    <div class="home-secondary-actions">
        <a href="{{ route('shipments.index') }}">{{ __('Find a Parcel') }}</a>
        <a href="{{ route('inventory.index', ['branch_id' => $branchId]) }}">{{ __('In storage') }} <strong>{{ $warehouse }}</strong></a>
    </div>
</section>

<div class="dashboard-grid">
    <section class="card dashboard-recent">
        <div class="card-head">
            <div>
                <h2 id="recent-shipments-title">{{ __('Recent shipments') }}</h2>
                <p class="help">{{ __('Every parcel, with a complete operational and payment history.') }}</p>
            </div>
            <a class="button secondary small" href="{{ route('shipments.index') }}">{{ __('All parcel records') }} <span aria-hidden="true">↗</span></a>
        </div>
        @include('shipments.table', ['shipments' => $recent, 'compact' => true])
    </section>

    @if($report !== null)
        <section class="card dashboard-money">
            <div class="card-head">
                <h2>{{ __('Today’s money') }}</h2>
                <a href="{{ route('reports.index', ['branch_id' => $branchId, 'currency' => $currency]) }}">{{ __('Bookkeeping') }}</a>
            </div>
            <div class="card-body">
                <dl class="money-summary">
                    <div>
                        <dt>{{ __('Payments received') }}</dt>
                        <dd>{{ \App\Services\Money::display($report['received']) }} {{ $currency }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('Outstanding balance') }}</dt>
                        <dd>{{ \App\Services\Money::display($report['outstanding']->sum(fn ($shipment) => $shipment->balanceCents())) }} {{ $currency }}</dd>
                    </div>
                </dl>
                <form class="money-filters" method="get" action="{{ route('dashboard') }}">
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                    <label>{{ __('Currency') }}
                        <select name="currency">
                            @foreach(['MMK', 'SGD', 'USD'] as $code)
                                <option value="{{ $code }}" @selected($currency === $code)>{{ $code }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="button secondary small">{{ __('Apply filters') }}</button>
                </form>
            </div>
        </section>
    @endif
</div>
<script src="{{ asset('js/branch-clock.js') }}" defer></script>
@endsection
