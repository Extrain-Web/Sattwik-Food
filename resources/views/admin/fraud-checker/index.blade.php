<x-admin-layout title="Fraud Checker - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Fraud Checker</h1>
            <p class="mt-0.5 text-sm text-brand-navy/60">
                New orders from numbers that did not receive an earlier parcel (status "Returned / Not received"), that are on the blocked list,
                or that cancelled {{ \App\Services\FraudChecker::CANCEL_THRESHOLD }}+ orders in {{ \App\Services\FraudChecker::CANCEL_WINDOW_DAYS }} days land here. Call the customer, then approve or reject.
            </p>
        </div>
    </div>

    {{-- Phone lookup --}}
    <form action="{{ route('admin.fraud.index') }}" class="mt-4 flex flex-wrap items-center gap-2 rounded border border-brand-navy/10 bg-white p-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <i class="fa-solid fa-magnifying-glass text-brand-navy/40"></i>
        <input type="text" name="phone" value="{{ $search }}" placeholder="Check any phone number, e.g. 01712345678" inputmode="tel"
            class="w-64 max-w-full rounded border border-brand-navy/15 px-3 py-1.5 text-sm focus:border-brand-orange focus:outline-none">
        <button type="submit" class="rounded bg-brand-navy px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-brand-orange">Check number</button>
        @if ($search !== '')
            <a href="{{ route('admin.fraud.index', ['tab' => $tab]) }}" class="text-xs font-semibold text-brand-navy/50 hover:text-brand-orange">Clear</a>
        @endif
    </form>

    @if ($lookup)
        <div class="mt-3 rounded border border-brand-orange/30 bg-white p-4">
            @if (isset($lookup['error']))
                <p class="text-sm text-red-600">{{ $lookup['error'] }}</p>
            @else
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <p class="font-mono text-base font-bold text-brand-navy">{{ $lookup['phone'] }}</p>
                        <a href="tel:{{ $lookup['phone'] }}" class="text-xs font-semibold text-brand-navy hover:text-brand-orange"><i class="fa-solid fa-phone text-[10px]"></i> Call</a>
                        <a href="https://wa.me/88{{ $lookup['phone'] }}" target="_blank" rel="noopener" class="text-xs font-semibold text-green-600 hover:underline"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                        @if ($lookup['blocked'])
                            <span class="rounded bg-red-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Blocked</span>
                        @endif
                        @if ($lookup['total'] === 0)
                            <span class="text-xs text-brand-navy/50">No orders from this number yet.</span>
                        @endif
                    </div>
                    @if ($lookup['blocked'])
                        <form action="{{ route('admin.fraud.unblock', $lookup['blocked']) }}" method="POST">
                            @csrf @method('DELETE')
                            <button class="rounded border border-brand-navy/15 px-3 py-1 text-xs font-semibold hover:border-brand-orange hover:text-brand-orange">Unblock</button>
                        </form>
                    @else
                        <form action="{{ route('admin.fraud.block') }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="phone" value="{{ $lookup['phone'] }}">
                            <input type="text" name="reason" placeholder="Reason (optional)" maxlength="500"
                                class="w-44 rounded border border-brand-navy/15 px-2 py-1 text-xs focus:border-brand-orange focus:outline-none">
                            <button class="rounded bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700"><i class="fa-solid fa-ban text-[10px]"></i> Block number</button>
                        </form>
                    @endif
                </div>
                @include('admin.fraud-checker._history', ['history' => $lookup, 'steadfastReady' => $steadfastReady])
            @endif
        </div>
    @endif

    {{-- Tabs --}}
    @php
        $icons = ['flagged' => 'fa-triangle-exclamation', 'approved' => 'fa-circle-check', 'rejected' => 'fa-circle-xmark', 'blocked' => 'fa-ban'];
    @endphp
    <div class="mt-4 flex flex-wrap items-center gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.fraud.index', ['tab' => $key]) }}"
                class="flex items-center gap-2 rounded border px-3 py-1.5 text-xs font-semibold transition
                    {{ $tab === $key ? 'border-brand-orange bg-brand-orange text-white' : 'border-brand-navy/15 text-brand-navy hover:border-brand-orange hover:text-brand-orange' }}">
                <i class="fa-solid {{ $icons[$key] }} text-[10px]"></i>
                {{ $label }}
                <span class="rounded px-1.5 py-0.5 text-[10px] {{ $tab === $key ? 'bg-white/20' : ($key === 'flagged' && $counts[$key] > 0 ? 'bg-red-600 text-white' : 'bg-brand-navy/5') }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    @if ($tab === 'blocked')
        <div class="mt-4 rounded border border-brand-navy/10 bg-white">
            <form action="{{ route('admin.fraud.block') }}" method="POST" class="flex flex-wrap items-center gap-2 border-b border-brand-navy/10 p-3">
                @csrf
                <input type="text" name="phone" placeholder="01XXXXXXXXX" required maxlength="30" inputmode="tel"
                    class="w-44 rounded border border-brand-navy/15 px-3 py-1.5 text-sm focus:border-brand-orange focus:outline-none">
                <input type="text" name="reason" placeholder="Reason (optional)" maxlength="500"
                    class="w-64 max-w-full rounded border border-brand-navy/15 px-3 py-1.5 text-sm focus:border-brand-orange focus:outline-none">
                <button class="rounded bg-red-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-red-700"><i class="fa-solid fa-ban text-xs"></i> Block number</button>
                <span class="text-xs text-brand-navy/50">Blocked numbers can still order (they are not told), but every order lands here for review.</span>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/50">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Phone</th>
                            <th class="px-4 py-2.5 font-semibold">Reason</th>
                            <th class="px-4 py-2.5 font-semibold">Blocked by</th>
                            <th class="px-4 py-2.5 font-semibold">Since</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-navy/5">
                        @forelse ($blocked as $b)
                            <tr>
                                <td class="px-4 py-2.5 font-mono font-semibold"><a href="{{ route('admin.fraud.index', ['tab' => 'blocked', 'phone' => $b->phone]) }}" class="hover:text-brand-orange">{{ $b->phone }}</a></td>
                                <td class="px-4 py-2.5 text-brand-navy/70">{{ $b->reason ?: '—' }}</td>
                                <td class="px-4 py-2.5 text-xs text-brand-navy/60">{{ $b->blocker?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-xs text-brand-navy/60">{{ $b->created_at?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <form action="{{ route('admin.fraud.unblock', $b) }}" method="POST" class="inline">
                                        @csrf @method('DELETE')
                                        <button class="rounded border border-brand-navy/15 px-3 py-1 text-xs font-semibold hover:border-brand-orange hover:text-brand-orange">Unblock</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-brand-navy/50">No blocked numbers.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $blocked->links() }}</div>
    @else
        <div class="mt-4 space-y-3">
            @forelse ($orders as $order)
                @php $history = $histories[$order->id]; $wa = \App\Services\FraudChecker::normalize($order->phone); @endphp
                <div class="rounded border {{ $tab === 'flagged' ? 'border-red-200' : 'border-brand-navy/10' }} bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-sm font-bold text-brand-orange hover:underline">{{ $order->order_number }}</a>
                                <span class="rounded bg-brand-navy/5 px-2 py-0.5 text-[11px] font-semibold text-brand-navy/70">{{ $order->status_label }}</span>
                                <span class="text-xs text-brand-navy/50">{{ $order->created_at?->format('d M Y, h:i A') }}</span>
                                @if ($history['blocked'])
                                    <span class="rounded bg-red-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Blocked number</span>
                                @endif
                            </div>
                            <p class="mt-1.5 font-semibold text-brand-navy">{{ $order->name }}</p>
                            <div class="mt-0.5 flex flex-wrap items-center gap-3 text-sm">
                                <a href="tel:{{ $order->phone }}" class="font-semibold text-brand-navy hover:text-brand-orange"><i class="fa-solid fa-phone text-xs"></i> {{ $order->phone }}</a>
                                @if ($wa)
                                    <a href="https://wa.me/88{{ $wa }}" target="_blank" rel="noopener" class="text-xs font-semibold text-green-600 hover:underline"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-brand-navy/60">{{ collect([$order->address, $order->thana, $order->city])->filter()->implode(', ') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold text-brand-navy">৳{{ money($order->total) }}</p>
                            <p class="text-xs text-brand-navy/60">{{ $order->items->sum('quantity') }} item(s) · {{ $order->payment_method_name }}</p>
                        </div>
                    </div>

                    <p class="mt-2 text-xs text-brand-navy/70">
                        {{ $order->items->map(fn ($i) => $i->product_name.' ×'.$i->quantity)->implode(', ') }}
                    </p>

                    <div class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                        <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                        <span class="font-semibold">Reason:</span> {{ $order->fraud_reason ?: 'Flagged for review' }}
                    </div>

                    <div class="mt-3">
                        <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wide text-brand-navy/50">Previous orders from this number</p>
                        @include('admin.fraud-checker._history', ['history' => $history, 'steadfastReady' => $steadfastReady, 'previousLabel' => 'Previous'])
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-brand-navy/5 pt-3">
                        @if ($tab !== 'flagged')
                            <span class="mr-auto text-xs text-brand-navy/60">
                                {{ ucfirst($order->fraud_status) }} by {{ $order->fraudChecker?->name ?? 'admin' }} · {{ $order->fraud_checked_at?->format('d M Y, h:i A') }}
                            </span>
                        @endif
                        @if ($order->fraud_status !== 'approved')
                            <form action="{{ route('admin.fraud.approve', $order) }}" method="POST">
                                @csrf @method('PATCH')
                                <button class="inline-flex items-center gap-1.5 rounded bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700">
                                    <i class="fa-solid fa-check text-[10px]"></i> Approve
                                </button>
                            </form>
                        @endif
                        @if ($order->fraud_status !== 'rejected')
                            <form action="{{ route('admin.fraud.reject', $order) }}" method="POST" class="flex items-center gap-2"
                                onsubmit="return confirm('Reject and cancel order {{ $order->order_number }}? Its stock will be restored.')">
                                @csrf @method('PATCH')
                                <label class="flex items-center gap-1 text-xs text-brand-navy/70">
                                    <input type="checkbox" name="block" value="1" class="rounded border-brand-navy/30" @checked(! $history['blocked'] && $history['returned'] > 0) @disabled((bool) $history['blocked'])>
                                    Also block number
                                </label>
                                <button class="inline-flex items-center gap-1.5 rounded bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                    <i class="fa-solid fa-xmark text-[10px]"></i> Reject &amp; cancel
                                </button>
                            </form>
                        @endif
                        @if ($wa)
                            @if ($history['blocked'])
                                <form action="{{ route('admin.fraud.unblock', $history['blocked']) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button class="rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold hover:border-brand-orange hover:text-brand-orange">Unblock number</button>
                                </form>
                            @else
                                <form action="{{ route('admin.fraud.block') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="phone" value="{{ $wa }}">
                                    <input type="hidden" name="reason" value="Order {{ $order->order_number }}: {{ \Illuminate\Support\Str::limit($order->fraud_reason, 200) }}">
                                    <button class="rounded border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"><i class="fa-solid fa-ban text-[10px]"></i> Block number</button>
                                </form>
                            @endif
                        @endif
                        <a href="{{ route('admin.orders.show', $order) }}" class="ml-auto rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold hover:border-brand-orange hover:text-brand-orange">Open order</a>
                    </div>
                </div>
            @empty
                <div class="rounded border border-brand-navy/10 bg-white px-4 py-12 text-center text-sm text-brand-navy/50">
                    @if ($tab === 'flagged')
                        <i class="fa-solid fa-shield-halved mb-2 block text-2xl text-green-500"></i>
                        No orders waiting for review.
                    @else
                        No {{ strtolower($tabs[$tab]) }} orders yet.
                    @endif
                </div>
            @endforelse
        </div>
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif

    @push('scripts')
        <script>
            function steadfastRecord(url) {
                return {
                    loading: false, data: null, error: null,
                    async load() {
                        this.loading = true; this.error = null;
                        try {
                            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                            const json = await res.json().catch(() => ({}));
                            if (json.success) { this.data = json; } else { this.error = json.message || 'Could not reach Steadfast.'; }
                        } catch (e) {
                            this.error = 'Could not reach Steadfast.';
                        } finally {
                            this.loading = false;
                        }
                    },
                };
            }
        </script>
    @endpush
</x-admin-layout>
