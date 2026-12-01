<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = DB::table('products');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%');
            });
        }

        if (in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $categories = DB::table('products')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $summary = [
            'total' => DB::table('products')->count(),
            'active' => DB::table('products')->where('status', 'active')->count(),
            'low_stock' => DB::table('products')->where('status', 'active')->where('stock', '<=', 5)->count(),
            'inventory_value' => (float) (DB::table('products')->selectRaw('COALESCE(SUM(price * stock), 0) AS total')->value('total') ?? 0),
        ];

        return view('products.index', [
            'products' => $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(12)->withQueryString(),
            'categories' => $categories,
            'summary' => $summary,
        ]);
    }


    public function inventory(Request $request): View
    {
        $query = DB::table('products');
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%');
            });
        }
        if ($request->input('stock') === 'low') {
            $query->where('status', 'active')->where('stock', '<=', 5);
        } elseif ($request->input('stock') === 'out') {
            $query->where('stock', 0);
        }

        return view('products.inventory', [
            'products' => $query->orderBy('stock')->orderBy('name')->paginate(15)->withQueryString(),
            'summary' => [
                'units' => (int) DB::table('products')->sum('stock'),
                'low_stock' => DB::table('products')->where('status', 'active')->where('stock', '<=', 5)->count(),
                'out_of_stock' => DB::table('products')->where('stock', 0)->count(),
                'value' => (float) (DB::table('products')->selectRaw('COALESCE(SUM(price * stock), 0) AS total')->value('total') ?? 0),
            ],
        ]);
    }

    public function updateStock(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:100000000'],
            'reason' => ['nullable', 'string', 'max:180'],
        ]);

        $product = DB::table('products')->where('id', $id)->first();
        abort_unless($product, 404);
        DB::table('products')->where('id', $id)->update(['stock' => $data['stock'], 'updated_at' => now()]);
        $reason = isset($data['reason']) && trim($data['reason']) !== '' ? ' Reason: '.trim($data['reason']) : '';
        ActivityAlerts::send('Stock updated for '.$product->name.': '.$product->stock.' → '.$data['stock'].'.'.$reason);

        return back()->with('success', 'Stock updated successfully.');
    }

    public function create(): View
    {
        return view('products.form', ['product' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request, true);
        unset($validated['image']);
        $validated['image_path'] = $request->file('image')->store('products', 'public');

        DB::table('products')->insert([...$validated, 'created_at' => now(), 'updated_at' => now()]);
        ActivityAlerts::send('Product created: '.$validated['name'].'.');

        return redirect()->route('products.index')->with('success', 'Product added.');
    }

    public function edit(int $id): View
    {
        return view('products.form', ['product' => DB::table('products')->find($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $product = DB::table('products')->find($id);
        abort_unless($product, 404);

        $validated = $this->validateProduct($request);
        unset($validated['image']);
        $newImagePath = null;
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('products', 'public');
            if (! $newImagePath || ! Storage::disk('public')->exists($newImagePath)) {
                throw new RuntimeException('The new product image could not be saved.');
            }
            $validated['image_path'] = $newImagePath;
        }

        try {
            DB::table('products')->where('id', $id)->update([...$validated, 'updated_at' => now()]);
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }
            throw $exception;
        }
        ActivityAlerts::send('Product updated: '.$validated['name'].'.');

        if ($newImagePath && $product->image_path) {
            $this->deleteReplacedProductImage((string) $product->image_path, $newImagePath, $id);
        }

        if ($request->expectsJson()) {
            $updatedProduct = DB::table('products')->find($id);

            return response()->json([
                'message' => 'Product updated.',
                'product' => [
                    'id' => (int) $updatedProduct->id,
                    'sku' => $updatedProduct->sku,
                    'name' => $updatedProduct->name,
                    'category' => $updatedProduct->category,
                    'description' => $updatedProduct->description,
                    'price' => (string) $updatedProduct->price,
                    'stock' => (int) $updatedProduct->stock,
                    'status' => $updatedProduct->status,
                    'image_url' => $updatedProduct->image_path ? asset('storage/'.$updatedProduct->image_path) : null,
                    'is_favourite' => false,
                ],
            ]);
        }

        return redirect()->route('products.index')->with('success', 'Product updated.');
    }

    private function deleteReplacedProductImage(string $oldImagePath, string $newImagePath, int $productId): void
    {
        $oldImagePath = str_replace('\\', '/', ltrim($oldImagePath, '/'));
        if ($oldImagePath === $newImagePath || ! str_starts_with($oldImagePath, 'products/') || str_contains($oldImagePath, '..')) {
            return;
        }

        $baseName = strtolower(pathinfo($oldImagePath, PATHINFO_FILENAME));
        if (in_array($baseName, ['default', 'no-image', 'no_image'], true) || str_contains($baseName, 'placeholder')) {
            return;
        }
        if (DB::table('products')->where('image_path', $oldImagePath)->where('id', '!=', $productId)->exists()) {
            return;
        }

        Storage::disk('public')->delete($oldImagePath);
    }

    public function destroy(int $id): RedirectResponse
    {
        $product = DB::table('products')->find($id);
        abort_unless($product, 404);

        if (DB::table('order_items')->where('product_id', $id)->exists()) {
            return back()->withErrors(['product' => 'This product has order history. Set it inactive instead.']);
        }
        DB::table('products')->where('id', $id)->delete();
        ActivityAlerts::send('Product deleted: '.$product->name.'.');

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        return back()->with('success', 'Product deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, bool $requiresImage = false): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'.($request->route('product') ? ','.$request->route('product') : '')],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
            'image' => [$requiresImage ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }
}
