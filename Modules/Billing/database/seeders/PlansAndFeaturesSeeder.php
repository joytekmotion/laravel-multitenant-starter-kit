<?php

namespace Modules\Billing\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Billing\Models\Feature;
use Modules\Billing\Models\Plan;

class PlansAndFeaturesSeeder extends Seeder
{
    /**
     * Feature definitions.
     */
    protected array $features = [
        // Core Features (all plans)
        ['name' => 'Core Features', 'slug' => 'core_features', 'description' => 'Basic dashboard and user management', 'category' => 'core', 'sort_order' => 1],
        ['name' => 'Basic Reports', 'slug' => 'basic_reports', 'description' => 'Standard reporting functionality', 'category' => 'reporting', 'sort_order' => 2],
        ['name' => 'Email Support', 'slug' => 'email_support', 'description' => 'Email-based customer support', 'category' => 'support', 'sort_order' => 3],
        // Pro Features
        ['name' => 'Advanced Reporting', 'slug' => 'advanced_reporting', 'description' => 'Advanced analytics and custom reports', 'category' => 'reporting', 'sort_order' => 4],
        ['name' => 'API Access', 'slug' => 'api_access', 'description' => 'REST API access for integrations', 'category' => 'integrations', 'sort_order' => 5],
        ['name' => 'Priority Support', 'slug' => 'priority_support', 'description' => 'Priority email and chat support', 'category' => 'support', 'sort_order' => 6],
        ['name' => 'Custom Branding', 'slug' => 'custom_branding', 'description' => 'White-label branding options', 'category' => 'customization', 'sort_order' => 7],
        // Enterprise Features
        ['name' => 'Expert Support', 'slug' => 'expert_support', 'description' => 'Dedicated account manager and phone support', 'category' => 'support', 'sort_order' => 8],
        ['name' => 'SSO Integration', 'slug' => 'sso_integration', 'description' => 'Single Sign-On with SAML/OAuth', 'category' => 'integrations', 'sort_order' => 9],
        ['name' => 'Audit Logs', 'slug' => 'audit_logs', 'description' => 'Comprehensive activity audit trails', 'category' => 'security', 'sort_order' => 10],
        ['name' => 'Custom Integrations', 'slug' => 'custom_integrations', 'description' => 'Custom API integrations and webhooks', 'category' => 'integrations', 'sort_order' => 11],
    ];

    /**
     * Plan definitions.
     */
    protected array $plans = [
        [
            'name' => 'Free',
            'slug' => 'free',
            'price' => 0.00,
            'tier' => 0,
            'is_default' => true,
            'sort_order' => 1,
            'feature_slugs' => ['core_features', 'basic_reports', 'email_support'],
            'display_features' => ['Up to 3 users', 'Basic dashboard', 'Standard reports', 'Email support'],
        ],
        [
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 29.00,
            'tier' => 1,
            'is_default' => false,
            'sort_order' => 2,
            'feature_slugs' => ['core_features', 'basic_reports', 'email_support', 'advanced_reporting', 'api_access', 'priority_support', 'custom_branding'],
            'display_features' => ['Up to 25 users', 'Advanced analytics', 'API access', 'Priority support', 'Custom branding'],
            'limits' => ['api_access' => ['api_calls_per_day' => 10000]],
        ],
        [
            'name' => 'Enterprise',
            'slug' => 'enterprise',
            'price' => 99.00,
            'tier' => 2,
            'is_default' => false,
            'sort_order' => 3,
            'feature_slugs' => ['core_features', 'basic_reports', 'email_support', 'advanced_reporting', 'api_access', 'priority_support', 'custom_branding', 'expert_support', 'sso_integration', 'audit_logs', 'custom_integrations'],
            'display_features' => ['Unlimited users', 'All Pro features', 'Dedicated account manager', 'SSO integration', 'Audit logs', 'Custom integrations', 'SLA guarantee'],
            'limits' => ['api_access' => ['api_calls_per_day' => -1]], // Unlimited
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create features
        $featureModels = [];
        foreach ($this->features as $featureData) {
            $feature = Feature::updateOrCreate(
                ['slug' => $featureData['slug']],
                $featureData
            );
            $featureModels[$featureData['slug']] = $feature;
        }

        // Create plans and attach features
        foreach ($this->plans as $planData) {
            $featureSlugs = $planData['feature_slugs'] ?? [];
            $limits = $planData['limits'] ?? [];
            $displayFeatures = $planData['display_features'] ?? [];

            unset($planData['feature_slugs'], $planData['limits'], $planData['display_features']);
            $planData['features'] = $displayFeatures; // JSON column for marketing display

            $plan = Plan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );

            // Attach features with limits
            $syncData = [];
            foreach ($featureSlugs as $slug) {
                if (isset($featureModels[$slug])) {
                    $featureLimits = $limits[$slug] ?? null;
                    $syncData[$featureModels[$slug]->id] = [
                        'limits' => $featureLimits ? json_encode($featureLimits) : null,
                    ];
                }
            }
            $plan->featureRecords()->sync($syncData);
        }
    }
}
