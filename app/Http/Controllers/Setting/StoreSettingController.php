<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Models\Wallet;
use App\Services\EscPosReceiptBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoreSettingController extends Controller
{
    public function index()
    {
        $setting = StoreSetting::current();
        $bankWallets = Wallet::whereIn('type', ['bank', 'ewallet'])
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('setting.store.index', compact('setting', 'bankWallets'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'store_name' => 'required|string|max:120',
            'store_address' => 'required|string|max:500',
            'store_phone' => 'nullable|string|max:50',
            'catalog_wa_number' => 'nullable|string|max:50',
            'catalog_wa_greeting' => 'nullable|string|max:255',
            'bank_transfer_note' => 'nullable|string|max:255',
            'qris_label' => 'nullable|string|max:120',
            'qris_wallet_id' => 'nullable|exists:wallets,id',
            'qris_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $setting = StoreSetting::current();
        $qrisImagePath = $setting->qris_image;

        if ($request->boolean('remove_qris_image') && $qrisImagePath) {
            Storage::disk('public')->delete($qrisImagePath);
            $qrisImagePath = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($qrisImagePath) {
                Storage::disk('public')->delete($qrisImagePath);
            }
            $qrisImagePath = $request->file('qris_image')->store('qris', 'public');
        }

        $catalogWaEnabled = $request->has('catalog_wa_form_present')
            ? $request->boolean('catalog_wa_enabled')
            : ($request->has('catalog_wa_enabled')
                ? $request->boolean('catalog_wa_enabled')
                : ($setting->catalog_wa_enabled ?? true));

        $setting->update([
            'store_name' => $request->store_name,
            'store_address' => $request->store_address,
            'store_phone' => $request->store_phone,
            'bank_transfer_note' => $request->bank_transfer_note,
            'show_customer_accounts' => $request->has('show_customer_accounts'),
            'catalog_wa_enabled' => $catalogWaEnabled,
            'catalog_wa_number' => $request->filled('catalog_wa_number') ? trim((string) $request->catalog_wa_number) : null,
            'catalog_wa_greeting' => $request->filled('catalog_wa_greeting') ? trim((string) $request->catalog_wa_greeting) : null,
            'qris_image' => $qrisImagePath,
            'qris_label' => $request->qris_label,
            'qris_wallet_id' => $request->filled('qris_wallet_id') ? (int) $request->qris_wallet_id : null,
        ]);

        return back()->with('success', 'Profil toko, QRIS & pengaturan rekening transfer berhasil diperbarui.');
    }

    public function updateThermal(Request $request)
    {
        $request->validate([
            'thermal_print_mode' => 'required|in:browser_serial,browser_usb,windows_share,rawbt_android',
            'thermal_paper_width' => 'required|in:58,80',
            'thermal_printer_target' => 'nullable|string|max:160',
            'thermal_baud_rate' => 'required|integer|in:9600,19200,38400,115200',
            'thermal_footer_note' => 'nullable|string|max:255',
        ]);

        $setting = StoreSetting::current();
        $setting->update([
            'thermal_enabled' => $request->has('thermal_enabled'),
            'thermal_print_mode' => $request->thermal_print_mode,
            'thermal_paper_width' => (int) $request->thermal_paper_width,
            'thermal_printer_target' => $request->thermal_printer_target,
            'thermal_baud_rate' => (int) $request->thermal_baud_rate,
            'thermal_auto_print' => $request->has('thermal_auto_print'),
            'thermal_open_drawer' => $request->has('thermal_open_drawer'),
            'thermal_footer_note' => $request->thermal_footer_note,
        ]);

        return back()->with('success', 'Pengaturan printer thermal & laci uang berhasil disimpan.');
    }

    public function testThermal(Request $request, EscPosReceiptBuilder $builder)
    {
        $setting = StoreSetting::current();
        $kickDrawer = $request->boolean('open_drawer', true);
        $payload = $builder->buildTestPrint($setting, $kickDrawer);

        if ($setting->thermal_print_mode === 'windows_share') {
            $result = $builder->sendToWindowsShare($payload['raw'], $setting->thermal_printer_target);

            return response()->json([
                'status' => $result['ok'] ? 'success' : 'error',
                'server_printed' => $result['ok'],
                'mode' => $setting->thermal_print_mode,
                'message' => $result['message'],
                'preview' => $payload['preview'],
                'raw_base64' => base64_encode($payload['raw']),
            ], $result['ok'] ? 200 : 422);
        }

        return response()->json([
            'status' => 'success',
            'server_printed' => false,
            'mode' => $setting->thermal_print_mode,
            'paper_width' => $setting->thermal_paper_width,
            'baud_rate' => $setting->thermal_baud_rate,
            'columns' => $payload['columns'],
            'preview' => $payload['preview'],
            'raw_base64' => base64_encode($payload['raw']),
        ]);
    }
}
