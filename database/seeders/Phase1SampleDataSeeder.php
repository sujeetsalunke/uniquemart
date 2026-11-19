<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadFollowup;
use App\Models\LeadNote;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Phase1SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        if (! $user) {
            return;
        }

        $companyId = $user->company_id;

        $sourceId = DB::table('masters_lead_sources')->where('company_id', $companyId)->value('id')
            ?? DB::table('masters_lead_sources')->insertGetId(['company_id' => $companyId, 'name' => 'Website Form', 'is_active' => true]);

        $statusNewId = DB::table('masters_lead_statuses')->where('company_id', $companyId)->where('is_won', false)->where('is_lost', false)->value('id')
            ?? DB::table('masters_lead_statuses')->insertGetId(['company_id' => $companyId, 'name' => 'New Lead', 'sort_order' => 1, 'is_won' => false, 'is_lost' => false]);

        $statusWonId = DB::table('masters_lead_statuses')->where('company_id', $companyId)->where('is_won', true)->value('id')
            ?? DB::table('masters_lead_statuses')->insertGetId(['company_id' => $companyId, 'name' => 'Won / Order Converted', 'sort_order' => 5, 'is_won' => true, 'is_lost' => false]);

        // 1. Create Dynamic Customer
        $customer = Customer::create([
            'company_id' => $companyId,
            'customer_code' => 'CUST/26-27/0001',
            'company_name' => 'Reliance Retail Ltd.',
            'contact_person' => 'Rajesh Kumar',
            'phone' => '+91 9876543210',
            'email' => 'rajesh@relianceretail.com',
            'gstin' => '27AAACR1234F1Z5',
            'state_code' => '27',
            'billing_address' => 'Reliance Corporate Park, Thane Belapur Road, Navi Mumbai 400701',
            'status' => 'active',
        ]);

        CustomerContact::create([
            'company_id' => $companyId,
            'customer_id' => $customer->id,
            'name' => 'Suresh Patil',
            'designation' => 'Procurement Officer',
            'phone' => '+91 9822001122',
            'email' => 'suresh@relianceretail.com',
            'is_primary' => false,
        ]);

        // 2. Create Dynamic Leads
        $lead1 = Lead::create([
            'company_id' => $companyId,
            'owner_id' => $user->id,
            'source_id' => $sourceId,
            'status_id' => $statusNewId,
            'customer_id' => $customer->id,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Rajesh Kumar',
            'company_name' => 'Reliance Retail Ltd.',
            'phone' => '+91 9876543210',
            'email' => 'rajesh@relianceretail.com',
            'priority' => 'high',
            'estimated_value' => 150000.00,
            'next_followup_at' => now()->subHours(3), // SLA Breached > 2h
            'last_contacted_at' => now()->subDays(1),
        ]);

        $lead2 = Lead::create([
            'company_id' => $companyId,
            'owner_id' => $user->id,
            'source_id' => $sourceId,
            'status_id' => $statusWonId,
            'customer_id' => $customer->id,
            'lead_code' => 'LD/26-27/0002',
            'contact_name' => 'Anish Mehta',
            'company_name' => 'Tata Consultancy Services',
            'phone' => '+91 9988776655',
            'email' => 'anish.m@tcs.com',
            'priority' => 'urgent',
            'estimated_value' => 450000.00,
            'next_followup_at' => now()->addDays(2),
            'last_contacted_at' => now(),
        ]);

        // 3. Create Dynamic Followups
        LeadFollowup::create([
            'company_id' => $companyId,
            'lead_id' => $lead1->id,
            'user_id' => $user->id,
            'action_by_name' => $user->name,
            'scheduled_at' => now()->subHours(3),
            'outcome' => 'pending',
            'notes' => 'Call client regarding corporate Diwali hampers catalog approval.',
        ]);

        LeadFollowup::create([
            'company_id' => $companyId,
            'lead_id' => $lead2->id,
            'user_id' => $user->id,
            'action_by_name' => $user->name,
            'scheduled_at' => now()->addDays(2),
            'outcome' => 'pending',
            'notes' => 'Send final proforma invoice for 1000 leather bags.',
        ]);

        // 4. Create Call Notes & Activities
        LeadNote::create([
            'company_id' => $companyId,
            'lead_id' => $lead1->id,
            'user_id' => $user->id,
            'action_by_name' => $user->name,
            'note' => 'Client requested corporate Diwali gifting catalog for 500 employee gift hampers. Budget approx ₹300 per hamper.',
        ]);

        LeadActivity::create([
            'company_id' => $companyId,
            'lead_id' => $lead1->id,
            'user_id' => $user->id,
            'action_by_name' => $user->name,
            'activity_type' => 'lead_created',
            'description' => 'Lead created: LD/26-27/0001 (Reliance Retail Ltd.)',
            'created_at' => now(),
        ]);
    }
}
