<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VendorProfileRequest;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Services\VendorService;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __construct(private VendorService $vendors) {}

    public function dashboard(): View
    {
        $vendor = $this->vendor();
        $days = collect(range(29, 0))->map(fn (int $ago): Carbon => today()->subDays($ago));
        $recent = $vendor->orders()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])->where('created_at', '>=', today()->subDays(29))->get(['id', 'subtotal', 'created_at'])->groupBy(fn (VendorOrder $order): string => $order->created_at->toDateString());

        return view('seller.dashboard', [
            'vendor' => $vendor,
            'available' => $vendor->availableBalance(),
            'upcoming' => $vendor->upcomingEarnings(),
            'toShip' => $vendor->orders()->whereIn('status', [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing])->count(),
            'productCount' => $vendor->products()->count(),
            'pendingProducts' => $vendor->products()->where('approval', '!=', 'approved')->count(),
            'dayLabels' => $days->map(fn (Carbon $day): string => $day->format('j M')),
            'dayRevenue' => $days->map(fn (Carbon $day): int => (int) $recent->get($day->toDateString(), collect())->sum('subtotal')),
            'dayOrders' => $days->map(fn (Carbon $day): int => $recent->get($day->toDateString(), collect())->count()),
            'orders' => $vendor->orders()->with('order')->latest('id')->limit(6)->get(),
        ]);
    }

    public function orders(Request $request): View
    {
        $status = OrderStatus::tryFrom($request->string('status')->toString());

        return view('seller.orders', [
            'orders' => $this->vendor()->orders()->with(['order', 'items'])->when($status, fn (Builder $query) => $query->where('status', $status))->latest('id')->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => VendorOrder::query()->toBase()->where('vendor_id', $this->vendor()->id)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function order(VendorOrder $vendorOrder): View
    {
        abort_unless($vendorOrder->vendor_id === $this->vendor()->id, 404);

        return view('seller.order', ['vendorOrder' => $vendorOrder->load(['items', 'order'])]);
    }

    public function updateOrder(Request $request, VendorOrder $vendorOrder): RedirectResponse
    {
        abort_unless($vendorOrder->vendor_id === $this->vendor()->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in([OrderStatus::Processing->value, OrderStatus::Shipped->value])],
            'courier' => ['nullable', 'string', 'max:60'],
            'tracking_number' => ['nullable', 'string', 'max:60'],
        ]);
        $this->vendors->updateByVendor($vendorOrder, OrderStatus::from($data['status']), $data['courier'] ?? null, $data['tracking_number'] ?? null);

        return back()->with('status', $data['status'] === 'shipped' ? 'Marked as shipped.' : 'Marked as being prepared.');
    }

    public function earnings(): View
    {
        $vendor = $this->vendor();

        return view('seller.earnings', [
            'vendor' => $vendor,
            'balance' => $vendor->balance(),
            'available' => $vendor->availableBalance(),
            'upcoming' => $vendor->upcomingEarnings(),
            'minimum' => (int) setting('min_payout'),
            'payouts' => $vendor->payouts()->latest('id')->limit(10)->get(),
            'transactions' => $vendor->transactions()->latest('id')->paginate(20),
        ]);
    }

    public function requestPayout(Request $request): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:100000000']]);
        $this->vendors->requestPayout($this->vendor(), $data['amount']);

        return back()->with('status', 'Payout requested. We will let you know when it is sent.');
    }

    public function reviews(): View
    {
        return view('seller.reviews', ['reviews' => $this->vendor()->reviews()->where('is_approved', true)->with(['product.images', 'user'])->latest('reviews.id')->paginate(15)]);
    }

    public function editStore(): View
    {
        return view('seller.store', ['vendor' => $this->vendor()]);
    }

    public function updateStore(VendorProfileRequest $request): RedirectResponse
    {
        $vendor = $this->vendor();
        $vendor->fill($request->details());

        if ($vendor->isDirty('name')) {
            $vendor->slug = Vendor::uniqueSlug($vendor->name, $vendor->id);
        }

        foreach (['logo' => 400, 'banner' => 1920] as $field => $width) {
            if ($request->hasFile($field)) {
                Media::delete($vendor->{$field});
                $vendor->{$field} = Media::store($request->file($field), 'vendors', $width);
            }
        }

        $vendor->save();

        return redirect()->route('vendor.store.edit')->with('status', 'Store saved.');
    }

    private function vendor(): Vendor
    {
        return Auth::user()->vendor;
    }
}
