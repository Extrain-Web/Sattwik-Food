{{-- bKash / Nagad / Rocket send-money details + verify actions (admin order page) --}}
@if ($manual = $order->manualPayment())
    @php
        $wallet = \App\Support\PaymentMethods::wallet($order->payment_method);
        $raw = (array) $manual->raw_response;
        $isAdvance = (float) $manual->amount < (float) $order->total;
        [$badgeClass, $badgeText] = match ($manual->status) {
            'completed' => ['bg-emerald-100 text-emerald-800', 'Verified'],
            'rejected', 'failed' => ['bg-rose-100 text-rose-700', 'Rejected'],
            default => ['bg-amber-100 text-amber-800', 'Waiting for verification'],
        };
    @endphp
    <div class="mb-3 rounded-xl border p-3 text-xs" style="border-color: {{ $wallet['color'] }}40; background-color: {{ $wallet['color'] }}08;">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-bold text-gray-900">
                <span class="flex h-6 w-6 items-center justify-center rounded-md text-[10px] font-extrabold text-white" style="background-color: {{ $wallet['color'] }}">{{ $wallet['badge'] }}</span>
                {{ $wallet['label'] }} Send Money
            </span>
            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $badgeClass }}">{{ $badgeText }}</span>
        </div>
        <dl class="mt-2.5 space-y-1.5">
            <div class="flex justify-between gap-2">
                <dt class="text-gray-500">Transaction ID</dt>
                <dd class="flex items-center gap-1.5 font-mono font-bold text-gray-900">
                    {{ $manual->transaction_id }}
                    <button type="button" onclick="copyText(@js($manual->transaction_id), this)" class="text-gray-400 hover:text-gray-700 cursor-pointer" title="Copy TrxID">
                        <i class="fa-regular fa-copy text-[11px]"></i>
                    </button>
                </dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="text-gray-500">Sender number</dt>
                <dd class="font-mono font-semibold text-gray-900">{{ $raw['sender_number'] ?? '—' }}</dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="text-gray-500">Amount{{ $isAdvance ? ' (delivery charge advance)' : '' }}</dt>
                <dd class="font-bold text-gray-900">৳{{ money($manual->amount) }}</dd>
            </div>
            @if (! empty($raw['account_number']))
                <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">Sent to</dt>
                    <dd class="font-mono text-gray-700">{{ $raw['account_number'] }} ({{ ucfirst($raw['account_type'] ?? 'personal') }})</dd>
                </div>
            @endif
            @if ($isAdvance)
                <div class="flex justify-between gap-2">
                    <dt class="text-gray-500">Rider collects</dt>
                    <dd class="font-semibold text-gray-900">৳{{ money($manual->status === 'completed' ? max(0, (float) $order->total - (float) $manual->amount) : (float) $order->total) }}</dd>
                </div>
            @endif
        </dl>

        <p class="mt-2.5 text-[11px] text-gray-500">Check this TrxID and amount in your {{ $wallet['label'] }} app / statement before confirming.</p>

        <div class="mt-2.5 flex gap-2">
            @if ($manual->status !== 'completed')
                <form action="{{ route('admin.orders.payment.verify', $order) }}" method="POST" class="flex-1">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-700 cursor-pointer">
                        <i class="fa-solid fa-check mr-1"></i> Mark as Paid
                    </button>
                </form>
            @endif
            @if (! in_array($manual->status, ['rejected', 'failed'], true))
                <form action="{{ route('admin.orders.payment.verify', $order) }}" method="POST" class="flex-1"
                    onsubmit="return confirm('Reject this payment? The order will stay unpaid.');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="reject">
                    <button type="submit" class="w-full rounded-lg border border-rose-300 bg-white px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 cursor-pointer">
                        <i class="fa-solid fa-xmark mr-1"></i> Reject payment
                    </button>
                </form>
            @endif
        </div>
    </div>
@endif
