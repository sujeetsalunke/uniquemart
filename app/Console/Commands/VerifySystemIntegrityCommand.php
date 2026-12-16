<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifySystemIntegrityCommand extends Command
{
    protected $signature = 'system:verify {--deep : Run full HTTP route probes}';
    protected $description = 'Perform end-to-end database, schema, queries, routes, and language integrity verification';

    public function handle(Kernel $kernel): int
    {
        $this->newLine();
        $this->info('====================================================');
        $this->info('   UNIQUE WORLD CRM - SYSTEM INTEGRITY VERIFICATION  ');
        $this->info('====================================================');
        $this->newLine();

        $allPassed = true;

        // 1. Database Connection Check
        $this->comment('1. Database Connection Verification...');
        $conn = config('database.default');
        $dbName = config("database.connections.{$conn}.database");
        $this->line("   - Active Connection: <fg=cyan>{$conn}</> (Database: <fg=cyan>{$dbName}</>)");

        try {
            DB::connection()->getPdo();
            $this->info('   [PASS] Database connection active and reachable.');
        } catch (\Throwable $e) {
            $this->error("   [FAIL] Database connection failed: {$e->getMessage()}");
            return Command::FAILURE;
        }

        // 2. Pending Migrations Check
        $this->newLine();
        $this->comment('2. Database Migrations Status...');
        $ranMigrations = DB::table('migrations')->pluck('migration')->toArray();
        $migrationFiles = glob(database_path('migrations/*.php'));
        $pending = [];

        foreach ($migrationFiles as $file) {
            $name = basename($file, '.php');
            if (!in_array($name, $ranMigrations)) {
                $pending[] = $name;
            }
        }

        if (empty($pending)) {
            $this->info('   [PASS] All migrations are executed. 0 pending migrations.');
        } else {
            $this->error('   [FAIL] Pending migrations detected on ' . $dbName . ':');
            foreach ($pending as $p) {
                $this->line("      - {$p}");
            }
            $allPassed = false;
        }

        // 3. Critical Tables & Columns Verification
        $this->newLine();
        $this->comment('3. Schema & Required Tables Verification...');
        $requiredTables = [
            'companies', 'roles', 'users', 'employees', 'permissions', 'login_attempts',
            'audits', 'settings', 'sequence_counters', 'password_reset_tokens',
            'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
            'leads', 'lead_items', 'lead_followups', 'lead_notes', 'lead_activities',
            'lead_merges', 'lead_attachments', 'segments', 'employee_targets',
            'customers', 'customer_contacts', 'customer_documents',
            'products', 'product_categories', 'product_variants', 'product_bulk_pricing',
            'customization_options', 'product_media', 'quotations', 'quotation_items',
            'orders', 'order_items', 'order_artwork_proofs', 'order_production_stages',
            'order_dispatches', 'order_payments',
            'masters_lead_sources', 'masters_lead_statuses', 'masters_lost_reasons',
            'masters_document_types', 'masters_production_stages', 'masters_sample_statuses',
            'masters_whatsapp_templates', 'masters_industries', 'masters_fabrics',
            'masters_colors', 'masters_sizes', 'masters_print_positions',
            'masters_packaging_types', 'masters_bank_accounts', 'masters_payment_modes',
            'masters_dispatch_methods', 'masters_tax_slabs', 'masters_uoms',
            'masters_terms_presets', 'masters_vendors', 'masters_warehouses',
            'masters_email_templates', 'email_logs', 'whatsapp_messages', 'user_notifications', 'automation_logs',
            'marketing_segments', 'marketing_campaigns', 'marketing_campaign_recipients',
            'drip_sequences', 'drip_sequence_steps', 'drip_enrollments',
        ];

        $missingTables = [];
        foreach ($requiredTables as $table) {
            if (!Schema::hasTable($table)) {
                $missingTables[] = $table;
            }
        }

        if (empty($missingTables)) {
            $this->info('   [PASS] All ' . count($requiredTables) . ' critical tables exist in database.');
        } else {
            $this->error('   [FAIL] Missing tables: ' . implode(', ', $missingTables));
            $allPassed = false;
        }

        // Check critical new columns
        $requiredColumns = [
            'leads' => ['company_name', 'gst_number', 'industry', 'pincode', 'address'],
            'lead_items' => ['lead_id', 'category_id', 'item_name', 'quantity', 'target_budget'],
            'products' => ['uom', 'fabric_id'],
            'quotations' => ['bank_account_id', 'payment_mode_id', 'dispatch_method_id'],
            'quotation_items' => ['print_position_id', 'print_position_name'],
            'customers' => ['gstin', 'billing_address', 'shipping_address', 'pincode'],
        ];

        $missingColumns = [];
        foreach ($requiredColumns as $table => $cols) {
            foreach ($cols as $col) {
                if (Schema::hasTable($table) && !Schema::hasColumn($table, $col)) {
                    $missingColumns[] = "{$table}.{$col}";
                }
            }
        }

        if (empty($missingColumns)) {
            $this->info('   [PASS] All new relational and B2B columns exist.');
        } else {
            $this->error('   [FAIL] Missing columns: ' . implode(', ', $missingColumns));
            $allPassed = false;
        }

        // 4. Model Relationship & Query Integrity
        $this->newLine();
        $this->comment('4. Model Relations & Query Integrity...');
        try {
            $leadCount = Lead::count();
            Lead::with(['items', 'owner', 'source', 'status'])->take(5)->get();
            Product::with(['fabric', 'category', 'variants'])->take(5)->get();
            Quotation::with(['bankAccount', 'paymentMode', 'dispatchMethod', 'items.printPosition'])->take(5)->get();
            Customer::with(['contacts', 'accountOwner'])->take(5)->get();
            $this->info("   [PASS] Eloquent queries and eager loads executed smoothly ({$leadCount} leads loaded).");
        } catch (\Throwable $e) {
            $this->error("   [FAIL] Query Exception: {$e->getMessage()}");
            $allPassed = false;
        }

        // 5. HTTP Screen Probes
        $this->newLine();
        $this->comment('5. HTTP Live Route Probes (Real Database Simulation)...');
        $user = User::first();
        if (!$user) {
            $this->warn('   [WARN] No user found to simulate authentication. Skipping HTTP route probes.');
        } else {
            auth()->login($user);
            $routes = [
                '/dashboard',
                '/leads',
                '/customers',
                '/products',
                '/products/categories',
                '/products/create',
                '/customization-options',
                '/quotations',
                '/quotations/create',
                '/orders',
                '/orders/create',
                '/orders/dispatch-queue',
                '/masters',
                '/followups',
                '/team/users',
                '/team/roles',
                '/settings/company',
                '/profile/security',
            ];

            $firstLead = Lead::first();
            if ($firstLead) {
                $routes[] = "/leads/{$firstLead->id}";
                $routes[] = "/quotations/create?lead_id={$firstLead->id}";
            }

            $firstQuote = Quotation::first();
            if ($firstQuote) {
                $routes[] = "/quotations/{$firstQuote->id}";
            }

            $routeFailures = [];
            foreach ($routes as $uri) {
                $req = Request::create($uri, 'GET');
                $req->setUserResolver(fn () => $user);
                $req->setLaravelSession(app('session')->driver());

                try {
                    $res = $kernel->handle($req);
                    $status = $res->getStatusCode();
                    if ($status >= 400) {
                        $routeFailures[] = "{$uri} (Status {$status})";
                        $this->line("   [FAIL {$status}] {$uri}");
                    } else {
                        $this->line("   [OK {$status}] <fg=green>{$uri}</>");
                    }
                } catch (\Throwable $e) {
                    $routeFailures[] = "{$uri} (Exception: {$e->getMessage()})";
                    $this->line("   [ERROR] {$uri}: {$e->getMessage()}");
                }
            }

            if (empty($routeFailures)) {
                $this->info('   [PASS] All ' . count($routes) . ' screens returned valid HTTP responses.');
            } else {
                $this->error('   [FAIL] Screen failures: ' . implode(', ', $routeFailures));
                $allPassed = false;
            }
        }

        // 6. Language Compliance Check (0 Marathi in software)
        $this->newLine();
        $this->comment('6. Language Compliance Audit (Strict English in Software)...');
        $devanagariPattern = '/[\x{0900}-\x{097F}]/u';
        $scannedDirs = [
            app_path(),
            resource_path('js'),
            resource_path('views'),
            base_path('routes'),
        ];

        $marathiViolations = [];
        foreach ($scannedDirs as $dir) {
            // Production releases may omit frontend source after shipping compiled public/build assets.
            if (! is_dir($dir)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if ($file->isFile() && in_array($file->getExtension(), ['php', 'vue', 'js'])) {
                    $content = file_get_contents($file->getPathname());
                    if (preg_match($devanagariPattern, $content)) {
                        $marathiViolations[] = str_replace(base_path() . '/', '', $file->getPathname());
                    }
                }
            }
        }

        if (empty($marathiViolations)) {
            $this->info('   [PASS] Zero Devanagari characters in codebase. 100% clean English.');
        } else {
            $this->error('   [FAIL] Marathi characters found in: ' . implode(', ', $marathiViolations));
            $allPassed = false;
        }

        $this->newLine();
        $this->info('====================================================');
        if ($allPassed) {
            $this->info('   RESULT: ALL INTEGRITY & VERIFICATION CHECKS PASSED! ');
            $this->info('====================================================');
            $this->newLine();
            return Command::SUCCESS;
        } else {
            $this->error('   RESULT: INTEGRITY ISSUES DETECTED. PLEASE RESOLVE. ');
            $this->info('====================================================');
            $this->newLine();
            return Command::FAILURE;
        }
    }
}
