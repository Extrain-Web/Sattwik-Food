{{-- A phone's delivery history: $history from FraudChecker::history(), $steadfastReady --}}
@php
    $rate = $history['success_rate'];
    $rateColor = $rate === null ? 'text-brand-navy/50' : ($rate >= 80 ? 'text-green-600' : ($rate >= 50 ? 'text-amber-600' : 'text-red-600'));
@endphp
<div class="rounded border border-brand-navy/10 bg-brand-navy/[0.02] p-3">
    <div class="grid grid-cols-3 gap-2 text-center sm:grid-cols-5">
        <div>
            <p class="text-lg font-bold text-brand-navy">{{ $history['total'] }}</p>
            <p class="text-[10px] font-semibold uppercase tracking-wide text-brand-navy/50">{{ $previousLabel ?? 'Orders' }}</p>
        </div>
        <div>
            <p class="text-lg font-bold text-green-600">{{ $history['delivered'] }}</p>
            <p class="text-[10px] font-semibold uppercase tracking-wide text-brand-navy/50">Delivered</p>
        </div>
        <div>
            <p class="text-lg font-bold text-red-600">{{ $history['returned'] }}</p>
            <p class="text-[10px] font-semibold uppercase tracking-wide text-brand-navy/50">Not received</p>
        </div>
        <div>
            <p class="text-lg font-bold text-brand-navy/70">{{ $history['cancelled'] }}</p>
            <p class="text-[10px] font-semibold uppercase tracking-wide text-brand-navy/50">Cancelled</p>
        </div>
        <div title="Delivered ÷ (delivered + not received)">
            <p class="text-lg font-bold {{ $rateColor }}">{{ $rate === null ? '—' : $rate.'%' }}</p>
            <p class="text-[10px] font-semibold uppercase tracking-wide text-brand-navy/50">Success rate</p>
        </div>
    </div>

    @if ($history['orders']->isNotEmpty())
        <div class="mt-3 flex flex-wrap gap-1.5">
            @foreach ($history['orders']->take(12) as $prev)
                @php
                    $c = match ($prev->status) {
                        'delivered' => 'border-green-200 bg-green-50 text-green-700',
                        'returned' => 'border-red-200 bg-red-50 text-red-700',
                        'cancelled' => 'border-gray-200 bg-gray-50 text-gray-500',
                        default => 'border-amber-200 bg-amber-50 text-amber-700',
                    };
                @endphp
                <a href="{{ route('admin.orders.show', $prev) }}" class="rounded border px-2 py-0.5 text-[11px] font-semibold hover:underline {{ $c }}"
                    title="{{ $prev->created_at?->format('d M Y') }} · ৳{{ money($prev->total) }}">
                    {{ $prev->order_number }} · {{ $prev->status_label }}
                </a>
            @endforeach
            @if ($history['orders']->count() > 12)
                <a href="{{ route('admin.orders.index', ['search' => $history['phone']]) }}" class="px-1 text-[11px] font-semibold text-brand-orange hover:underline">+{{ $history['orders']->count() - 12 }} more</a>
            @endif
        </div>
    @endif

    @if ($steadfastReady && $history['phone'])
        <div class="mt-3" x-data="steadfastRecord('{{ route('admin.fraud.steadfast', ['phone' => $history['phone']]) }}')">
            <button type="button" @click="load()" :disabled="loading"
                class="inline-flex items-center gap-1.5 rounded border border-brand-navy/15 bg-white px-3 py-1 text-xs font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange disabled:opacity-60">
                <i class="fa-solid fa-truck-fast text-[10px]"></i>
                <span x-text="loading ? 'Checking Steadfast…' : 'Check courier record'"></span>
            </button>
            <template x-if="error"><p class="mt-2 text-xs text-red-600" x-text="error"></p></template>
            <template x-if="data">
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 rounded border border-brand-navy/10 bg-white px-3 py-2 text-xs">
                    <span>Steadfast parcels: <b x-text="data.total_parcels ?? data.volume_display"></b></span>
                    <span>Delivered: <b class="text-green-600" x-text="data.delivered_parcels ?? '—'"></b></span>
                    <span>Cancelled: <b class="text-red-600" x-text="data.cancelled_parcels ?? '—'"></b></span>
                    <span>Delivery ratio: <b x-text="data.delivery_ratio"></b></span>
                    <span>Fraud reports: <b x-text="data.reports_count ?? 0"></b></span>
                    <span class="rounded px-1.5 font-bold uppercase"
                        :class="{ 'bg-red-100 text-red-700': data.risk_level === 'high', 'bg-amber-100 text-amber-700': data.risk_level === 'medium', 'bg-green-100 text-green-700': data.risk_level === 'low', 'bg-gray-100 text-gray-600': data.risk_level === 'neutral' }"
                        x-text="(data.risk_level || 'neutral') + ' risk'"></span>
                    <template x-if="data.message"><span class="w-full text-brand-navy/60" x-text="data.message"></span></template>
                </div>
            </template>
        </div>
    @endif
</div>
