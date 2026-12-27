<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Models\MarketingCampaign;
use App\Models\MarketingSegment;
use App\Models\WhatsappTemplate;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MarketingCampaignController extends Controller
{
    public function __construct(protected CampaignService $campaignService) {}

    public function index(): Response
    {
        $this->ensurePermission('marketing', 'view', 'Marketing Campaigns access is restricted.');
        $companyId = Auth::user()->company_id;

        $campaigns = MarketingCampaign::with('segment:id,name')
            ->where('company_id', $companyId)
            ->latest()
            ->get();

        $segments = MarketingSegment::where('company_id', $companyId)->latest()->get();
        $emailTemplates = EmailTemplate::where('company_id', $companyId)->where('is_active', true)->get(['id', 'name', 'subject', 'body_html']);
        $whatsappTemplates = WhatsappTemplate::where('company_id', $companyId)->where('is_active', true)->get(['id', 'title', 'code', 'meta_template_name', 'meta_language', 'meta_category', 'meta_status', 'template_body']);
        $publishedCampaign = app(\App\Services\EmailCenterTemplateService::class)->published((int) $companyId, 'marketing_campaign');

        $industries = DB::table('masters_industries')->where('company_id', $companyId)->where('is_active', true)->pluck('name');
        $statuses = DB::table('masters_lead_statuses')->where('company_id', $companyId)->orderBy('sort_order')->get(['id', 'name']);

        return Inertia::render('Marketing/Campaigns/Index', [
            'campaigns' => $campaigns,
            'segments' => $segments,
            'emailTemplates' => $emailTemplates,
            'whatsappTemplates' => $whatsappTemplates,
            'centerTemplate' => $publishedCampaign?->only(['subject', 'body_html']),
            'industries' => $industries,
            'statuses' => $statuses,
        ]);
    }

    public function previewAudience(Request $request): JsonResponse
    {
        $this->ensurePermission('marketing', 'create');
        $validated = $request->validate([
            'target_type' => 'required|in:leads,customers',
            'channel' => 'required|in:email,whatsapp',
            'filters' => 'nullable|array',
        ]);

        return response()->json(
            $this->campaignService->previewAudience(
                (int) Auth::user()->company_id,
                $validated['target_type'],
                $validated['channel'],
                $validated['filters'] ?? []
            )
        );
    }

    public function storeSegment(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $validated = $request->validate([
            'name' => 'required|string|max:128',
            'target_type' => 'required|in:leads,customers',
            'filters_json' => 'nullable|array',
        ]);

        $companyId = (int) Auth::user()->company_id;
        $count = $this->campaignService->queryAudience($companyId, $validated['target_type'], $validated['filters_json'] ?? [])->count();

        MarketingSegment::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'target_type' => $validated['target_type'],
            'filters_json' => $validated['filters_json'] ?? [],
            'cached_count' => $count,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', "Audience segment '{$validated['name']}' saved ({$count} matched).");
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'channel' => 'required|in:email,whatsapp',
            'segment_id' => 'nullable|integer',
            'target_type' => 'required|in:leads,customers',
            'filters_json' => 'nullable|array',
            'email_template_id' => 'nullable|integer',
            'whatsapp_template_id' => 'nullable|integer',
            'subject' => 'nullable|string|max:255',
            'message_body' => 'required|string',
            'send_mode' => 'required|in:now,schedule,draft',
            'scheduled_at' => 'nullable|date',
        ]);

        $companyId = (int) Auth::user()->company_id;
        $filters = $validated['filters_json'] ?? [];
        if (! empty($validated['segment_id'])) {
            $seg = MarketingSegment::where('company_id', $companyId)->find($validated['segment_id']);
            if ($seg) {
                $filters = $seg->filters_json ?? $filters;
            }
        }

        $campaign = MarketingCampaign::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'channel' => $validated['channel'],
            'segment_id' => $validated['segment_id'] ?? null,
            'target_type' => $validated['target_type'],
            'filters_json' => $filters,
            'email_template_id' => $validated['email_template_id'] ?? null,
            'whatsapp_template_id' => $validated['whatsapp_template_id'] ?? null,
            'subject' => $validated['subject'] ?? null,
            'message_body' => $validated['message_body'],
            'status' => $validated['send_mode'] === 'schedule' ? 'scheduled' : 'draft',
            'scheduled_at' => $validated['send_mode'] === 'schedule' ? ($validated['scheduled_at'] ?? now()) : null,
            'created_by' => Auth::id(),
        ]);

        if ($validated['send_mode'] === 'now') {
            $campaign = $this->campaignService->launchCampaign($campaign);
            return redirect()->route('marketing.campaigns.show', $campaign->id)
                ->with('success', "Campaign '{$campaign->name}' launched: {$campaign->sent_count} sent, {$campaign->failed_count} failed.");
        }

        return back()->with('success', "Campaign '{$campaign->name}' saved ({$campaign->status}).");
    }

    public function launch(MarketingCampaign $campaign): RedirectResponse
    {
        $this->ensurePermission('marketing', 'create');
        if ($campaign->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $campaign = $this->campaignService->launchCampaign($campaign);

        return back()->with('success', "Campaign completed: {$campaign->sent_count} sent, {$campaign->failed_count} failed.");
    }

    public function show(MarketingCampaign $campaign): Response
    {
        $this->ensurePermission('marketing', 'view');
        if ($campaign->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $campaign->load(['segment', 'creator', 'recipients' => fn ($q) => $q->latest('id')]);

        return Inertia::render('Marketing/Campaigns/Show', [
            'campaign' => $campaign,
        ]);
    }
}
