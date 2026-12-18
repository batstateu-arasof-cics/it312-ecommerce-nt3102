<div class="p-6 max-w-6xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Stock History — {{ $product->name }}</h1>
            <p class="text-sm text-gray-500">Current Stock: <span class="font-semibold text-gray-800">{{ $product->stock }}</span></p>
        </div>
        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.inventory.index') ? route('admin.inventory.index') : url()->previous() }}" class="px-4 py-2 text-sm bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
            Back to Inventory
        </a>
    </div>

    <section class="bg-white rounded shadow overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="border-b bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Reason</th>
                    <th class="px-4 py-3">Change</th>
                    <th class="px-4 py-3">Order ID</th>
                    <th class="px-4 py-3">Admin name</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr class="border-b last:border-b-0">
                        <td class="px-4 py-3 text-gray-700">
                            {{ $movement->created_at?->format('Y-m-d H:i') ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $movement->reason ?? '-' }}
                        </td>
                        <td class="px-4 py-3 font-semibold">
                            @if ((int) $movement->change > 0)
                                <span class="text-green-600">+{{ $movement->change }}</span>
                            @elseif ((int) $movement->change < 0)
                                <span class="text-red-600">{{ $movement->change }}</span>
                            @else
                                <span class="text-gray-600">0</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $movement->order_id ? '#' . $movement->order_id : '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $movement->user?->name ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                            No stock movements recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>