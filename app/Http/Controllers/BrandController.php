<?php

namespace App\Http\Controllers;

use App\Models\BrandAsset;
use App\Models\CompanyProfile;
use App\Services\ActivityLogger;
use App\Support\CodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'identity');
        if (! in_array($tab, ['identity', 'logo', 'colors', 'typography', 'guidelines', 'templates'], true)) {
            $tab = 'identity';
        }

        $profile = CompanyProfile::first();
        $assets = BrandAsset::with('uploader')->orderByDesc('created_at')->orderByDesc('id')->get();
        $canManage = in_array((string) ($request->user()?->role?->name ?? ''), ['super_admin', 'founder', 'admin'], true);

        return view('brand.index', [
            'activeTab' => $tab,
            'profile' => $profile,
            'assets' => $assets,
            'canManage' => $canManage,
        ]);
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki izin menambah aset brand.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'asset_type' => ['required', 'in:logo,color_palette,typography,guideline,template,graphic,other'],
            'value_text' => ['nullable', 'string', 'max:2000'],
            'version' => ['nullable', 'string', 'max:40'],
            'file' => ['nullable', 'file', 'mimes:svg,png,jpg,jpeg,webp,pdf,zip,woff2', 'max:10240'],
        ], [
            'name.required' => 'Nama aset brand wajib diisi.',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            CodeGenerator::assertSafeSvg($file);
            $storageDir = storage_path('brand_assets');
            File::ensureDirectoryExists($storageDir);
            $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
            $file->move($storageDir, $storedName);
            $filePath = 'storage/brand_assets/' . $storedName;
        }

        $asset = BrandAsset::create([
            'uploaded_by' => $request->user()->id,
            'name' => $validated['name'],
            'asset_type' => $validated['asset_type'],
            'file_path' => $filePath,
            'value_text' => $validated['value_text'] ?? null,
            'version' => $validated['version'] ?? '1.0',
            'is_current' => true,
        ]);

        ActivityLogger::log(
            $request->user()->id,
            'create_brand_asset',
            'brand_asset',
            $asset->id,
            "Menambahkan aset brand: {$asset->name}"
        );

        return back()->with('success', "Aset brand '{$asset->name}' berhasil disimpan.");
    }

    public function downloadAsset(BrandAsset $brandAsset): BinaryFileResponse
    {
        if (! $brandAsset->file_path) {
            abort(404, 'Aset ini tidak memiliki file lampiran.');
        }

        $storageRoot = realpath(storage_path('brand_assets'));
        $fullPath = realpath(base_path(ltrim((string) $brandAsset->file_path, '/\\')));

        if (! $storageRoot || ! $fullPath || ! str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) || ! is_file($fullPath)) {
            abort(404, 'File aset tidak tersedia di server.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) ?: 'bin';
        return response()->download($fullPath, 'brand-asset-' . $brandAsset->id . '.' . $ext, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateAsset(Request $request, BrandAsset $brandAsset): RedirectResponse
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki izin mengubah aset brand.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'asset_type' => ['required', 'in:logo,color_palette,typography,guideline,template,graphic,other'],
            'value_text' => ['nullable', 'string', 'max:2000'],
            'version' => ['nullable', 'string', 'max:40'],
        ]);

        $brandAsset->update($validated);
        ActivityLogger::log($request->user()->id, 'update_brand_asset', 'brand_asset', $brandAsset->id, "Memperbarui aset brand: {$brandAsset->name}");

        return back()->with('success', "Aset brand '{$brandAsset->name}' diperbarui.");
    }

    public function destroyAsset(Request $request, BrandAsset $brandAsset): RedirectResponse
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki izin menghapus aset brand.');
        }

        $storageRoot = realpath(storage_path('brand_assets'));
        $fullPath = $brandAsset->file_path ? realpath(base_path(ltrim((string) $brandAsset->file_path, '/\\'))) : null;
        $name = $brandAsset->name;
        $id = $brandAsset->id;

        $brandAsset->delete();

        if ($storageRoot && $fullPath && str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
            @unlink($fullPath);
        }

        ActivityLogger::log($request->user()->id, 'delete_brand_asset', 'brand_asset', $id, "Menghapus aset brand: {$name}");

        return back()->with('success', "Aset brand '{$name}' berhasil dihapus.");
    }
}
