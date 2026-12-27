<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\OrderArtworkProof;
use App\Models\OrderDispatch;
use App\Models\OrderPayment;
use App\Models\OrderProductionStage;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class EmailCenterEventResolver
{
    /** Types with a verified source. Financial documents and external links remain blocked. */
    public const TYPES = [
        'lead_welcome' => 'lead', 'website_acknowledgement' => 'lead', 'website_staff_alert' => 'lead',
        'lead_followup' => 'lead', 'lead_escalation' => 'lead', 'quotation_followup' => 'quotation',
        'quotation_accepted' => 'quotation', 'quotation_rejected_expiring' => 'quotation',
        'order_confirmation' => 'order', 'order_cancelled' => 'order', 'ready_dispatch' => 'order',
        'delivery_confirmation' => 'order', 'feedback' => 'order', 'production_update' => 'production_stage',
        'artwork_decision' => 'artwork', 'dispatch_tracking' => 'dispatch', 'payment_received' => 'payment',
        'reorder_reminder' => 'customer',
    ];

    private function find(string $model, int $companyId, int $id): ?Model
    {
        return $model::withoutGlobalScope('company_id')->where('company_id', $companyId)->find($id);
    }

    public function websiteLead(Lead $lead): bool
    {
        return $lead->source_id && \Illuminate\Support\Facades\DB::table('masters_lead_sources')
            ->where('company_id', $lead->company_id)->where('id', $lead->source_id)->where('name', 'Website')->exists();
    }

    /** Resolve recipients and values from current company records, never from request data. */
    public function resolve(int $companyId, string $key, int $id, string $context = ''): ?array
    {
        $type = self::TYPES[$key] ?? null;
        $company = Company::find($companyId);
        if (! $type || ! $company || ! preg_match('/^[a-z0-9_]{0,40}$/', $context)) {
            return null;
        }
        $model = match ($type) {
            'lead' => Lead::class, 'quotation' => Quotation::class, 'order' => Order::class,
            'customer' => Customer::class, 'production_stage' => OrderProductionStage::class,
            'artwork' => OrderArtworkProof::class, 'dispatch' => OrderDispatch::class, 'payment' => OrderPayment::class,
        };
        $record = $this->find($model, $companyId, $id);
        if (! $record) {
            return null;
        }
        $lead = $type === 'lead' ? $record : ($record->lead_id ? $this->find(Lead::class, $companyId, $record->lead_id) : null);
        $customer = $type === 'customer' ? $record : ($type !== 'lead' && $record->customer_id ? $this->find(Customer::class, $companyId, $record->customer_id) : null);
        $order = $type === 'order' ? $record : null;
        if (in_array($type, ['production_stage', 'artwork', 'dispatch', 'payment'], true)) {
            $order = $this->find(Order::class, $companyId, (int) $record->order_id);
            if (! $order) {
                return null;
            }
            $lead = $order->lead_id ? $this->find(Lead::class, $companyId, $order->lead_id) : null;
            $customer = $order->customer_id ? $this->find(Customer::class, $companyId, $order->customer_id) : null;
        }
        $quote = $type === 'quotation' ? $record : null;
        $recipient = $customer?->email ?: $lead?->email;
        $name = $customer?->contact_person ?: $lead?->contact_name ?: $customer?->company_name ?: $lead?->company_name;
        $values = ['company_name' => $company->name, 'customer_name' => $name];
        $refs = array_filter([
            'lead_id' => $lead?->id, 'customer_id' => $customer?->id,
            'quotation_id' => $quote?->id, 'order_id' => $order?->id,
        ]);

        switch ($key) {
            case 'lead_welcome':
            case 'website_acknowledgement':
                if ($key === 'website_acknowledgement' && ! $this->websiteLead($lead)) return null;
                $values['lead_code'] = $lead->lead_code;
                break;
            case 'website_staff_alert':
            case 'lead_escalation':
                if ($key === 'website_staff_alert' && ! $this->websiteLead($lead)) return null;
                if ($key === 'lead_escalation' && (! in_array($context, ['1d', '3d', '7d', '15d'], true)
                    || $lead->won_at || $lead->lost_at
                    || $lead->status?->is_won || $lead->status?->is_lost
                    || ($lead->last_contacted_at ?? $lead->created_at)->copy()->addDays((int) $context)->isFuture())) return null;
                $owner = $lead->owner_id ? $this->find(User::class, $companyId, $lead->owner_id) : null;
                if (! $owner || $owner->status !== 'active' || ! app(PermissionService::class)->canAccessOwner($owner, 'leads', 'view', $lead->owner_id)) return null;
                $recipient = $owner->email;
                $values += ['staff_name' => $owner->name, 'lead_code' => $lead->lead_code,
                    'action_url' => rtrim(config('app.url'), '/').'/leads/'.$lead->id, 'milestone' => $context];
                break;
            case 'lead_followup':
                if (! $lead->next_followup_at || $lead->next_followup_at->isFuture() || $lead->won_at || $lead->lost_at
                    || $lead->status?->is_won || $lead->status?->is_lost
                    || $context !== $lead->next_followup_at->format('YmdHi')) return null;
                $values['lead_code'] = $lead->lead_code;
                break;
            case 'quotation_followup':
                if (! in_array($context, ['3d', '7d', '15d'], true) || ! $quote->sent_at
                    || ! in_array($quote->customer_acceptance, ['sent', 'viewed'], true)
                    || ! $quote->canBeSharedWithCustomer() || $quote->sent_at->copy()->addDays((int) $context)->isFuture()) return null;
                $values['quotation_number'] = $quote->quotation_number;
                break;
            case 'quotation_accepted':
                if ($quote->customer_acceptance !== 'accepted' || ! $quote->accepted_at) return null;
                $values['quotation_number'] = $quote->quotation_number;
                break;
            case 'quotation_rejected_expiring':
                if (! $quote->valid_until || ! (($context === 'rejected' && $quote->customer_acceptance === 'rejected')
                    || ($context === 'expiring' && in_array($quote->customer_acceptance, ['sent', 'viewed'], true)
                        && $quote->canBeSharedWithCustomer() && $quote->valid_until->lte(today()->addDays(3))))) return null;
                $values += ['quotation_number' => $quote->quotation_number, 'due_date' => $quote->valid_until->format('d-m-Y')];
                break;
            case 'order_confirmation':
                if (! $order->confirmed_at || $order->status === 'cancelled') return null;
                break;
            case 'order_cancelled':
                if ($order->status !== 'cancelled') return null;
                $values['reason'] = 'Please contact our team for details.';
                break;
            case 'ready_dispatch':
                if ($order->status !== 'ready_for_dispatch') return null;
                break;
            case 'delivery_confirmation':
            case 'feedback':
                if ($order->status !== 'delivered' || ! $order->delivered_at) return null;
                break;
            case 'production_update':
                $approvedStages = config('email_center.customer_production_stage_ids.'.$companyId, []);
                if ($record->status !== 'completed' || $order->status === 'cancelled'
                    || ! $record->production_stage_id || ! in_array((int) $record->production_stage_id, array_map('intval', $approvedStages), true)) return null;
                $values['milestone'] = $record->stage_name;
                break;
            case 'artwork_decision':
                if (($context === 'rejected' ? $record->status !== 'rejected' : ($context !== '' || $record->status !== 'approved'))
                    || $order->status === 'cancelled') return null;
                $values['proof_version'] = 'V'.$record->version_number;
                break;
            case 'dispatch_tracking':
                if ($record->status !== 'dispatched' || $order->status === 'cancelled'
                    || ! $record->tracking_url || ! $record->tracking_number) return null;
                $values += ['carrier' => $record->courier_name, 'tracking_number' => $record->tracking_number, 'tracking_url' => $record->tracking_url];
                break;
            case 'payment_received':
                if ($order->status === 'cancelled' || (float) $record->amount <= 0) return null;
                $values += ['payment_reference' => $record->receipt_number, 'amount' => '₹ '.number_format((float) $record->amount, 2)];
                break;
            case 'reorder_reminder':
                if (! ctype_digit($context)) return null;
                $last = Order::withoutGlobalScope('company_id')->where('company_id', $companyId)
                    ->where('customer_id', $id)->where('status', 'delivered')->whereNotNull('delivered_at')->latest('delivered_at')->first();
                if (! $last || (int) $last->id !== (int) $context || $last->delivered_at->copy()->addDays(90)->isFuture()
                    || Order::withoutGlobalScope('company_id')->where('company_id', $companyId)->where('customer_id', $id)
                        ->where('id', '!=', $last->id)->where('created_at', '>', $last->delivered_at)->exists()) return null;
                break;
        }
        if ($order) {
            $values['order_number'] = $order->order_number;
            $values['amount'] ??= '₹ '.number_format((float) $order->total_amount, 2);
        }
        if (! $recipient || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return [
            'entity_type' => $type, 'entity_id' => $id, 'recipient' => $recipient,
            'values' => $values, 'refs' => $refs, 'context' => $context,
            'marketing' => in_array($key, ['reorder_reminder', 'feedback'], true),
        ];
    }
}
