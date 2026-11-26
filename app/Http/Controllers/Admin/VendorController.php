<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VendorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VendorProfileRequest;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayout;
use App\Services\VendorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function __construct(private VendorService $vendors) {}

    public function index(Request $request): View
    {
        $status = VendorStatus::tryFrom($request->string('status')->toString());
        $search = trim($request->string('q')->toString());

        return view('admin.vendors.index', [
            'vendors' => Vendor::query()
                ->with('user')
                ->withCount('products')
                ->withSum('transactions as balance', 'amount')
                ->withSum(['orders as sales' => fn (Builder $order) => $order->where('status', 'delivered')], 'subtotal')
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'counts' => Vendor::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.vendors.create');
    }

    public function store(VendorProfileRequest $request): RedirectResponse
    {
        $user = User::query()->where('email', $request->input('owner_email'))->first();

        $problem = match (true) {
            $user === null => 'No account uses this email. Add the user first.',
            $user->isStaff() => 'Staff accounts cannot be sellers.',
            $user->vendor !== null => 'This account already has a store.',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['owner_email' => $problem]);
        }

        $vendor = Vendor::query()->create([...$request->details(), 'user_id' => $user->id, 'slug' => Vendor::uniqueSlug($request->validated('name'))]);
        $this->vendors->setStatus($vendor, VendorStatus::Approved);

        return redirect()->route('admin.vendors.show', $vendor)->with('status', "{$vendor->name} added.");
    }

    public function show(Vendor $vendor): View
    {
        return view('admin.vendors.show', [
            'vendor' => $vendor->load('user'),
            'orders' => $vendor->orders()->with('order')->latest('id')->limit(10)->get(),
            'transactions' => $vendor->transactions()->with('user')->latest('id')->paginate(15),
            'productCount' => $vendor->products()->count(),
            'sales' => (int) $vendor->orders()->where('status', 'delivered')->sum('subtotal'),
            'commission' => (int) $vendor->orders()->where('status', 'delivered')->sum('commission'),
        ]);
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('vendors')->ignore($vendor->id)],
            'status' => ['required', Rule::enum(VendorStatus::class)],
            'status_note' => ['nullable', 'string', 'max:500'],
            'commission_rate' => ['nullable', 'numeric', 'between:0,90'],
        ]);

        $vendor->forceFill(['name' => $data['name'], 'commission_rate' => $data['commission_rate'] ?? null])->save();
        $this->vendors->setStatus($vendor, VendorStatus::from($data['status']), $data['status_note'] ?? null);

        return back()->with('status', "{$vendor->name} saved.");
    }

    /** Correct a balance by hand, for example for a returned parcel fee. */
    public function adjust(Request $request, Vendor $vendor): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'between:-10000000,10000000', 'not_in:0'],
            'reason' => ['required', 'string', 'max:200'],
        ]);

        $vendor->transactions()->create(['type' => 'adjustment', 'amount' => $data['amount'], 'note' => $data['reason'], 'user_id' => $request->user()->id]);

        return back()->with('status', 'Balance adjusted.');
    }

    public function products(Request $request): View
    {
        $approval = in_array($request->query('approval'), ['pending', 'approved', 'rejected'], true) ? $request->query('approval') : 'pending';

        return view('admin.vendors.products', [
            'products' => Product::query()->whereNotNull('vendor_id')->where('approval', $approval)->with(['images', 'vendor', 'category'])->latest('id')->paginate(15)->withQueryString(),
            'approval' => $approval,
            'counts' => Product::query()->whereNotNull('vendor_id')->toBase()->selectRaw('approval, COUNT(*) as total')->groupBy('approval')->pluck('total', 'approval'),
        ]);
    }

    public function review(Request $request, Product $product): RedirectResponse
    {
        abort_if($product->vendor_id === null, 404);
        $data = $request->validate([
            'approval' => ['required', Rule::in(['approved', 'rejected'])],
            'approval_note' => ['nullable', 'required_if:approval,rejected', 'string', 'max:500'],
        ], ['approval_note.required_if' => 'Tell the seller what to change.']);

        $product->forceFill(['approval' => $data['approval'], 'approval_note' => $data['approval'] === 'rejected' ? $data['approval_note'] : null])->save();
        $this->vendors->notify($product->vendor, $data['approval'] === 'approved' ? "{$product->name} is live" : "{$product->name} needs changes", $data['approval'] === 'approved' ? 'Shoppers can buy it now.' : $data['approval_note']);

        return back()->with('status', $data['approval'] === 'approved' ? "{$product->name} approved." : "{$product->name} sent back.");
    }

    public function payouts(Request $request): View
    {
        $status = in_array($request->query('status'), ['pending', 'paid', 'rejected'], true) ? $request->query('status') : 'pending';

        return view('admin.vendors.payouts', [
            'payouts' => VendorPayout::query()->with(['vendor', 'processor'])->where('status', $status)->latest('id')->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => VendorPayout::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function closePayout(Request $request, VendorPayout $payout): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['paid', 'rejected'])],
            'reference' => ['nullable', 'required_if:decision,paid', 'string', 'max:100'],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:500'],
        ], ['reference.required_if' => 'Enter the transaction reference of the payment you sent.', 'note.required_if' => 'Tell the seller why.']);

        $this->vendors->closePayout($payout, $data['decision'] === 'paid', $request->user(), $data['reference'] ?? null, $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'paid' ? 'Payout marked as paid.' : 'Payout rejected.');
    }
}
