<?php

use Modules\Billing\Models\Feature;
use Modules\Billing\Models\Plan;

test('plan can have multiple features', function () {
    $plan = Plan::factory()->create();

    $feature1 = Feature::factory()->create(['slug' => 'feature_a']);
    $feature2 = Feature::factory()->create(['slug' => 'feature_b']);
    $feature3 = Feature::factory()->create(['slug' => 'feature_c']);

    $plan->featureRecords()->attach([$feature1->id, $feature2->id, $feature3->id]);

    expect($plan->featureRecords)->toHaveCount(3)
        ->and($plan->featureRecords->pluck('slug')->toArray())
        ->toContain('feature_a', 'feature_b', 'feature_c');
});

test('feature can belong to multiple plans', function () {
    $feature = Feature::factory()->create(['slug' => 'shared_feature']);

    $plan1 = Plan::factory()->create(['slug' => 'plan_one']);
    $plan2 = Plan::factory()->create(['slug' => 'plan_two']);

    $feature->plans()->attach([$plan1->id, $plan2->id]);

    expect($feature->plans)->toHaveCount(2)
        ->and($feature->plans->pluck('slug')->toArray())
        ->toContain('plan_one', 'plan_two');
});

test('plan has feature method returns true when feature exists', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'test_feature', 'is_active' => true]);

    $plan->featureRecords()->attach($feature->id);

    expect($plan->hasFeature('test_feature'))->toBeTrue()
        ->and($plan->hasFeature('nonexistent'))->toBeFalse();
});

test('plan has feature method respects feature active status', function () {
    $plan = Plan::factory()->create();
    $activeFeature = Feature::factory()->create(['slug' => 'active_feature', 'is_active' => true]);
    $inactiveFeature = Feature::factory()->create(['slug' => 'inactive_feature', 'is_active' => false]);

    $plan->featureRecords()->attach([$activeFeature->id, $inactiveFeature->id]);

    expect($plan->hasFeature('active_feature'))->toBeTrue()
        ->and($plan->hasFeature('inactive_feature'))->toBeFalse();
});

test('plan can store and retrieve feature limits', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'limited_feature']);

    $plan->featureRecords()->attach($feature->id, [
        'limits' => json_encode(['max_items' => 100, 'max_size' => 1024]),
    ]);

    $limit = $plan->getFeatureLimit('limited_feature', 'max_items');

    expect($limit)->toBe(100)
        ->and($plan->getFeatureLimit('limited_feature', 'max_size'))->toBe(1024)
        ->and($plan->getFeatureLimit('limited_feature', 'nonexistent'))->toBeNull();
});

test('feature scope filters by active status', function () {
    Feature::factory()->count(3)->create(['is_active' => true]);
    Feature::factory()->count(2)->create(['is_active' => false]);

    $activeCount = Feature::active()->count();
    $totalCount = Feature::count();

    expect($activeCount)->toBe(3)
        ->and($totalCount)->toBe(5);
});

test('feature scope filters by category', function () {
    Feature::factory()->create(['category' => 'core']);
    Feature::factory()->create(['category' => 'core']);
    Feature::factory()->create(['category' => 'reporting']);

    $coreCount = Feature::byCategory('core')->count();
    $reportingCount = Feature::byCategory('reporting')->count();

    expect($coreCount)->toBe(2)
        ->and($reportingCount)->toBe(1);
});

test('plan scope filters by active status', function () {
    Plan::factory()->count(3)->create(['is_active' => true]);
    Plan::factory()->count(2)->create(['is_active' => false]);

    $activeCount = Plan::active()->count();
    $totalCount = Plan::count();

    expect($activeCount)->toBe(3)
        ->and($totalCount)->toBe(5);
});

test('plan scope orders by sort order', function () {
    Plan::factory()->create(['slug' => 'third', 'sort_order' => 3]);
    Plan::factory()->create(['slug' => 'first', 'sort_order' => 1]);
    Plan::factory()->create(['slug' => 'second', 'sort_order' => 2]);

    $orderedPlans = Plan::ordered()->pluck('slug')->toArray();

    expect($orderedPlans)->toBe(['first', 'second', 'third']);
});

test('plan scope filters by default', function () {
    Plan::factory()->create(['is_default' => true, 'slug' => 'default_plan']);
    Plan::factory()->count(2)->create(['is_default' => false]);

    $defaultPlan = Plan::default()->first();

    expect($defaultPlan)->not->toBeNull()
        ->and($defaultPlan->slug)->toBe('default_plan');
});

test('plan casts features json column correctly', function () {
    $plan = Plan::factory()->create([
        'features' => ['Feature 1', 'Feature 2', 'Feature 3'],
    ]);

    $plan->refresh();

    expect($plan->features)->toBeArray()
        ->and($plan->features)->toHaveCount(3)
        ->and($plan->features)->toContain('Feature 1', 'Feature 2', 'Feature 3');
});

test('plan casts price as decimal', function () {
    $plan = Plan::factory()->create(['price' => 29.99]);

    $plan->refresh();

    expect($plan->price)->toBe('29.99');
});

test('plan casts tier as integer', function () {
    $plan = Plan::factory()->create(['tier' => '2']);

    $plan->refresh();

    expect($plan->tier)->toBe(2)
        ->and($plan->tier)->toBeInt();
});
