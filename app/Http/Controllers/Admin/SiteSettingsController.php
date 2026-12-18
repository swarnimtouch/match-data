<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    /**
     * Show the site settings form.
     */
    public function edit(): View
    {
        return view('admin.settings', [
            'setting' => SiteSetting::current(),
        ]);
    }

    /**
     * Update project title and favicon icon.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_title' => ['required', 'string', 'min:2', 'max:150'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg,svg,webp', 'max:2048'],
        ]);

        $setting = SiteSetting::query()->first() ?? new SiteSetting();
        $setting->project_title = trim($validated['project_title']);

        if ($request->hasFile('favicon')) {
            $file = $request->file('favicon');
            $ext = strtolower((string) $file->getClientOriginalExtension());

            if ($ext === 'svg') {
                $svgContent = (string) file_get_contents($file->getRealPath());
                if (preg_match('/<script\b|on\w+\s*=|javascript:/i', $svgContent)) {
                    return back()
                        ->withInput()
                        ->withErrors(['favicon' => 'Uploaded SVG contains disallowed scripts.']);
                }
            }

            $uploadDir = public_path('uploads');
            File::ensureDirectoryExists($uploadDir);

            if ($setting->favicon_path && File::exists(public_path($setting->favicon_path))) {
                File::delete(public_path($setting->favicon_path));
            }

            $fileName = 'favicon_' . time() . '.' . $ext;
            $file->move($uploadDir, $fileName);
            $setting->favicon_path = 'uploads/' . $fileName;
        }

        $setting->save();
        SiteSetting::clearCache();

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Site settings updated successfully.');
    }
}
