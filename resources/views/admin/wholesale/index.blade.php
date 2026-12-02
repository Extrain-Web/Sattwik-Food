<x-admin-layout title="Wholesale Requests - Sattwik Foods Admin">
    @php
        $badge = [
            'pending' => 'bg-amber-100 text-amber-700',
            'approved' => 'bg-emerald-100 text-emerald-700',
            'rejected' => 'bg-red-100 text-red-600',
        ];
        $cards = [
            [null, 'All requests', $total, 'fa-boxes-stacked', 'bg-brand-navy/5 text-brand-navy'],
            ['pending', 'Pending', $counts['pending'] ?? 0, 'fa-hourglass-half', 'bg-amber-100 text-amber-600'],
            ['approved', 'Approved', $counts['approved'] ?? 0, 'fa-circle-check', 'bg-emerald-100 text-emerald-600'],
            ['rejected', 'Rejected', $counts['rejected'] ?? 0, 'fa-circle-xmark', 'bg-red-100 text-red-500'],
        ];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold">Wholesale Requests</h1>
            <p class="mt-1 text-sm text-brand-navy/60">Bulk-order enquiries sent from the website's Wholesale page.</p>
        </div>
        <a href="{{ route('wholesale.apply') }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-brand-navy/15 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i> View form
        </a>
    </div>


    {{-- Status cards (also filters) --}}
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as [$key, $label, $num, $icon, $tone])
            <a href="{{ route('admin.wholesale.index', array_filter(['status' => $key, 'search' => $search ?: null])) }}"
                class="flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 transition hover:-translate-y-0.5 {{ $status === $key ? 'ring-2 ring-brand-orange' : 'ring-brand-navy/5' }}">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                    <i class="fa-solid {{ $icon }}"></i>
                </span>
                <span>
                    <span class="block text-2xl font-bold leading-none text-brand-navy">{{ $num }}</span>
                    <span class="mt-1 block text-xs font-medium text-brand-navy/55">{{ $label }}</span>
                </span>
            </a>
        @endforeach
    </div>

    {{-- Search --}}
    <form method="GET" action="{{ route('admin.wholesale.index') }}" class="mt-5 flex flex-wrap items-center gap-2">
        @if ($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="relative min-w-[240px] flex-1">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-navy/35"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search name, company, phone, email, city, website…"
                class="w-full rounded-lg border border-brand-navy/15 bg-white py-2.5 pl-9 pr-3 text-sm focus:border-brand-orange focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-brand-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-orange cursor-pointer">Search</button>
        @if ($search || $status)
            <a href="{{ route('admin.wholesale.index') }}" class="px-2 text-sm font-medium text-brand-navy/50 hover:text-brand-orange">Reset</a>
        @endif
    </form>

    {{-- Table --}}
    <div class="mt-4 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-brand-navy/5">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-navy/[0.03] text-xs uppercase tracking-wide text-brand-navy/60">
                <tr>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">#</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Customer / Company</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Contact</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">City</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Trade licence</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Status</th>
                    <th class="whitespace-nowrap px-4 py-3 font-semibold">Received</th>
                    <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-navy/5">
                @forelse ($requests as $r)
                    <tr class="transition hover:bg-brand-navy/[0.02] {{ $r->status === 'pending' ? 'bg-amber-50/40' : '' }}">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-brand-navy/40">#{{ $r->id }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.wholesale.show', $r) }}" class="block font-semibold text-brand-navy hover:text-brand-orange">{{ $r->name }}</a>
                            <span class="block text-xs text-brand-navy/55"><i class="fa-solid fa-store mr-1 text-[10px]"></i>{{ $r->company_name }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="tel:{{ $r->phone }}" class="block font-medium text-brand-navy hover:text-brand-orange">{{ $r->phone }}</a>
                            @if ($r->email)
                                <span class="block max-w-[200px] truncate text-xs text-brand-navy/50" title="{{ $r->email }}">{{ $r->email }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-brand-navy/70">{{ $r->city ?: '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($r->has_license)
                                <a href="{{ route('admin.wholesale.license', $r) }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-600 transition hover:bg-blue-600 hover:text-white">
                                    <i class="fa-regular {{ $r->license_is_image ? 'fa-file-image' : 'fa-file-pdf' }}"></i> View file
                                </a>
                            @else
                                <span class="text-xs text-brand-navy/35">Not provided</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize {{ $badge[$r->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $r->status }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-brand-navy/55" title="{{ $r->created_at->format('d M Y, h:i A') }}">
                            {{ $r->created_at->format('d M Y') }}<br><span class="text-brand-navy/40">{{ $r->created_at->diffForHumans() }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.wholesale.show', $r) }}" title="View details"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-navy/5 text-brand-navy transition hover:bg-brand-orange hover:text-white">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </a>
                                <form action="{{ route('admin.wholesale.destroy', $r) }}" method="POST" onsubmit="return confirm('Delete this wholesale request? If it was approved, the customer loses wholesale access (they can apply again). This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-500 transition hover:bg-red-500 hover:text-white cursor-pointer">
                                        <i class="fa-regular fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-14 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-navy/5 text-brand-navy/30">
                                <i class="fa-solid fa-boxes-stacked text-xl"></i>
                            </span>
                            <p class="mt-3 text-sm font-semibold text-brand-navy/60">No wholesale requests {{ $search || $status ? 'match these filters' : 'yet' }}.</p>
                            <p class="mt-1 text-xs text-brand-navy/40">Requests sent from the website's Wholesale page will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $requests->links() }}</div>
</x-admin-layout>
