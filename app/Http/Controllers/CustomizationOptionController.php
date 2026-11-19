<?php

namespace App\Http\Controllers;

use App\Models\CustomizationOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CustomizationOptionController extends Controller
{
    public function index(): Response
    {
        $companyId = Auth::user()->company_id;
        $options = CustomizationOption::where('company_id', $companyId)->get();

        return Inertia::render('CustomizationOptions/Index', [
            'options' => $options,
        ]);
    }

    public function store(Request $request)
    {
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
}
