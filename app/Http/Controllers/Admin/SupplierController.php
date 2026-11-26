<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('admin.inventory.suppliers', ['suppliers' => Supplier::query()->withCount('purchaseOrders')->orderBy('name')->get(), 'editing' => new Supplier]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($this->validated($request));

        return redirect()->route('admin.suppliers.index')->with('status', "{$supplier->name} added.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.inventory.suppliers', ['suppliers' => Supplier::query()->withCount('purchaseOrders')->orderBy('name')->get(), 'editing' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        return redirect()->route('admin.suppliers.index')->with('status', "{$supplier->name} saved.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchaseOrders()->exists()) {
            return back()->withErrors(['supplier' => "{$supplier->name} has purchases. Switch it off instead."]);
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('status', "{$supplier->name} deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return [...$request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]), 'is_active' => $request->boolean('is_active')];
    }
}
