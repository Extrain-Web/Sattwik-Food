<x-admin-layout title="Add Wholesale Product - Sattwik Foods Admin">
    <a href="{{ route('admin.wholesale-products.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 transition hover:text-brand-orange">
        <i class="fa-solid fa-arrow-left"></i> Back to Wholesale Products
    </a>
    <h1 class="mt-3 font-serif text-2xl font-bold">Add Wholesale Product</h1>
    <p class="mt-1 text-sm text-brand-navy/60">Only shown on the Wholesale page. Prices are visible to approved wholesalers only.</p>

    <form action="{{ route('admin.wholesale-products.store') }}" method="POST" enctype="multipart/form-data" class="mt-6">
        @csrf
        @include('admin.wholesale-products._form')
    </form>
</x-admin-layout>
