<x-admin-layout title="Wholesale Request #{{ $item->id }} - Sattwik Foods Admin">
    @php
        $badge = [
            'pending' => 'bg-amber-100 text-amber-700',
            'approved' => 'bg-emerald-100 text-emerald-700',
            'rejected' => 'bg-red-100 text-red-600',
        ];
        $rows = [
            ['fa-regular fa-user', 'Full name', $item->name],
            ['fa-solid fa-store', 'Company / shop', $item->company_name],
            ['fa-solid fa-phone', 'Phone', $item->phone],
            ['fa-brands fa-whatsapp', 'WhatsApp', $item->whatsapp ?: 'Same as phone'],
            ['fa-regular fa-envelope', 'Email', $item->email ?: '—'],
            ['fa-solid fa-globe', 'Website', $item->website ?: '—'],
            ['fa-solid fa-location-dot', 'City / district', $item->city ?: '—'],
        ];
    @endphp

    <a href="{{ route('admin.wholesale.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 transition hover:text-brand-orange">
        <i class="fa-solid fa-arrow-left"></i> Back to Wholesale Requests
    </a>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-serif text-2xl font-bold">Wholesale Request <span class="text-brand-navy/40">#{{ $item->id }}</span></h1>
            <span class="rounded-full px-3 py-1 text-xs font-bold capitalize {{ $badge[$item->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $item->status }}</span>
        </div>
        <p class="text-sm text-brand-navy/50">
            Received {{ $item->created_at->format('d M Y, h:i A') }} <span class="text-brand-navy/35">({{ $item->created_at->diffForHumans() }})</span>
        </p>
    </div>


    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_340px]">
        {{-- ===== Details ===== --}}
        <div class="space-y-5">
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
                <div class="flex items-center gap-3 border-b border-brand-navy/5 px-6 py-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-orange/10 text-lg font-bold text-brand-orange">
                        {{ strtoupper(mb_substr($item->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-brand-navy">{{ $item->name }}</p>
                        <p class="truncate text-xs text-brand-navy/50">{{ $item->company_name }}@if ($item->city) · {{ $item->city }}@endif</p>
                    </div>
                </div>
                <dl class="grid sm:grid-cols-2">
                    @php
                        $rowCount = count($rows);
                        $lastRowStart = $rowCount % 2 ? $rowCount - 1 : $rowCount - 2;
                    @endphp
                    @foreach ($rows as $i => [$icon, $label, $value])
                        @php $spansFull = $rowCount % 2 && $i === $rowCount - 1; @endphp
                        <div class="flex items-start gap-3 border-brand-navy/5 px-6 py-4 {{ $i < $rowCount - 1 ? 'border-b' : '' }} {{ $i >= $lastRowStart ? 'sm:border-b-0' : '' }} {{ $spansFull ? 'sm:col-span-2' : ($i % 2 === 0 ? 'sm:border-r' : '') }}">
                            <i class="{{ $icon }} mt-0.5 w-4 text-center text-brand-orange"></i>
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-brand-navy/40">{{ $label }}</dt>
                                <dd class="mt-0.5 break-words text-sm font-medium text-brand-navy">
                                    @if ($label === 'Website' && $item->website_url)
                                        <a href="{{ $item->website_url }}" target="_blank" rel="noopener nofollow" class="text-brand-orange hover:underline">{{ $value }} <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i></a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
                <h2 class="text-sm font-bold text-brand-navy">Company trade licence</h2>
                @if ($item->has_license)
                    @php $licenseUrl = route('admin.wholesale.license', $item); @endphp
                    <div class="mt-3 flex flex-col gap-4 rounded-lg border border-brand-navy/10 p-3 sm:flex-row sm:items-center">
                        <a href="{{ $licenseUrl }}" target="_blank" rel="noopener"
                            class="flex h-28 w-full shrink-0 items-center justify-center overflow-hidden rounded-md bg-brand-navy/[0.04] sm:w-40">
                            @if ($item->license_is_image)
                                <img src="{{ $licenseUrl }}" alt="Trade licence" class="h-full w-full object-cover">
                            @else
                                <span class="flex flex-col items-center gap-1 text-red-500">
                                    <i class="fa-regular fa-file-pdf text-4xl"></i>
                                    <span class="text-[11px] font-bold">PDF</span>
                                </span>
                            @endif
                        </a>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-brand-navy" title="{{ $item->trade_license_name }}">{{ $item->trade_license_name ?: 'Trade licence' }}</p>
                            <p class="mt-0.5 text-xs text-brand-navy/45">Uploaded with this request</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ $licenseUrl }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-navy px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-brand-orange">
                                    <i class="fa-regular fa-eye"></i> View
                                </a>
                                <a href="{{ $licenseUrl }}?download=1"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-brand-navy/15 px-3.5 py-2 text-xs font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
                                    <i class="fa-solid fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <p class="mt-2 text-sm text-brand-navy/40">Not provided.</p>
                @endif

                <h2 class="mt-6 text-sm font-bold text-brand-navy">Requirement / message</h2>
                @if ($item->message)
                    <div class="mt-3 whitespace-pre-line rounded-lg bg-brand-navy/[0.03] p-4 text-sm leading-relaxed text-brand-navy/80">{{ $item->message }}</div>
                @else
                    <p class="mt-2 text-sm text-brand-navy/40">No message.</p>
                @endif
            </div>
        </div>

        {{-- ===== Actions ===== --}}
        <div class="space-y-5">
            {{-- Wholesale login status --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5">
                <h2 class="text-sm font-bold text-brand-navy">Wholesale login</h2>
                @if ($item->user && $item->user->isWholesaler())
                    <p class="mt-2 flex items-center gap-2 text-sm font-semibold text-emerald-600"><i class="fa-solid fa-circle-check"></i> Active — can see prices &amp; order</p>
                    <p class="mt-1 text-xs text-brand-navy/45">Signs in with {{ $item->user->email }}</p>
                @elseif ($item->user)
                    <p class="mt-2 flex items-center gap-2 text-sm font-semibold text-red-500"><i class="fa-solid fa-ban"></i> Suspended</p>
                    <p class="mt-1 text-xs text-brand-navy/45">Approve again to restore access.</p>
                @elseif ($item->password)
                    <p class="mt-2 flex items-center gap-2 text-sm font-semibold text-amber-600"><i class="fa-solid fa-hourglass-half"></i> Not created yet</p>
                    <p class="mt-1 text-xs text-brand-navy/45">Approving creates the login with the password the customer chose.</p>
                @else
                    <p class="mt-2 flex items-center gap-2 text-sm font-semibold text-brand-navy/50"><i class="fa-solid fa-circle-minus"></i> No password on this request</p>
                    <p class="mt-1 text-xs text-brand-navy/45">Sent before logins were added; ask the customer to apply again.</p>
                @endif
            </div>

            <form action="{{ route('admin.wholesale.status', $item) }}" method="POST" class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-brand-navy/5">
                @csrf
                @method('PATCH')
                <h2 class="text-sm font-bold text-brand-navy">Review request</h2>
                @if ($errors->any())
                    <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-600">{{ $errors->first() }}</p>
                @endif
                @if ($item->reviewed_at)
                    <p class="mt-1 text-xs text-brand-navy/45">Last updated {{ $item->reviewed_at->format('d M Y, h:i A') }}</p>
                @endif

                <label for="admin-note" class="mt-4 block text-xs font-semibold text-brand-navy/60">Internal note (optional)</label>
                <textarea id="admin-note" name="admin_note" rows="3" maxlength="2000" placeholder="e.g. Sent price list on WhatsApp"
                    class="mt-1.5 w-full rounded-lg border border-brand-navy/15 px-3 py-2 text-sm focus:border-brand-orange focus:outline-none">{{ old('admin_note', $item->admin_note) }}</textarea>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="submit" name="status" value="approved" @disabled($item->status === 'approved')
                        class="flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                        <i class="fa-solid fa-check text-xs"></i> Approve
                    </button>
                    <button type="submit" name="status" value="rejected" @disabled($item->status === 'rejected')
                        class="flex items-center justify-center gap-2 rounded-lg bg-red-500 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-red-600 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
                        <i class="fa-solid fa-xmark text-xs"></i> Reject
                    </button>
                </div>
                @if ($item->status !== 'pending')
                    <button type="submit" name="status" value="pending" class="mt-2 w-full rounded-lg border border-brand-navy/15 px-3 py-2 text-xs font-semibold text-brand-navy/60 transition hover:border-brand-orange hover:text-brand-orange cursor-pointer">
                        Move back to pending
                    </button>
                @endif
                <p class="mt-3 text-[11px] leading-snug text-brand-navy/40">Approve gives the customer wholesale access (prices &amp; ordering). Reject or pending removes it.</p>
            </form>

            <form action="{{ route('admin.wholesale.destroy', $item) }}" method="POST" onsubmit="return confirm('Delete this wholesale request permanently? If it was approved, the customer loses wholesale access (they can apply again). This cannot be undone.');"
                class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-red-100">
                @csrf
                @method('DELETE')
                <h2 class="text-sm font-bold text-red-600">Delete request</h2>
                <p class="mt-1 text-xs text-brand-navy/45">Permanently removes this request. An approved customer loses wholesale access.</p>
                <button type="submit" class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-500 hover:text-white cursor-pointer">
                    <i class="fa-regular fa-trash-can text-xs"></i> Delete
                </button>
            </form>

            <div class="rounded-xl bg-white p-5 text-xs text-brand-navy/45 shadow-sm ring-1 ring-brand-navy/5">
                <p><span class="font-semibold text-brand-navy/60">Request ID:</span> #{{ $item->id }}</p>
                @if ($item->ip)
                    <p class="mt-1"><span class="font-semibold text-brand-navy/60">Sent from IP:</span> {{ $item->ip }}</p>
                @endif
            </div>
        </div>
    </div>
</x-admin-layout>
