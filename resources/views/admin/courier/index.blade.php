<x-admin-layout title="Courier (Steadfast) - Sattwik Foods Admin">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl font-bold">Courier — Steadfast</h1>
            <p class="mt-0.5 text-sm text-brand-navy/60">Book orders with Steadfast and follow every parcel's delivery status in one place.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($tab === 'transit' && $counts['transit'] > 0)
                <button type="button" id="refreshAll"
                    class="flex items-center gap-2 rounded border border-brand-navy/15 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
                    <i class="fa-solid fa-rotate"></i> Refresh all statuses
                </button>
            @endif
            @if (auth()->user()?->isSuperAdmin())
                <a href="{{ route('admin.steadfast.index') }}"
                    class="flex items-center gap-2 rounded border border-brand-navy/15 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
                    <i class="fa-solid fa-gear"></i> Steadfast settings
                </a>
            @endif
        </div>
    </div>

    @unless ($configured)
        <div class="mt-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
            Steadfast is not connected yet. Add the API Key and Secret Key and tick <b>Active</b> in Settings → Steadfast.
        </div>
    @endunless

    {{-- Summary --}}
    <div class="mt-4 grid gap-3 sm:grid-cols-4">
        @foreach ([
            ['ready', 'Ready to book', 'fa-box', 'text-brand-orange'],
            ['transit', 'On the way', 'fa-truck-fast', 'text-sky-600'],
            ['delivered', 'Delivered', 'fa-circle-check', 'text-green-600'],
            ['returned', 'Returned / cancelled', 'fa-rotate-left', 'text-red-600'],
        ] as [$key, $label, $icon, $color])
            <a href="{{ route('admin.courier.index', ['tab' => $key]) }}"
                class="rounded border bg-white p-4 transition hover:border-brand-orange {{ $tab === $key ? 'border-brand-orange ring-1 ring-brand-orange/30' : 'border-brand-navy/10' }}">
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-brand-navy/50"><i class="fa-solid {{ $icon }} {{ $color }}"></i> {{ $label }}</p>
                <p class="mt-1 text-2xl font-bold text-brand-navy">{{ $counts[$key] }}</p>
                @if ($key === 'transit')
                    <p class="text-xs text-brand-navy/50">COD to collect: ৳{{ money($codInTransit) }}</p>
                @endif
            </a>
        @endforeach
    </div>

    {{-- Tabs + search --}}
    <div class="mt-4 flex flex-wrap items-center gap-2">
        @foreach (['ready' => 'Ready to book', 'transit' => 'On the way', 'delivered' => 'Delivered', 'returned' => 'Returned / cancelled', 'all' => 'All sent to courier'] as $key => $label)
            <a href="{{ route('admin.courier.index', array_filter(['tab' => $key, 'search' => $search])) }}"
                class="flex items-center gap-2 rounded border px-3 py-1.5 text-xs font-semibold transition
                    {{ $tab === $key ? 'border-brand-orange bg-brand-orange text-white' : 'border-brand-navy/15 text-brand-navy hover:border-brand-orange hover:text-brand-orange' }}">
                {{ $label }}
                <span class="rounded px-1.5 py-0.5 text-[10px] {{ $tab === $key ? 'bg-white/20' : 'bg-brand-navy/5' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach

        <form action="{{ route('admin.courier.index') }}" class="ml-auto flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Order #, name, phone, CID, tracking…"
                class="w-60 rounded border border-brand-navy/15 px-3 py-1.5 text-sm focus:border-brand-orange focus:outline-none">
            <button type="submit" class="rounded bg-brand-navy px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-brand-orange">Search</button>
        </form>
    </div>

    @if ($tab === 'ready' && $orders->count())
        <div class="mt-3 flex flex-wrap items-center gap-3 rounded border border-brand-navy/10 bg-white px-4 py-2.5 text-sm">
            <label class="flex items-center gap-2 font-medium"><input type="checkbox" id="selectAll" class="rounded border-gray-300"> Select all on this page</label>
            <button type="button" id="bookSelected"
                class="ml-auto flex items-center gap-2 rounded bg-brand-orange px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-brand-navy disabled:cursor-not-allowed disabled:opacity-50" disabled>
                <i class="fa-solid fa-truck"></i> Book selected with Steadfast
            </button>
        </div>
    @endif

    <div id="courierMsg" class="mt-3 hidden rounded px-4 py-2.5 text-sm"></div>

    {{-- Table --}}
    <div class="mt-3 overflow-x-auto rounded border border-brand-navy/10 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/60">
                <tr>
                    @if ($tab === 'ready')<th class="w-8 px-3 py-2.5"></th>@endif
                    <th class="px-3 py-2.5 font-semibold">Order</th>
                    <th class="px-3 py-2.5 font-semibold">Customer</th>
                    <th class="px-3 py-2.5 font-semibold">COD</th>
                    <th class="px-3 py-2.5 font-semibold">Consignment / Tracking</th>
                    <th class="px-3 py-2.5 font-semibold">Courier status</th>
                    <th class="px-3 py-2.5 font-semibold">Order status</th>
                    <th class="px-3 py-2.5 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-navy/5">
                @forelse ($orders as $order)
                    @php
                        $booked = $order->steadfast_consignment_id || $order->steadfast_tracking_code;
                        $sf = $order->steadfast_status ? strtolower($order->steadfast_status) : null;
                        $sfLabel = $sf ? ($labels[$sf] ?? [ucfirst(str_replace('_', ' ', $sf)), '', 'bg-gray-100 text-gray-700']) : null;
                        $orderColors = ['pending' => 'bg-amber-100 text-amber-700', 'processing' => 'bg-blue-100 text-blue-700', 'shipped' => 'bg-indigo-100 text-indigo-700', 'delivered' => 'bg-green-100 text-green-700', 'cancelled' => 'bg-red-100 text-red-700', 'returned' => 'bg-rose-100 text-rose-700'];
                    @endphp
                    <tr class="align-top transition hover:bg-brand-navy/[0.02]" data-order-row>
                        @if ($tab === 'ready')
                            <td class="px-3 py-3"><input type="checkbox" class="row-check rounded border-gray-300" value="{{ route('admin.orders.steadfast.book', $order) }}" data-number="{{ $order->order_number }}"></td>
                        @endif
                        <td class="px-3 py-3">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-navy hover:text-brand-orange">{{ $order->order_number }}</a>
                            <p class="text-xs text-brand-navy/50">{{ $order->created_at?->format('d M, h:i A') }}</p>
                        </td>
                        <td class="px-3 py-3">
                            <p class="font-medium">{{ $order->name }}</p>
                            <a href="tel:{{ $order->phone }}" class="text-xs text-brand-navy/60 hover:text-brand-orange">{{ $order->phone }}</a>
                            <p class="max-w-[220px] truncate text-xs text-brand-navy/50" title="{{ collect([$order->address, $order->area, $order->thana, $order->city])->filter()->implode(', ') }}">{{ collect([$order->thana, $order->city])->filter()->implode(', ') }}</p>
                        </td>
                        <td class="px-3 py-3 font-semibold">৳{{ money($order->cod_due) }}
                            <p class="text-[11px] font-normal text-brand-navy/50">{{ $order->payment_method_name ?? strtoupper($order->payment_method) }}</p>
                        </td>
                        <td class="px-3 py-3 text-xs">
                            @if ($booked)
                                <p>CID: <span class="font-mono font-semibold">{{ $order->steadfast_consignment_id ?: '—' }}</span></p>
                                @if ($order->steadfast_tracking_code)
                                    <a href="https://steadfast.com.bd/t/{{ $order->steadfast_tracking_code }}" target="_blank" rel="noopener" class="font-mono text-brand-orange hover:underline">{{ $order->steadfast_tracking_code }} <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i></a>
                                @endif
                            @else
                                <span class="text-brand-navy/40">Not sent yet</span>
                            @endif
                        </td>
                        <td class="px-3 py-3" data-sf-status>
                            @if ($sfLabel)
                                <span class="inline-block rounded px-2 py-0.5 text-[11px] font-semibold {{ $sfLabel[2] }}">{{ $sfLabel[0] }}</span>
                                @if ($sfLabel[1])<p class="mt-0.5 text-[11px] text-brand-navy/50">{{ $sfLabel[1] }}</p>@endif
                            @elseif ($booked)
                                <span class="text-xs text-brand-navy/40">Booked — refresh to see status</span>
                            @else
                                <span class="text-xs text-brand-navy/40">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <span class="inline-block rounded px-2 py-0.5 text-[11px] font-semibold {{ $orderColors[$order->status] ?? 'bg-gray-100 text-gray-700' }}">{{ $order->status === 'returned' ? 'Returned' : ucfirst($order->status) }}</span>
                            @if ($order->fraud_status === 'flagged')
                                <p class="mt-1"><a href="{{ route('admin.fraud.index') }}" class="text-[11px] font-semibold text-red-600 hover:underline"><i class="fa-solid fa-user-shield"></i> Fraud check</a></p>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right">
                            <div class="flex justify-end gap-1.5">
                                @if (! $booked && in_array($order->status, ['pending', 'processing'], true))
                                    <button type="button" data-book="{{ route('admin.orders.steadfast.book', $order) }}" data-number="{{ $order->order_number }}"
                                        class="rounded bg-brand-orange px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-navy">
                                        <i class="fa-solid fa-truck"></i> Book
                                    </button>
                                @endif
                                @if ($booked)
                                    <button type="button" data-refresh="{{ route('admin.orders.steadfast.status', $order) }}" title="Get the latest status from Steadfast"
                                        class="rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold transition hover:border-brand-orange hover:text-brand-orange">
                                        <i class="fa-solid fa-rotate"></i> Refresh
                                    </button>
                                @endif
                                <a href="{{ route('admin.orders.show', $order) }}" class="rounded border border-brand-navy/15 px-3 py-1.5 text-xs font-semibold transition hover:border-brand-orange hover:text-brand-orange">View</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-sm text-brand-navy/50">
                            <i class="fa-solid fa-truck-ramp-box mb-2 text-2xl text-brand-navy/20"></i>
                            <p>No orders here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>

    <script>
        (function () {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const msg = document.getElementById('courierMsg');
            const show = (text, ok) => {
                msg.textContent = text;
                msg.className = 'mt-3 rounded px-4 py-2.5 text-sm ' + (ok ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200');
            };
            const call = async (url, method) => {
                const res = await fetch(url, { method, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' } });
                let data = {};
                try { data = await res.json(); } catch (e) {}
                return { ok: res.ok && data.success !== false, message: data.message || (res.ok ? 'Done' : 'Request failed (' + res.status + ')') };
            };

            document.querySelectorAll('[data-book]').forEach(btn => btn.addEventListener('click', async () => {
                if (!confirm('Send order ' + btn.dataset.number + ' to Steadfast?')) return;
                btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                const r = await call(btn.dataset.book, 'POST');
                show(btn.dataset.number + ': ' + r.message, r.ok);
                if (r.ok) setTimeout(() => location.reload(), 900); else { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-truck"></i> Book'; }
            }));

            document.querySelectorAll('[data-refresh]').forEach(btn => btn.addEventListener('click', async () => {
                btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
                const r = await call(btn.dataset.refresh, 'GET');
                show(r.message, r.ok);
                setTimeout(() => location.reload(), 900);
            }));

            const refreshAll = document.getElementById('refreshAll');
            if (refreshAll) refreshAll.addEventListener('click', async () => {
                const buttons = [...document.querySelectorAll('[data-refresh]')];
                refreshAll.disabled = true;
                let done = 0, failed = 0;
                for (const b of buttons) {
                    refreshAll.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + (done + failed + 1) + ' / ' + buttons.length;
                    const r = await call(b.dataset.refresh, 'GET');
                    r.ok ? done++ : failed++;
                }
                show('Updated ' + done + ' parcel(s)' + (failed ? ', ' + failed + ' could not be updated' : '') + '.', failed === 0);
                setTimeout(() => location.reload(), 1200);
            });

            const selectAll = document.getElementById('selectAll');
            const bookSelected = document.getElementById('bookSelected');
            const checks = () => [...document.querySelectorAll('.row-check')];
            const sync = () => { if (bookSelected) bookSelected.disabled = !checks().some(c => c.checked); };
            if (selectAll) selectAll.addEventListener('change', () => { checks().forEach(c => c.checked = selectAll.checked); sync(); });
            checks().forEach(c => c.addEventListener('change', sync));
            if (bookSelected) bookSelected.addEventListener('click', async () => {
                const picked = checks().filter(c => c.checked);
                if (!picked.length || !confirm('Send ' + picked.length + ' order(s) to Steadfast?')) return;
                bookSelected.disabled = true;
                let ok = 0; const errors = [];
                for (const c of picked) {
                    bookSelected.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + (ok + errors.length + 1) + ' / ' + picked.length;
                    const r = await call(c.value, 'POST');
                    r.ok ? ok++ : errors.push(c.dataset.number + ': ' + r.message);
                }
                show('Booked ' + ok + ' order(s).' + (errors.length ? ' Failed — ' + errors.join(' | ') : ''), errors.length === 0);
                setTimeout(() => location.reload(), errors.length ? 4000 : 1200);
            });
        })();
    </script>
</x-admin-layout>
