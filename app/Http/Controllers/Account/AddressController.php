<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\User;
use App\Support\Districts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.addresses', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function create(): View
    {
        return view('account.address-form', ['address' => new Address]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, $request->user()->addresses()->make());

        return redirect()->route('account.addresses.index')->with('status', 'Address saved.');
    }

    public function edit(Request $request, Address $address): View
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        return view('account.address-form', ['address' => $address]);
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $this->save($request, $address);

        return redirect()->route('account.addresses.index')->with('status', 'Address saved.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();

        return back()->with('status', 'Address deleted.');
    }

    private function save(Request $request, Address $address): void
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'district' => ['required', Rule::in(Districts::ALL)],
            'area' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
        ], ['phone.regex' => 'Enter an 11-digit Bangladeshi mobile number, like 01712345678.']);

        /** @var User $user */
        $user = $request->user();
        $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

        if ($isDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address->fill([...$data, 'is_default' => $isDefault])->save();
    }
}
