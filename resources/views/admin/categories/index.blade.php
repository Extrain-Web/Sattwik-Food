<x-admin-layout title="Categories - Sattwik Foods Admin">
    <div x-data="{ 
            deleteModalOpen: false, 
            deleteFormAction: '', 
            categoryName: '',
            productCount: 0,
            childCount: 0,
            openDeleteModal(action, name, products, children) {
                this.deleteFormAction = action;
                this.categoryName = name;
                this.productCount = products;
                this.childCount = children;
                this.deleteModalOpen = true;
            }
        }" 
        @keydown.escape.window="deleteModalOpen = false"
    >
        <div class="flex items-center justify-between">
            <h1 class="font-serif text-2xl font-bold">All Categories</h1>
            <a href="{{ route('admin.categories.create') }}" class="rounded-lg bg-brand-orange px-4 py-2 text-sm font-semibold text-white hover:bg-brand-navy">
                <i class="fa-solid fa-plus mr-1"></i> New Category
            </a>
        </div>
        <p class="text-sm text-gray-500 mt-1">Manage product categories and subcategories.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Table -->
        <div class="mt-6 bg-white rounded-xl shadow-sm ring-1 ring-brand-navy/5 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <th class="px-4 py-3 text-left">Image</th>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Parent</th>
                        <th class="px-4 py-3 text-left">Order</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($categories as $category)
                        @php $depth = $category->depth; @endphp
                        <tr class="hover:bg-gray-50/50 transition-colors {{ $depth ? 'bg-gray-50/30' : '' }}">
                            <td class="px-4 {{ $depth ? 'py-2.5' : 'py-3' }}" style="padding-left: {{ 1 + $depth * 1.5 }}rem">
                                <img src="{{ image_url($category->image) }}" class="{{ $depth ? 'h-8 w-8 rounded-md' : 'h-10 w-10 rounded-lg' }} object-cover border border-gray-100" alt="{{ $category->name }}">
                            </td>
                            <td class="px-4 {{ $depth ? 'py-2.5' : 'py-3' }}">
                                <div class="flex items-center gap-1.5" style="padding-left: {{ max(0, $depth - 1) * 1.25 }}rem">
                                    @if ($depth)
                                        <i class="fa-solid fa-corner-down-right text-gray-300 text-xs"></i>
                                    @endif
                                    <p class="{{ $depth ? 'text-sm text-gray-700' : 'font-semibold text-brand-navy text-sm' }}">{{ $category->name }}</p>
                                </div>
                                @if ($category->children_count || $productCounts[$category->id])
                                    <p class="text-xs text-gray-400 mt-0.5" style="padding-left: {{ $depth ? max(0, $depth - 1) * 1.25 + 1.1 : 0 }}rem">
                                        @if ($category->children_count){{ $category->children_count }} {{ Str::plural('subcategory', $category->children_count) }}@endif
                                        @if ($category->children_count && $productCounts[$category->id]) · @endif
                                        @if ($productCounts[$category->id]){{ $productCounts[$category->id] }} {{ Str::plural('product', $productCounts[$category->id]) }}@endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs {{ $depth ? 'text-gray-400' : 'text-gray-500' }}">{{ $category->parent?->name ?? 'None (Root)' }}</td>
                            <td class="px-4 py-3 text-xs {{ $depth ? 'text-gray-400' : 'text-gray-500' }}">{{ $category->sort_order }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($category->is_active)
                                    <span class="inline-flex items-center rounded-full bg-green-50 text-green-700 px-2.5 py-0.5 text-xs font-medium border border-green-100">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-red-50 text-red-600 px-2.5 py-0.5 text-xs font-medium border border-red-100">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end items-center gap-3">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="text-brand-orange hover:text-brand-navy" title="Edit">
                                        <i class="fa-solid fa-pen-to-square {{ $depth ? 'text-sm' : '' }}"></i>
                                    </a>
                                    <button type="button" @click="openDeleteModal(@js(route('admin.categories.destroy', $category)), @js($category->name), {{ (int) $productCounts[$category->id] }}, {{ (int) $category->children_count }})" class="text-gray-400 hover:text-red-500" title="Delete">
                                        <i class="fa-solid fa-trash-can {{ $depth ? 'text-sm' : '' }}"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Alpine Delete Confirmation Modal -->
        <div x-show="deleteModalOpen" x-transition.opacity class="fixed inset-0 z-50 bg-brand-navy/60 backdrop-blur-sm"></div>
        <div x-show="deleteModalOpen" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-0">
             
            <div @click.away="deleteModalOpen = false" class="relative w-full max-w-sm overflow-hidden rounded-2xl bg-white text-left shadow-2xl ring-1 ring-black/5 sm:my-8">
                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fa-solid fa-triangle-exclamation text-lg text-red-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                            <h3 class="text-base font-semibold leading-6 text-gray-900">Delete Category</h3>
                            <div class="mt-2">
                                <template x-if="productCount > 0">
                                    <p class="text-sm text-gray-500"><span class="font-bold text-gray-900" x-text="categoryName"></span> cannot be deleted yet: it still has <span class="font-bold text-red-600" x-text="productCount + (productCount === 1 ? ' product' : ' products')"></span> (including its subcategories). Move them to another category or delete them first.</p>
                                </template>
                                <template x-if="productCount === 0">
                                    <p class="text-sm text-gray-500">Are you sure you want to delete <span class="font-bold text-gray-900" x-text="categoryName"></span>?
                                        <span x-show="childCount > 0">Its <span x-text="childCount"></span> direct <span x-text="childCount === 1 ? 'subcategory' : 'subcategories'"></span> will be kept and moved up to the top level.</span>
                                        This action cannot be undone.</p>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <form x-show="productCount === 0" :action="deleteFormAction" method="POST" class="w-full sm:w-auto">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex w-full justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 sm:ml-3 sm:w-auto transition-colors">Delete</button>
                    </form>
                    <button @click="deleteModalOpen = false" type="button" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
