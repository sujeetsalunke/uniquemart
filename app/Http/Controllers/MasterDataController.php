<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    /**
     * Map logical master keys to database table names.
     */
    protected array $tableMap = [
        // Pillar 1: Lead & Pipeline
        'sources' => 'masters_lead_sources',
        'statuses' => 'masters_lead_statuses',
        'lost_reasons' => 'masters_lost_reasons',
        'industries' => 'masters_industries',

        // Pillar 2: Product & Apparel
        'categories' => 'product_categories',
        'brands' => 'masters_brands',
        'fabrics' => 'masters_fabrics',
        'sizes' => 'masters_sizes',
        'colors' => 'masters_colors',
        'uoms' => 'masters_uoms',

        // Pillar 3: Branding & Customization
        'customization_options' => 'customization_options',
        'print_positions' => 'masters_print_positions',

        // Pillar 4: Production & Job-Work
        'production_stages' => 'masters_production_stages',
        'sample_statuses' => 'masters_sample_statuses',
        'vendors' => 'masters_vendors',

        // Pillar 5: Inventory & Packaging
        'warehouses' => 'masters_warehouses',
        'packaging_types' => 'masters_packaging_types',

        // Pillar 6: Finance & Banking
        'tax_slabs' => 'masters_tax_slabs',
        'payment_modes' => 'masters_payment_modes',
        'bank_accounts' => 'masters_bank_accounts',

        // Pillar 7: Logistics & Dispatch
        'dispatch_methods' => 'masters_dispatch_methods',
        'document_types' => 'masters_document_types',

        // Pillar 8: Communication & Legal
        'whatsapp_templates' => 'masters_whatsapp_templates',
        'email_templates' => 'masters_email_templates',
        'terms_presets' => 'masters_terms_presets',
    ];

    /**
     * Render the Unified Masters Hub with all 8 Pillars.
     */
    public function index(Request $request): Response
    {
        $this->ensurePermission('masters', 'view', 'Masters & Setup is restricted to authorized roles.');
        $companyId = Auth::user()->company_id;

        // Pillar 1: Lead & Pipeline
        $leadSources = DB::table('masters_lead_sources')->where('company_id', $companyId)->orderBy('id')->get();
        $leadStatuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $lostReasons = DB::table('masters_lost_reasons')->where('company_id', $companyId)->orderBy('id')->get();
        $industries = DB::table('masters_industries')->where('company_id', $companyId)->orderBy('sort_order')->get();

        // Pillar 2: Product & Apparel
        $categories = DB::table('product_categories')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $brands = DB::table('masters_brands')->where('company_id', $companyId)->orderBy('sort_order')->orderBy('name')->get();
        $fabrics = DB::table('masters_fabrics')->where('company_id', $companyId)->orderBy('id')->get();
        $sizes = DB::table('masters_sizes')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $colors = DB::table('masters_colors')->where('company_id', $companyId)->orderBy('id')->get();
        $uoms = DB::table('masters_uoms')->where('company_id', $companyId)->orderBy('id')->get();

        // Pillar 3: Branding & Customization
        $customizationOptions = DB::table('customization_options')->where('company_id', $companyId)->orderBy('id')->get();
        $printPositions = DB::table('masters_print_positions')->where('company_id', $companyId)->orderBy('sort_order')->get();

        // Pillar 4: Production & Job-Work
        $productionStages = DB::table('masters_production_stages')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $sampleStatuses = DB::table('masters_sample_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get();
        $vendors = DB::table('masters_vendors')->where('company_id', $companyId)->orderBy('id')->get();

        // Pillar 5: Inventory & Packaging
        $warehouses = DB::table('masters_warehouses')->where('company_id', $companyId)->orderBy('id')->get();
        $packagingTypes = DB::table('masters_packaging_types')->where('company_id', $companyId)->orderBy('id')->get();

        // Pillar 6: Finance & Banking
        $taxSlabs = DB::table('masters_tax_slabs')->where('company_id', $companyId)->orderBy('id')->get();
        $paymentModes = DB::table('masters_payment_modes')->where('company_id', $companyId)->orderBy('id')->get();
        $bankAccounts = DB::table('masters_bank_accounts')->where('company_id', $companyId)->orderBy('id')->get();

        // Pillar 7: Logistics & Dispatch
        $dispatchMethods = DB::table('masters_dispatch_methods')->where('company_id', $companyId)->orderBy('id')->get();
        $documentTypes = DB::table('masters_document_types')->where('company_id', $companyId)->orderBy('id')->get();

        // Pillar 8: Communication & Legal
        $whatsappTemplates = DB::table('masters_whatsapp_templates')->where('company_id', $companyId)->orderBy('id')->get();
        $emailTemplates = DB::table('masters_email_templates')->where('company_id', $companyId)->orderBy('id')->get();
        $termsPresets = DB::table('masters_terms_presets')->where('company_id', $companyId)->orderBy('id')->get();

        return Inertia::render('Masters/Index', [
            'masters' => [
                // Pillar 1
                'sources' => $leadSources,
                'statuses' => $leadStatuses,
                'lost_reasons' => $lostReasons,
                'industries' => $industries,

                // Pillar 2
                'categories' => $categories,
                'brands' => $brands,
                'fabrics' => $fabrics,
                'sizes' => $sizes,
                'colors' => $colors,
                'uoms' => $uoms,

                // Pillar 3
                'customization_options' => $customizationOptions,
                'print_positions' => $printPositions,

                // Pillar 4
                'production_stages' => $productionStages,
                'sample_statuses' => $sampleStatuses,
                'vendors' => $vendors,

                // Pillar 5
                'warehouses' => $warehouses,
                'packaging_types' => $packagingTypes,

                // Pillar 6
                'tax_slabs' => $taxSlabs,
                'payment_modes' => $paymentModes,
                'bank_accounts' => $bankAccounts,

                // Pillar 7
                'dispatch_methods' => $dispatchMethods,
                'document_types' => $documentTypes,

                // Pillar 8
                'whatsapp_templates' => $whatsappTemplates,
                'email_templates' => $emailTemplates,
                'terms_presets' => $termsPresets,
            ],
            // Backward compatibility props for legacy tabs
            'leadSources' => $leadSources,
            'leadStatuses' => $leadStatuses,
            'lostReasons' => $lostReasons,
            'paymentModes' => $paymentModes,
            'dispatchMethods' => $dispatchMethods,
            'documentTypes' => $documentTypes,
        ]);
    }

    /**
     * Store a new item in the specified master table.
     */
    public function storeItem(Request $request, string $type)
    {
        $this->ensurePermission('masters', 'create', 'Masters & Setup is restricted to authorized roles.');
        $table = $this->resolveTable($type);
        $companyId = Auth::user()->company_id;

        $validated = $this->validateItem($request, $type);
        $data = $this->prepareDataForSave($type, $validated, $companyId);

        $data['company_id'] = $companyId;
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::table($table)->insert($data);

        return back()->with('success', Str::headline($type) . ' created successfully.');
    }

    /**
     * Update an existing item in the specified master table.
     */
    public function updateItem(Request $request, string $type, $id)
    {
        $this->ensurePermission('masters', 'update', 'Masters & Setup is restricted to authorized roles.');
        $table = $this->resolveTable($type);
        $companyId = Auth::user()->company_id;

        $exists = DB::table($table)->where('id', $id)->where('company_id', $companyId)->exists();
        if (! $exists) {
            abort(404, 'Master record not found.');
        }

        $validated = $this->validateItem($request, $type, $id);
        $data = $this->prepareDataForSave($type, $validated, $companyId);

        $data['updated_at'] = now();

        DB::table($table)
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update($data);

        return back()->with('success', Str::headline($type) . ' updated successfully.');
    }

    /**
     * Delete an item safely, checking referential integrity.
     */
    public function destroyItem(string $type, $id)
    {
        $this->ensurePermission('masters', 'delete', 'Masters & Setup is restricted to authorized roles.');
        $table = $this->resolveTable($type);
        $companyId = Auth::user()->company_id;

        $exists = DB::table($table)->where('id', $id)->where('company_id', $companyId)->exists();
        if (! $exists) {
            abort(404, 'Master record not found.');
        }

        if ($this->hasReferentialConflict($type, $id, $companyId)) {
            return back()->with('error', 'Cannot delete this item as it is currently in use.');
        }

        DB::table($table)
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->delete();

        return back()->with('success', Str::headline($type) . ' deleted successfully.');
    }

    /**
     * Resolve logical master type to physical table name.
     */
    protected function resolveTable(string $type): string
    {
        if (!isset($this->tableMap[$type])) {
            abort(404, 'Unknown master type: ' . $type);
        }

        return $this->tableMap[$type];
    }

    /**
     * Context-aware validation rules per master type.
     */
    protected function validateItem(Request $request, string $type, $id = null): array
    {
        $companyId = Auth::user()->company_id;

        return match ($type) {
            'sources' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_lead_sources', 'name')->where('company_id', $companyId)->ignore($id)],
                'is_active' => 'boolean',
            ]),
            'statuses' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_lead_statuses', 'name')->where('company_id', $companyId)->ignore($id)],
                'sort_order' => 'required|integer|min:0',
                'is_won' => 'boolean',
                'is_lost' => 'boolean',
            ]),
            'lost_reasons' => $request->validate([
                'reason' => ['required', 'string', 'max:191', Rule::unique('masters_lost_reasons', 'reason')->where('company_id', $companyId)->ignore($id)],
                'is_active' => 'boolean',
            ]),
            'industries' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_industries', 'name')->where('company_id', $companyId)->ignore($id)],
                'icon' => 'nullable|string|max:64',
                'sort_order' => 'nullable|integer',
                'is_active' => 'boolean',
            ]),
            'brands' => $request->validate([
                'name' => ['required', 'string', 'max:100', Rule::unique('masters_brands', 'name')->where('company_id', $companyId)->ignore($id)],
                'sort_order' => 'nullable|integer|min:0',
                'is_active' => 'boolean',
            ]),
            'fabrics' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_fabrics', 'name')->where('company_id', $companyId)->ignore($id)],
                'gsm' => 'nullable|string|max:32',
                'composition' => 'nullable|string|max:191',
                'suitable_for' => 'nullable|string|max:191',
                'is_active' => 'boolean',
            ]),
            'sizes' => $request->validate([
                'category_type' => 'required|in:apparel_adult,apparel_kids,footwear,free_size,capacity,dimension',
                'code' => ['required', 'string', 'max:16', Rule::unique('masters_sizes', 'code')->where('company_id', $companyId)->where('category_type', $request->input('category_type'))->ignore($id)],
                'name' => 'required|string|max:64',
                'chest_size_inches' => 'nullable|numeric|min:0',
                'sort_order' => 'nullable|integer',
                'is_active' => 'boolean',
            ]),
            'colors' => $request->validate([
                'name' => ['required', 'string', 'max:64', Rule::unique('masters_colors', 'name')->where('company_id', $companyId)->ignore($id)],
                'hex_code' => ['required', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
                'is_active' => 'boolean',
            ]),
            'uoms' => $request->validate([
                'code' => ['required', 'string', 'max:16', Rule::unique('masters_uoms', 'code')->where('company_id', $companyId)->ignore($id)],
                'name' => 'required|string|max:64',
                'is_fractional' => 'boolean',
                'is_active' => 'boolean',
            ]),
            'print_positions' => $request->validate([
                'applicable_category' => 'required|in:apparel,drinkware,bags,stationery,all',
                'name' => 'required|string|max:128',
                'code' => ['required', 'string', 'max:32', Rule::unique('masters_print_positions', 'code')->where('company_id', $companyId)->ignore($id)],
                'max_print_width_cm' => 'nullable|numeric|min:0',
                'max_print_height_cm' => 'nullable|numeric|min:0',
                'sort_order' => 'nullable|integer',
                'is_active' => 'boolean',
            ]),
            'production_stages' => $request->validate([
                'stage_code' => ['required', 'string', 'max:32', Rule::unique('masters_production_stages', 'stage_code')->where('company_id', $companyId)->ignore($id)],
                'name' => 'required|string|max:128',
                'sort_order' => 'nullable|integer',
                'color_tag' => 'nullable|string|max:20',
                'is_mandatory' => 'boolean',
                'is_active' => 'boolean',
            ]),
            'sample_statuses' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_sample_statuses', 'name')->where('company_id', $companyId)->ignore($id)],
                'sort_order' => 'nullable|integer',
                'color_tag' => 'nullable|string|max:20',
                'is_active' => 'boolean',
            ]),
            'vendors' => $request->validate([
                'vendor_code' => ['required', 'string', 'max:32', Rule::unique('masters_vendors', 'vendor_code')->where('company_id', $companyId)->ignore($id)],
                'name' => 'required|string|max:191',
                'service_type' => 'required|in:screen_printing,embroidery,fabric_supplier,readymade_blanks,bag_manufacturing,packaging_supplier,laser_engraving,other',
                'contact_person' => 'nullable|string|max:128',
                'phone' => 'nullable|string|max:32',
                'email' => 'nullable|email|max:191',
                'gstin' => 'nullable|string|max:15',
                'city' => 'nullable|string|max:100',
                'address' => 'nullable|string',
                'payment_terms_days' => 'nullable|integer|min:0',
                'is_active' => 'boolean',
            ]),
            'warehouses' => $request->validate([
                'name' => 'required|string|max:128',
                'code' => ['required', 'string', 'max:32', Rule::unique('masters_warehouses', 'code')->where('company_id', $companyId)->ignore($id)],
                'city' => 'nullable|string|max:100',
                'address' => 'nullable|string',
                'is_default' => 'boolean',
                'is_active' => 'boolean',
            ]),
            'packaging_types' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_packaging_types', 'name')->where('company_id', $companyId)->ignore($id)],
                'cost_per_unit' => 'required|numeric|min:0',
                'is_active' => 'boolean',
            ]),
            'tax_slabs' => $request->validate([
                'hsn_code' => ['required', 'string', 'max:16', Rule::unique('masters_tax_slabs', 'hsn_code')->where('company_id', $companyId)->ignore($id)],
                'description' => 'required|string|max:191',
                'gst_rate' => 'required|numeric|min:0|max:100',
                'is_active' => 'boolean',
            ]),
            'payment_modes' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_payment_modes', 'name')->where('company_id', $companyId)->ignore($id)],
                'is_active' => 'boolean',
            ]),
            'bank_accounts' => $request->validate([
                'account_title' => 'required|string|max:128',
                'bank_name' => 'required|string|max:128',
                'account_holder_name' => 'required|string|max:191',
                'account_number' => ['required', 'string', 'max:64', Rule::unique('masters_bank_accounts', 'account_number')->where('company_id', $companyId)->ignore($id)],
                'ifsc_code' => 'required|string|max:32',
                'branch_name' => 'nullable|string|max:128',
                'upi_id' => 'nullable|string|max:128',
                'is_primary' => 'boolean',
                'is_active' => 'boolean',
            ]),
            'dispatch_methods' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_dispatch_methods', 'name')->where('company_id', $companyId)->ignore($id)],
                'tracking_url_template' => 'nullable|string|max:255',
                'contact_phone' => 'nullable|string|max:32',
                'is_active' => 'boolean',
            ]),
            'document_types' => $request->validate([
                'name' => ['required', 'string', 'max:128', Rule::unique('masters_document_types', 'name')->where('company_id', $companyId)->ignore($id)],
                'is_active' => 'boolean',
            ]),
            'whatsapp_templates' => $request->validate([
                'code' => ['required', 'string', 'max:64', Rule::unique('masters_whatsapp_templates', 'code')->where('company_id', $companyId)->ignore($id)],
                'title' => 'required|string|max:128',
                'meta_template_name' => ['nullable', 'string', 'max:128', 'regex:/^[a-z0-9_]+$/'],
                'meta_language' => ['nullable', 'string', 'max:16', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
                'meta_category' => ['nullable', 'string', Rule::in(['UTILITY', 'MARKETING', 'AUTHENTICATION'])],
                'meta_status' => ['nullable', 'string', Rule::in(['pending', 'approved', 'rejected'])],
                'template_body' => 'required|string',
                'available_variables' => 'nullable',
                'is_active' => 'boolean',
            ]),
            'email_templates' => $request->validate([
                'code' => ['required', 'string', 'max:64', Rule::unique('masters_email_templates', 'code')->where('company_id', $companyId)->ignore($id)],
                'name' => 'required|string|max:128',
                'category' => 'required|string|max:64',
                'subject' => 'required|string|max:255',
                'body_html' => 'required|string',
                'is_active' => 'boolean',
            ]),
            'terms_presets' => $request->validate([
                'title' => ['required', 'string', 'max:128', Rule::unique('masters_terms_presets', 'title')->where('company_id', $companyId)->ignore($id)],
                'terms_content' => 'required|string',
                'is_default' => 'boolean',
                'is_active' => 'boolean',
            ]),
            default => abort(400, 'Unsupported master validation.'),
        };
    }

    /**
     * Compute any derived fields before database persistence.
     */
    protected function prepareDataForSave(string $type, array $data, int $companyId): array
    {
        if (in_array($type, ['industries', 'brands'], true) && !isset($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        if ($type === 'tax_slabs') {
            $gst = (float) $data['gst_rate'];
            $data['cgst_rate'] = $gst / 2;
            $data['sgst_rate'] = $gst / 2;
            $data['igst_rate'] = $gst;
        }

        if ($type === 'whatsapp_templates' && array_key_exists('available_variables', $data)) {
            if (is_array($data['available_variables'])) {
                $data['available_variables'] = json_encode($data['available_variables']);
            } elseif (is_string($data['available_variables']) && trim($data['available_variables']) !== '') {
                $decoded = json_decode($data['available_variables'], true);
                $data['available_variables'] = is_array($decoded)
                    ? json_encode($decoded)
                    : json_encode(array_values(array_filter(array_map('trim', explode(',', $data['available_variables'])))));
            } else {
                $data['available_variables'] = null;
            }
        }

        // Prevent null values on NOT NULL integer/boolean columns
        if (array_key_exists('sort_order', $data) && $data['sort_order'] === null) {
            $data['sort_order'] = 0;
        }
        if (array_key_exists('payment_terms_days', $data) && $data['payment_terms_days'] === null) {
            $data['payment_terms_days'] = 0;
        }
        foreach (['is_won', 'is_lost', 'is_fractional', 'is_mandatory', 'is_default', 'is_primary'] as $boolCol) {
            if (array_key_exists($boolCol, $data) && $data[$boolCol] === null) {
                $data[$boolCol] = false;
            }
        }
        if (array_key_exists('is_active', $data) && $data['is_active'] === null) {
            $data['is_active'] = true;
        }

        // Handle primary/default toggles
        if (!empty($data['is_primary']) && $type === 'bank_accounts') {
            DB::table('masters_bank_accounts')->where('company_id', $companyId)->update(['is_primary' => false]);
        }
        if (!empty($data['is_default']) && in_array($type, ['warehouses', 'terms_presets'])) {
            $table = $this->tableMap[$type];
            DB::table($table)->where('company_id', $companyId)->update(['is_default' => false]);
        }

        return $data;
    }

    /**
     * Check if a master item has referential relationships before deletion.
     */
    protected function hasReferentialConflict(string $type, $id, int $companyId): bool
    {
        return match ($type) {
            'sources' => DB::table('leads')->where('company_id', $companyId)->where('source_id', $id)->exists(),
            'statuses' => DB::table('leads')->where('company_id', $companyId)->where('status_id', $id)->exists(),
            'lost_reasons' => DB::table('leads')->where('company_id', $companyId)->where('lost_reason_id', $id)->exists(),
            'categories' => DB::table('products')->where('company_id', $companyId)->where('category_id', $id)->exists(),
            'brands' => DB::table('products')->where('company_id', $companyId)->where('brand_id', $id)->exists(),
            'fabrics' => DB::table('products')->where('company_id', $companyId)->where('fabric_id', $id)->exists(),
            'payment_modes' => DB::table('order_payments')->where('company_id', $companyId)->where('payment_mode_id', $id)->exists(),
            'dispatch_methods' => DB::table('order_dispatches')->where('company_id', $companyId)->where('dispatch_method_id', $id)->exists(),
            'bank_accounts' => DB::table('quotations')->where('company_id', $companyId)->where('bank_account_id', $id)->exists(),
            default => false,
        };
    }

    // ==========================================
    // BACKWARD-COMPATIBLE LEGACY ROUTE METHODS
    // ==========================================
    public function storeSource(Request $request) { return $this->storeItem($request, 'sources'); }
    public function updateSource(Request $request, $id) { return $this->updateItem($request, 'sources', $id); }
    public function deleteSource($id) { return $this->destroyItem('sources', $id); }

    public function storeStatus(Request $request) { return $this->storeItem($request, 'statuses'); }
    public function updateStatus(Request $request, $id) { return $this->updateItem($request, 'statuses', $id); }
    public function deleteStatus($id) { return $this->destroyItem('statuses', $id); }

    public function storeLostReason(Request $request) { return $this->storeItem($request, 'lost_reasons'); }
    public function updateLostReason(Request $request, $id) { return $this->updateItem($request, 'lost_reasons', $id); }
    public function deleteLostReason($id) { return $this->destroyItem('lost_reasons', $id); }

    public function storePaymentMode(Request $request) { return $this->storeItem($request, 'payment_modes'); }
    public function updatePaymentMode(Request $request, $id) { return $this->updateItem($request, 'payment_modes', $id); }
    public function deletePaymentMode($id) { return $this->destroyItem('payment_modes', $id); }

    public function storeDispatchMethod(Request $request) { return $this->storeItem($request, 'dispatch_methods'); }
    public function updateDispatchMethod(Request $request, $id) { return $this->updateItem($request, 'dispatch_methods', $id); }
    public function deleteDispatchMethod($id) { return $this->destroyItem('dispatch_methods', $id); }

    public function storeDocumentType(Request $request) { return $this->storeItem($request, 'document_types'); }
    public function updateDocumentType(Request $request, $id) { return $this->updateItem($request, 'document_types', $id); }
    public function deleteDocumentType($id) { return $this->destroyItem('document_types', $id); }
}
