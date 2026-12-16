<?php

namespace App\Http\Controllers;

use App\Models\CustomizationOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomizationOptionController extends Controller
{
    public function index(): Response
    {
        $this->ensurePermission('products', 'view');
        $companyId = Auth::user()->company_id;
        $options = CustomizationOption::where('company_id', $companyId)->orderBy('id')->get();

        return Inertia::render('CustomizationOptions/Index', [
            'options' => $options,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensurePermission('products', 'create');
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'type' => 'required|in:screen_printing,embroidery,laser_engraving,uv_printing,embossing',
            'setup_cost' => 'required|numeric|min:0',
            'unit_cost' => 'required|numeric|min:0',
        ]);

        CustomizationOption::create([
            'company_id' => Auth::user()->company_id,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'setup_cost' => $validated['setup_cost'],
            'unit_cost' => $validated['unit_cost'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Customization branding option added successfully!');
    }

    public function update(Request $request, $id)
    {
        $this->ensurePermission('products', 'update');
        $companyId = Auth::user()->company_id;
        $option = CustomizationOption::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'type' => 'required|in:screen_printing,embroidery,laser_engraving,uv_printing,embossing',
            'setup_cost' => 'required|numeric|min:0',
            'unit_cost' => 'required|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $option->name = $validated['name'];
        $option->type = $validated['type'];
        $option->setup_cost = $validated['setup_cost'];
        $option->unit_cost = $validated['unit_cost'];
        if ($request->has('is_active')) {
            $option->is_active = $request->boolean('is_active');
        }
        $option->save();

        return back()->with('success', "Branding option '{$option->name}' updated successfully!");
    }

    public function destroy($id)
    {
        $this->ensurePermission('products', 'delete');
        $companyId = Auth::user()->company_id;
        $option = CustomizationOption::where('company_id', $companyId)->findOrFail($id);

        $inUse = DB::table('quotation_items')
            ->where('company_id', $companyId)
            ->where('customization_option_id', $id)
            ->exists();

        if ($inUse) {
            return back()->withErrors(['error' => "Cannot delete '{$option->name}' because it has been used in generated quotations. You can deactivate it instead."]);
        }

        $name = $option->name;
        $option->delete();

        return back()->with('success', "Branding option '{$name}' deleted successfully.");
    }
}
