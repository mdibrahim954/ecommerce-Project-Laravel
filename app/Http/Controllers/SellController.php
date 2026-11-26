<?php

namespace App\Http\Controllers;

use App\Enums\VendorStatus;
use App\Http\Requests\VendorProfileRequest;
use App\Models\Vendor;
use App\Services\VendorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellController extends Controller
{
    public function __construct(private VendorService $vendors) {}

    public function create(Request $request): View|RedirectResponse
    {
        abort_unless($this->vendors->isEnabled(), 404);
        $vendor = $request->user()?->vendor;

        if ($vendor?->isApproved()) {
            return redirect()->route('vendor.dashboard');
        }

        return view('shop.sell', ['vendor' => $vendor]);
    }

    public function store(VendorProfileRequest $request): RedirectResponse
    {
        abort_unless($this->vendors->isEnabled(), 404);
        $user = $request->user();
        abort_if($user->isStaff(), 403, 'Staff accounts cannot be sellers.');
        abort_if($user->vendor !== null, 403);

        $vendor = Vendor::query()->create([...$request->details(), 'user_id' => $user->id, 'slug' => Vendor::uniqueSlug($request->validated('name'))]);

        if (setting('vendor_auto_approve') === '1') {
            $this->vendors->setStatus($vendor, VendorStatus::Approved);

            return redirect()->route('vendor.dashboard')->with('status', 'Your store is open.');
        }

        return redirect()->route('sell')->with('status', 'Application sent. We will email you once it is reviewed.');
    }
}
