<aside class="w-full md:w-48 shrink-0">
    <h2 class="font-semibold mb-2">Categories</h2>
    <ul class="space-y-1 text-sm">
        <li>
            <a href="{{ route('catalog.index') }}"
               class="block py-1 hover:underline {{ empty($activeCategory) ? 'font-semibold text-gray-900' : 'text-gray-600' }}">
                All products
            </a>
        </li>
        @foreach ($categories as $category)
            <li>
                <a href="{{ route('catalog.category', $category) }}"
                   class="block py-1 hover:underline {{ isset($activeCategory) && $activeCategory->id === $category->id ? 'font-semibold text-gray-900' : 'text-gray-600' }}">
                    {{ $category->name }}
                </a>
            </li>
        @endforeach
    </ul>
</aside>
