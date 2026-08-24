<?php

namespace App\Http\Controllers;

use App\Http\Requests\Package\StorePackageRequest;
use App\Http\Requests\Package\UpdatePackageRequest;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    /**
     * Display a listing of the barber's packages.
     */
    public function index(Request $request): View
    {
        $packages = $request->user()
            ->packages()
            ->with('services')
            ->orderBy('name')
            ->get();

        return view('packages.index', compact('packages'));
    }

    /**
     * Show the form for creating a new package.
     */
    public function create(Request $request): View
    {
        $services = $request->user()
            ->services()
            ->active()
            ->orderBy('name')
            ->get();

        return view('packages.create', compact('services'));
    }

    /**
     * Store a newly created package in storage.
     */
    public function store(StorePackageRequest $request): RedirectResponse
    {
        $package = $request->user()->packages()->create($request->packageData());

        if (!empty($request->selectedServiceIds())) {
            $package->services()->sync($request->selectedServiceIds());
        }

        return redirect()
            ->route('packages.index')
            ->with('status', 'تمت إضافة الباقة بنجاح');
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(Request $request, Package $package): View
    {
        $this->authorize('update', $package);

        $services = $request->user()
            ->services()
            ->orderBy('name')
            ->get();

        $package->load('services');

        return view('packages.edit', compact('package', 'services'));
    }

    /**
     * Update the specified package in storage.
     */
    public function update(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $this->authorize('update', $package);

        $package->update($request->packageData());
        $package->services()->sync($request->selectedServiceIds());

        return redirect()
            ->route('packages.index')
            ->with('status', 'تم تحديث بيانات الباقة بنجاح');
    }

    /**
     * Remove the specified package from storage.
     */
    public function destroy(Package $package): RedirectResponse
    {
        $this->authorize('delete', $package);

        $package->delete();

        return redirect()
            ->route('packages.index')
            ->with('status', 'تم حذف الباقة بنجاح');
    }
}
