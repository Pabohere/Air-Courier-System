@extends('layouts.app')
@section('title', __('Home'))
@section('content')
<div class="dashboard-heading page-heading" data-side="{{ strtolower($branch->code) }}">
    <div>
        <h1>{{ __('Home') }}</h1>
        <p class="subtle">{{ __($branch->name) }}<span class="branch-timezone"> · {{ $branch->timezone }} · UTC{{ $branchNow->format('P') }}</span> · <time data-branch-clock data-timezone="{{ $branch->timezone }}" datetime="{{ $branchNow->toIso8601String() }}">{{ $branchNow->format('d M Y · H:i:s') }}</time></p>
    </div>
    @if(auth()->user()->isAdmin())
        <nav class="home-branch-picker" aria-label="{{ __('Choose branch on Home') }}">
            @foreach($branches as $choice)
                <a href="{{ route('dashboard', ['branch_id' => $choice->id]) }}" @if($choice->id === $branchId) aria-current="page" @endif><strong>{{ $choice->code }}</strong><span>{{ __($choice->name) }}</span></a>
            @endforeach
        </nav>
    @endif
    <a class="button" href="{{ route('shipments.create', ['origin_branch_id' => $branchId]) }}">{{ __('＋ New shipment') }}</a>
</div>

<section class="dashboard-work" aria-labelledby="daily-work-title">
    <div class="dashboard-work-heading">
        <h2 id="daily-work-title">{{ __('Daily work') }}</h2>
        <a href="{{ route('inventory.index', ['branch_id' => $branchId]) }}">{{ __('In storage') }} <strong>{{ $warehouse }}</strong></a>
    </div>
    <div class="metrics branch-operational-metrics dashboard-queues">
        @foreach(['outgoing' => [__('To send'), $toSend, '↗'], 'incoming' => [__('To receive'), $incoming, '↙'], 'stored' => [__('To hand to customer'), $toCollect, '✓']] as $tab => [$label, $count, $icon])
            <a class="metric queue-{{ $tab }}" href="{{ route('branches.index', ['branch_id' => $branchId, 'tab' => $tab]) }}">
                <span class="queue-icon" aria-hidden="true">{{ $icon }}</span>
                <span class="metric-label">{{ $label }}</span>
                <strong class="metric-value">{{ $count }}</strong>
            </a>
        @endforeach
    </div>
    <details class="workflow-details">
        <summary>{{ __('More') }}</summary>
        <nav class="dashboard-task-links" aria-label="{{ __('Daily work') }}">
            <a href="{{ route('dispatches.index', ['origin_branch_id' => $branchId]) }}">{{ __('Send Parcels') }}</a>
            <a href="{{ route('shipments.index', ['task' => 'collection']) }}">{{ __('Give Parcel to Customer') }}</a>
            <a href="{{ route('shipments.index', ['task' => 'payment']) }}">{{ __('Receive Money') }}</a>
        </nav>
    </details>
</section>

<div @class(['dashboard-grid', 'dashboard-grid-single' => $report === null])>
    <section class="card dashboard-recent">
        <div class="card-head">
            <h2>{{ __('Recent shipments') }}</h2>
            <a href="{{ route('shipments.index') }}">{{ __('All parcel records') }}</a>
        </div>
        @if($recent->isEmpty())
            <p class="card-body subtle">{{ __('No shipments yet. Create a booking to get started.') }}</p>
        @else
            <ul class="dashboard-parcels">
                @foreach($recent as $shipment)
                    <li>
                        <a href="{{ route('shipments.show', $shipment) }}">
                            <span class="dashboard-parcel-name">
                                <strong class="mono">{{ $shipment->tracking_number }}</strong>
                                <span>{{ $shipment->sender['name'] ?? '' }}</span>
                            </span>
                            <x-parcel-stage :shipment="$shipment" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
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
