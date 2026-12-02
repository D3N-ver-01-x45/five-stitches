<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShopSettingsRequest;
use App\Support\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** "Shop settings" — admin (owner) only. */
class ShopSettingsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', [
            'values' => collect(ShopSettings::KEYS)->keys()->mapWithKeys(fn ($key) => [$key => ShopSettings::get($key)])->all(),
            'qrUrl' => ShopSettings::gcashQrUrl(),
            'hasUploadedQr' => ShopSettings::uploadedGcashQr() !== null,
            'videoUrl' => is_file(public_path(ShopSettings::HOME_VIDEO)) ? asset(ShopSettings::HOME_VIDEO) : null,
        ]);
    }

    public function update(ShopSettingsRequest $request): RedirectResponse
    {
        $values = $request->safe()->only(['shop_address', 'shop_contact', 'gcash_name', 'gcash_number', 'gcash_payment_link']);

        if ($request->has('show_home_video')) {
            $values['show_home_video'] = $request->boolean('show_home_video') ? '1' : '0';
        }

        $oldQr = ShopSettings::uploadedGcashQr();

        if ($request->hasFile('gcash_qr')) {
            $values['gcash_qr'] = $request->file('gcash_qr')->storeAs(
                'settings', 'gcash-qr-'.Str::lower(Str::random(8)).'.'.$request->file('gcash_qr')->extension(), 'public'
            );
        } elseif ($request->boolean('remove_gcash_qr')) {
            $values['gcash_qr'] = null;
        }

        if (array_key_exists('gcash_qr', $values) && $oldQr) {
            Storage::disk('public')->delete($oldQr);
        }

        ShopSettings::save($values);

        Log::info('Shop settings changed', ['keys' => array_keys($values), 'by' => $request->user()->id]);

        return redirect()->route('admin.settings.edit')->with('status', 'Shop settings saved.');
    }
}
