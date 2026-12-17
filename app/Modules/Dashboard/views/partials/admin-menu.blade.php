<nav aria-label="Admin navigation" class="bg-white rounded shadow p-3 mb-6 flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('admin.dashboard') }}"
       class="px-3 py-1.5 rounded {{ request()->routeIs('admin.dashboard') ? 'bg-gray-900 text-white' : 'hover:bg-gray-100' }}">
        Dashboard
    </a>
    @if (Route::has('admin.reports.sales'))
        <a href="{{ route('admin.reports.sales') }}"
           class="px-3 py-1.5 rounded {{ request()->routeIs('admin.reports.sales') ? 'bg-gray-900 text-white' : 'hover:bg-gray-100' }}">
            Sales report
        </a>
    @endif
    @if (Route::has('admin.reports.export'))
        <a href="{{ route('admin.reports.export') }}"
           class="px-3 py-1.5 rounded hover:bg-gray-100">
            Export CSV
        </a>
    @endif
    @if (Route::has('admin.inventory.index'))
        <a href="{{ route('admin.inventory.index') }}"
           class="px-3 py-1.5 rounded {{ request()->routeIs('admin.inventory.*') ? 'bg-gray-900 text-white' : 'hover:bg-gray-100' }}">
            Inventory
        </a>
    @endif
    @if (Route::has('admin.products.index'))
        <a href="{{ route('admin.products.index') }}"
           class="px-3 py-1.5 rounded {{ request()->routeIs('admin.products.*') ? 'bg-gray-900 text-white' : 'hover:bg-gray-100' }}">
            Products
        </a>
    @endif
    @if (Route::has('admin.orders.index'))
        <a href="{{ route('admin.orders.index') }}"
           class="px-3 py-1.5 rounded {{ request()->routeIs('admin.orders.*') ? 'bg-gray-900 text-white' : 'hover:bg-gray-100' }}">
            Orders
        </a>
    @endif
    {{-- Other modules can add their admin links here via PR --}}
</nav>
