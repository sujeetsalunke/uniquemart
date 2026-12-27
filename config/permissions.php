<?php

return [
    'actions' => ['view', 'create', 'update', 'delete', 'export'],

    'scopes' => ['none', 'own', 'team', 'company'],

    'module_groups' => [
        [
            'key' => 'crm_sales',
            'label' => 'CRM & Sales',
            'modules' => [
                'dashboard' => 'Dashboard',
                'leads' => 'Leads & Inquiries',
                'customers' => 'Customers & Accounts',
                'quotations' => 'Quotations',
                'orders' => 'Sales Orders',
            ],
        ],
        [
            'key' => 'operations',
            'label' => 'Operations & Finance',
            'modules' => [
                'production' => 'Production & Artwork',
                'dispatch' => 'Dispatch & Logistics',
                'inventory' => 'Inventory & Stock',
                'payments' => 'Payments & Invoices',
            ],
        ],
        [
            'key' => 'engagement',
            'label' => 'Engagement & Growth',
            'modules' => [
                'whatsapp' => 'WhatsApp Messaging',
                'email' => 'Email Messaging',
                'email_center' => 'Email Center',
                'email_publish' => 'Email Template Publishing',
                'email_automation' => 'Email Automation and Preferences',
                'email_dispatch' => 'Email Dispatch Retry',
                'email_smtp' => 'Email SMTP and Test',
                'marketing' => 'Marketing & Drip Campaigns',
                'analytics' => 'Analytics & Funnel',
                'reports' => 'Reports & Exports',
            ],
        ],
        [
            'key' => 'catalog_admin',
            'label' => 'Catalog & Administration',
            'modules' => [
                'categories' => 'Product Categories',
                'products' => 'Products & Catalog',
                'masters' => 'Unified Masters',
                'users' => 'Team Members',
                'roles' => 'Roles & Permissions',
                'settings' => 'Company Settings',
                'audits' => 'Audit Logs',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Baseline Default Matrix Per Role
    |--------------------------------------------------------------------------
    | Supported shorthand keys:
    | - '_default' => ['view' => ..., 'create' => ..., ...]
    | - '<module>' => 'company' (applies to all 5 actions) or ['view' => 'company', ...]
    */
    'defaults' => [
        'super_admin' => [
            '_default' => 'company',
        ],

        'admin' => [
            '_default' => 'company',
            'audits' => ['view' => 'company', 'create' => 'none', 'update' => 'none', 'delete' => 'none', 'export' => 'company'],
        ],

        'sales_manager' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'leads' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'team', 'export' => 'company'],
            'customers' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'none', 'export' => 'company'],
            'quotations' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'team', 'export' => 'company'],
            'orders' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'none', 'export' => 'company'],
            'production' => ['view' => 'company'],
            'dispatch' => ['view' => 'company'],
            'payments' => ['view' => 'company'],
            'whatsapp' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'email' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'marketing' => ['view' => 'company', 'create' => 'team', 'update' => 'team'],
            'analytics' => ['view' => 'company', 'export' => 'company'],
            'reports' => ['view' => 'company', 'export' => 'company'],
            'categories' => ['view' => 'company'],
            'products' => ['view' => 'company'],
            'masters' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'company'],
            'users' => ['view' => 'team'],
        ],

        'telecaller' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'own'],
            'leads' => ['view' => 'own', 'create' => 'own', 'update' => 'own'],
            'customers' => ['view' => 'own', 'create' => 'own', 'update' => 'own'],
            'quotations' => ['view' => 'own', 'create' => 'own', 'update' => 'own', 'export' => 'own'],
            'orders' => ['view' => 'own'],
            'whatsapp' => ['view' => 'own', 'create' => 'own'],
            'email' => ['view' => 'own', 'create' => 'own'],
            'categories' => ['view' => 'company'],
            'products' => ['view' => 'company'],
        ],

        'sales_executive' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'own'],
            'leads' => ['view' => 'own', 'create' => 'own', 'update' => 'own'],
            'customers' => ['view' => 'own', 'create' => 'own', 'update' => 'own'],
            'quotations' => ['view' => 'own', 'create' => 'own', 'update' => 'own', 'export' => 'own'],
            'orders' => ['view' => 'own', 'create' => 'own', 'update' => 'own'],
            'whatsapp' => ['view' => 'own', 'create' => 'own'],
            'email' => ['view' => 'own', 'create' => 'own'],
            'categories' => ['view' => 'company'],
            'products' => ['view' => 'company'],
            'payments' => ['view' => 'own'],
        ],

        'production_manager' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'orders' => ['view' => 'company', 'update' => 'company'],
            'production' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'company', 'export' => 'company'],
            'dispatch' => ['view' => 'company', 'update' => 'company'],
            'inventory' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'export' => 'company'],
            'products' => ['view' => 'company'],
            'categories' => ['view' => 'company'],
            'masters' => ['view' => 'company'],
            'reports' => ['view' => 'company', 'export' => 'company'],
        ],

        'designer' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'own'],
            'orders' => ['view' => 'company'],
            'production' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'products' => ['view' => 'company'],
            'categories' => ['view' => 'company'],
        ],

        'dispatch' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'orders' => ['view' => 'company', 'update' => 'company'],
            'dispatch' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'export' => 'company'],
            'inventory' => ['view' => 'company', 'update' => 'company'],
            'customers' => ['view' => 'company'],
            'whatsapp' => ['view' => 'company', 'create' => 'company'],
        ],

        'accountant' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'customers' => ['view' => 'company'],
            'quotations' => ['view' => 'company', 'export' => 'company'],
            'orders' => ['view' => 'company', 'export' => 'company'],
            'payments' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'export' => 'company'],
            'reports' => ['view' => 'company', 'export' => 'company'],
            'analytics' => ['view' => 'company'],
            'masters' => ['view' => 'company'],
        ],

        'customer_support' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'leads' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'customers' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'orders' => ['view' => 'company'],
            'dispatch' => ['view' => 'company'],
            'whatsapp' => ['view' => 'company', 'create' => 'company'],
            'email' => ['view' => 'company', 'create' => 'company'],
        ],

        'marketing' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'leads' => ['view' => 'company', 'create' => 'company', 'export' => 'company'],
            'customers' => ['view' => 'company', 'export' => 'company'],
            'whatsapp' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'email' => ['view' => 'company', 'create' => 'company', 'update' => 'company'],
            'marketing' => ['view' => 'company', 'create' => 'company', 'update' => 'company', 'delete' => 'company', 'export' => 'company'],
            'analytics' => ['view' => 'company', 'export' => 'company'],
            'reports' => ['view' => 'company', 'export' => 'company'],
        ],

        'viewer' => [
            '_default' => 'none',
            'dashboard' => ['view' => 'company'],
            'leads' => ['view' => 'company'],
            'customers' => ['view' => 'company'],
            'quotations' => ['view' => 'company'],
            'orders' => ['view' => 'company'],
            'production' => ['view' => 'company'],
            'dispatch' => ['view' => 'company'],
            'payments' => ['view' => 'company'],
            'categories' => ['view' => 'company'],
            'products' => ['view' => 'company'],
            'reports' => ['view' => 'company'],
            'analytics' => ['view' => 'company'],
        ],
    ],
];
