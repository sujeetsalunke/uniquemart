<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWebsiteLeadRequest;
use App\Models\CustomizationOption;
use App\Models\LeadAttachment;
use App\Models\PrintPosition;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\LeadService;
use App\Services\EmailMarketingConsent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class WebsiteLeadController extends Controller
{
    public function __construct(protected LeadService $leadService) {}

    /**
     * WEB-018: POST /api/public/website-leads
     */
    public function store(StoreWebsiteLeadRequest $request): JsonResponse
    {
        $companyId = (int) config('services.website.default_company_id', 1);
        $validated = $request->validated();

        $websiteSourceId = DB::table('masters_lead_sources')
            ->where('company_id', $companyId)
            ->where('name', 'Website')
            ->value('id');

        if (! $websiteSourceId) {
            $websiteSourceId = DB::table('masters_lead_sources')->insertGetId([
                'company_id' => $companyId,
                'name' => 'Website',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $mappedItems = [];
        $estimatedValue = 0.0;

        foreach ($validated['items'] ?? [] as $rawItem) {
            $product = Product::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->find($rawItem['product_id']);

            if (! $product) {
                continue;
            }

            $qty = max((int) $rawItem['quantity'], (int) $product->moq);
            $unitPrice = (float) $product->selling_price;
            $specsParts = [];

            if (! empty($rawItem['variant_id'])) {
                $variant = ProductVariant::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('product_id', $product->id)
                    ->find($rawItem['variant_id']);
                if ($variant) {
                    $unitPrice += (float) $variant->price_modifier;
                    $label = trim(implode(' / ', array_filter([$variant->color, $variant->size, $variant->material])));
                    if ($label !== '') {
                        $specsParts[] = "Variant: {$label}";
                    }
                }
            }

            if (! empty($rawItem['customization_option_id'])) {
                $custom = CustomizationOption::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->find($rawItem['customization_option_id']);
                if ($custom) {
                    $specsParts[] = "Branding: {$custom->name}";
                    $estimatedValue += (float) $custom->setup_cost + ((float) $custom->unit_cost * $qty);
                }
            }

            if (! empty($rawItem['print_position_id'])) {
                $pos = PrintPosition::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->find($rawItem['print_position_id']);
                if ($pos) {
                    $specsParts[] = "Position: {$pos->name}";
                }
            }

            if (! empty($rawItem['branding_notes'])) {
                $specsParts[] = $rawItem['branding_notes'];
            }

            $estimatedValue += $unitPrice * $qty;

            $mappedItems[] = [
                'category_id' => $product->category_id,
                'item_name' => $product->name,
                'quantity' => $qty,
                'target_budget' => round($unitPrice, 2),
                'specifications' => implode(' | ', $specsParts) ?: null,
            ];
        }

        $lead = $this->leadService->createLead([
            'company_id' => $companyId,
            'source_id' => $websiteSourceId,
            'contact_name' => $validated['contact_name'],
            'phone' => $validated['phone'],
            'company_name' => $validated['company_name'],
            'email' => $validated['email'] ?? null,
            'city' => $validated['city'] ?? null,
            'industry' => ($validated['industry'] ?? null) ?: 'Others',
            'gst_number' => $validated['gst_number'] ?? null,
            'is_sample_request' => (bool) ($validated['is_sample_request'] ?? false),
            'requirement_description' => $validated['notes'] ?? null,
            'utm_source' => $validated['utm_source'] ?? null,
            'utm_medium' => $validated['utm_medium'] ?? null,
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'estimated_value' => round($estimatedValue, 2),
            'lead_priority' => ! empty($mappedItems) ? 'hot' : 'warm',
            'items' => $mappedItems,
        ]);

        if ($request->boolean('marketing_opt_in') && ! empty($validated['email'])) {
            try {
                app(EmailMarketingConsent::class)->requestWebsiteOptIn($companyId, $validated['email']);
            } catch (\Throwable) {
                // A preference confirmation failure must not discard the enquiry.
            }
        }

        if ($request->hasFile('logo_file') && $lead->owner_id) {
            $file = $request->file('logo_file');
            $path = $file->store("leads/{$lead->id}/attachments", 'public');

            LeadAttachment::create([
                'company_id' => $companyId,
                'lead_id' => $lead->id,
                'uploaded_by_id' => $lead->owner_id,
                'title' => 'Website Customer Logo',
                'file_path' => $path,
                'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'file_type' => mb_substr((string) $file->getClientOriginalExtension(), 0, 32),
                'file_size' => $file->getSize(),
            ]);
        }

        return response()->json([
            'lead_code' => $lead->lead_code,
            'message' => 'Your bulk quote request has been received. Our team will reach out within 2 hours.',
        ], 201);
    }
}
