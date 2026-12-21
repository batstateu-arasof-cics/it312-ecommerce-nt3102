<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Contracts\CartServiceInterface;
use App\Contracts\CatalogServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartServiceInterface $cart) {}

    public function index(Request $request)
    {
        $items = $this->cart->getItems($request->user()->id);
        $subtotal = $this->cart->getSubtotal($request->user()->id);

        return view('cart::index', compact('items', 'subtotal'));
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);

        // TODO (Cart team): reject the request when the total quantity in the cart would exceed stock.
        // Use CatalogServiceInterface::isAvailable($product->id, $newQuantity).

        $item = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);
        $item->quantity = ($item->quantity ?? 0) + $data['quantity'];
        $item->save();

        return redirect()->route('cart.index')->with('success', $product->name.' added to cart.');
    }

    public function update(Request $request, CartItem $item, CatalogServiceInterface $catalog)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);

        if (! $catalog->isAvailable($item->product_id, $data['quantity'])) {
            return back()->withErrors(['quantity' => 'The requested quantity is not currently in stock.'])->withInput();
        }

        $item->update(['quantity' => $data['quantity']]);

        return redirect()->route('cart.index')->with('success', 'Cart quantity updated.');
    }

    public function remove(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->delete();

        return redirect()->route('cart.index')->with('success', 'Item removed from cart.');
    }
}
