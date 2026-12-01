<?php

use App\Models\Branch;
use App\Models\DocumentSequence;
use App\Models\User;
use App\Services\Core\OrganizationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('resetting a document sequence records an activity entry', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    $sequence = DocumentSequence::factory()->create(['last_number' => 42]);

    app(OrganizationService::class)->resetDocumentSequence($sequence, $admin);

    expect(Activity::query()
        ->where('log_name', 'organization')
        ->where('description', 'document-sequence-reset')
        ->exists())->toBeTrue();
});

test('toggling a branch records an activity entry', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    $branch = Branch::factory()->create(['is_active' => true]);

    app(OrganizationService::class)->setBranchActive($branch, false, $admin);

    expect(Activity::query()
        ->where('log_name', 'organization')
        ->where('description', 'branch-deactivated')
        ->exists())->toBeTrue();
});
