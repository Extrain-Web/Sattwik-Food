<x-admin-layout title="Edit Wholesale Product - Sattwik Foods Admin">
    <a href="{{ route('admin.wholesale-products.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 transition hover:text-brand-orange">
        <i class="fa-solid fa-arrow-left"></i> Back to Wholesale Products
    </a>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-serif text-2xl font-bold">Edit Wholesale Product</h1>
        <a href="{{ route('wholesale.products.show', $product) }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-brand-navy/15 bg-white px-4 py-2 text-sm font-semibold text-brand-navy transition hover:border-brand-orange hover:text-brand-orange">
            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i> View on website
        </a>
    </div>

    <form action="{{ route('admin.wholesale-products.update', $product) }}" method="POST" enctype="multipart/form-data" class="mt-6">
        @csrf
        @method('PUT')
        @include('admin.wholesale-products._form')
    </form>

    @if ($product->images->isNotEmpty())
        <div class="mt-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-brand-navy/5">
            <h2 class="text-sm font-bold text-brand-navy">More pictures</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach ($product->images as $img)
                    <div class="relative">
                        <img src="{{ image_url($img->image) }}" alt="" class="h-24 w-24 rounded-lg bg-brand-navy/[0.03] object-contain ring-1 ring-brand-navy/10">
                        <form action="{{ route('admin.wholesale-products.images.destroy', [$product, $img]) }}" method="POST" onsubmit="return confirm('Remove this picture?');" class="absolute -right-2 -top-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Remove picture" class="flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-[10px] text-white shadow hover:bg-red-600 cursor-pointer">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-admin-layout>
