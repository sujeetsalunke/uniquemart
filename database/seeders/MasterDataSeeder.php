<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed initial lookup master data.
     */
    public function run(): void
    {
        $companyId = DB::table('companies')->value('id') ?? 1;

        // Lead Sources
        $sources = ['Website Form', 'WhatsApp Inquiry', 'Exhibition / Trade Show', 'Referral', 'Cold Call', 'Walk-in', 'IndiaMART'];
        foreach ($sources as $source) {
            DB::table('masters_lead_sources')->insertOrIgnore([
                'company_id' => $companyId,
                'name' => $source,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Lead Statuses
        $statuses = [
            ['name' => 'New Lead', 'sort_order' => 1, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Contacted / Follow-up', 'sort_order' => 2, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Qualified', 'sort_order' => 3, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Quotation Shared', 'sort_order' => 4, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Won / Order Converted', 'sort_order' => 5, 'is_won' => true, 'is_lost' => false],
            ['name' => 'Lost / Closed', 'sort_order' => 6, 'is_won' => false, 'is_lost' => true],
        ];
        foreach ($statuses as $status) {
            DB::table('masters_lead_statuses')->insertOrIgnore(array_merge($status, [
                'company_id' => $companyId,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // Lost Reasons
        $reasons = ['Price High / Over Budget', 'Competitor Chosen', 'Out of Stock', 'Delivery SLA Too Long', 'Customer Unreachable'];
        foreach ($reasons as $reason) {
            DB::table('masters_lost_reasons')->insertOrIgnore([
                'company_id' => $companyId,
                'reason' => $reason,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Payment Modes
        $modes = ['Bank Transfer (NEFT/RTGS)', 'UPI Direct', 'Cheque Deposit', 'Credit / Debit Card', 'Cash'];
        foreach ($modes as $mode) {
            DB::table('masters_payment_modes')->insertOrIgnore([
                'company_id' => $companyId,
                'name' => $mode,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Dispatch Methods
        $dispatchMethods = ['BlueDart Express', 'DTDC Courier', 'Porter Logistics', 'Self-Pickup / Hand Delivery', 'Third-Party Transport'];
        foreach ($dispatchMethods as $method) {
            DB::table('masters_dispatch_methods')->insertOrIgnore([
                'company_id' => $companyId,
                'name' => $method,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Document Types
        $docTypes = ['GST Certificate', 'Visiting Card / Business Card', 'Customer Design Proof / Artwork', 'Customer Purchase Order (PO)', 'Dispatch Challan / Delivery Proof', 'Payment Receipt / UTR Slip'];
        foreach ($docTypes as $docType) {
            DB::table('masters_document_types')->insertOrIgnore([
                'company_id' => $companyId,
                'name' => $docType,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
