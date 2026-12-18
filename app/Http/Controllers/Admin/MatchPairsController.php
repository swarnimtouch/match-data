<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MatchItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MatchPairsController extends Controller
{
    /**
     * Display the match pairs management page (min 3 visible, max 6 total).
     */
    public function index(): View
    {
        $items = MatchItem::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.pairs', [
            'items' => $items,
            'minItems' => MatchItem::MIN_ITEMS,
            'maxItems' => MatchItem::MAX_ITEMS,
            'activeCount' => $items->where('is_active', true)->count(),
        ]);
    }

    /**
     * Store a new match pair (enforcing max 6 items limit).
     */
    public function store(Request $request): RedirectResponse
    {
        if (MatchItem::query()->count() >= MatchItem::MAX_ITEMS) {
            return redirect()
                ->route('admin.pairs.index')
                ->withErrors(['pair_limit' => 'Maximum ' . MatchItem::MAX_ITEMS . ' match pairs are allowed. Please delete or edit an existing pair.']);
        }

        $validated = $request->validate([
            'product_name' => ['required', 'string', 'min:2', 'max:120'],
            'usp_text' => ['required', 'string', 'min:2', 'max:300'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);

        $productName = trim($validated['product_name']);
        $logoPath = $this->storeUploadedLogo($request->file('logo'), $productName);
        $nextOrder = (int) (MatchItem::query()->max('sort_order') ?? 0) + 1;

        $activeCount = MatchItem::query()->where('is_active', true)->count();
        $isActive = $activeCount < MatchItem::MIN_ITEMS
            ? true
            : $request->boolean('is_active', true);

        $item = MatchItem::create([
            'product_name' => $productName,
            'logo_path' => $logoPath,
            'usp_text' => trim($validated['usp_text']),
            'is_active' => $isActive,
            'sort_order' => $nextOrder,
        ]);

        MatchItem::clearCache();

        return redirect()
            ->route('admin.pairs.index')
            ->with('success', "{$item->product_name} added successfully.");
    }

    /**
     * Update a match pair's brand name, USP text, and/or brand logo.
     */
    public function update(Request $request, MatchItem $matchItem): RedirectResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'min:2', 'max:120'],
            'usp_text' => ['required', 'string', 'min:2', 'max:300'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);

        $matchItem->product_name = trim($validated['product_name']);
        $matchItem->usp_text = trim($validated['usp_text']);

        if ($request->hasFile('logo')) {
            $oldPath = $matchItem->logo_path;
            $matchItem->logo_path = $this->storeUploadedLogo($request->file('logo'), $matchItem->product_name);
            $this->deleteCustomLogo($oldPath);
        }

        $matchItem->save();
        MatchItem::clearCache();

        return redirect()
            ->route('admin.pairs.index')
            ->with('success', "{$matchItem->product_name} updated successfully.");
    }

    /**
     * Toggle a match pair's website visibility (on/off), keeping at least 3 visible.
     */
    public function toggleVisibility(MatchItem $matchItem): RedirectResponse
    {
        if ($matchItem->is_active && MatchItem::query()->where('is_active', true)->count() <= MatchItem::MIN_ITEMS) {
            return redirect()
                ->route('admin.pairs.index')
                ->withErrors(['pair_guard' => 'At least ' . MatchItem::MIN_ITEMS . ' match pairs must remain visible on the website.']);
        }

        $matchItem->is_active = ! (bool) $matchItem->is_active;
        $matchItem->save();
        MatchItem::clearCache();

        $state = $matchItem->is_active ? 'visible in the game' : 'hidden from the game';

        return redirect()
            ->route('admin.pairs.index')
            ->with('success', "{$matchItem->product_name} is now {$state}.");
    }

    /**
     * Delete a match pair while enforcing minimum 3 total and 3 visible pairs.
     */
    public function destroy(MatchItem $matchItem): RedirectResponse
    {
        if (MatchItem::query()->count() <= MatchItem::MIN_ITEMS) {
            return redirect()
                ->route('admin.pairs.index')
                ->withErrors(['pair_guard' => 'At least ' . MatchItem::MIN_ITEMS . ' match pairs must remain and cannot be deleted.']);
        }

        if ($matchItem->is_active && MatchItem::query()->where('is_active', true)->count() <= MatchItem::MIN_ITEMS) {
            return redirect()
                ->route('admin.pairs.index')
                ->withErrors(['pair_guard' => 'At least ' . MatchItem::MIN_ITEMS . ' visible match pairs must remain. Turn another pair On before deleting this one.']);
        }

        $name = $matchItem->product_name;
        $oldPath = $matchItem->logo_path;

        $matchItem->delete();
        $this->deleteCustomLogo($oldPath);
        MatchItem::clearCache();

        return redirect()
            ->route('admin.pairs.index')
            ->with('success', "{$name} deleted successfully.");
    }

    /**
     * Store uploaded brand logo inside public/images/brands/custom.
     */
    private function storeUploadedLogo(UploadedFile $file, string $productName): string
    {
        $dir = public_path('images/brands/custom');
        File::ensureDirectoryExists($dir);

        $slug = Str::slug($productName) ?: 'brand';
        $slug = Str::limit($slug, 60, '');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $fileName = $slug . '_' . time() . '_' . Str::lower(Str::random(4)) . '.' . $extension;

        $file->move($dir, $fileName);

        return 'images/brands/custom/' . $fileName;
    }

    /**
     * Delete custom uploaded logo file while preserving bundled default starter logos.
     */
    private function deleteCustomLogo(?string $relativePath): void
    {
        if (! $relativePath || MatchItem::isDefaultAssetPath($relativePath)) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
