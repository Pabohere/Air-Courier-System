<div class="card-body incoming-parcels">
    <p>{{ __('Match the parcel number, recipient and piece count with the parcels in front of you. Open each matching record to confirm arrival.') }}</p>
    @forelse($incoming as $parcel)
        <article class="incoming-parcel">
            <div>
                <h3 class="mono">{{ $parcel->tracking_number }}</h3>
                <dl class="arrival-facts">
                    <div><dt>{{ __('Recipient') }}</dt><dd>{{ $parcel->recipient_name }}</dd></div>
                    <div><dt>{{ __('Piece count') }}</dt><dd>{{ $parcel->quantity }} {{ __('pieces') }}</dd></div>
                    <div><dt>{{ __('Branch route') }}</dt><dd><x-branch-route :record="$parcel" /></dd></div>
                    @if($parcel->dispatch)
                        <div><dt>{{ __('Carrier') }}</dt><dd>{{ ((int) $parcel->carrier_position === 2 ? $parcel->dispatch->second_carrier_name : $parcel->dispatch->carrier_name) ?: __('Carrier not recorded') }}</dd></div>
                        @if($parcel->dispatch->flight)
                            <div><dt>{{ __('Flight') }}</dt><dd>{{ $parcel->dispatch->flight }}</dd></div>
                        @endif
                    @endif
                </dl>
            </div>
            <div class="incoming-parcel-action">
                <strong>{{ $parcel->status === 'Ready for Dispatch' ? __('Sending branch has not handed over this parcel yet') : __('Arrival not confirmed yet') }}</strong>
                <a class="button secondary" href="{{ route('shipments.show', ['shipment' => $parcel, 'task' => 'arrival']) }}" aria-label="{{ __('Review parcel :number', ['number' => $parcel->tracking_number]) }}">{{ __('Review parcel') }}</a>
            </div>
        </article>
    @empty
        <p class="empty">{{ request()->filled('q') ? __('No incoming parcels match this search.') : __('No incoming parcels are awaiting arrival at this branch.') }}</p>
    @endforelse
</div>
