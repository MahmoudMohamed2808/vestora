<?php

return [
    'label' => 'User',
    'plural' => 'Users',
    'sections' => [
        'identity' => 'User details',
        'access' => 'Access and assignment',
        'security' => 'Security',
    ],
    'fields' => [
        'name' => 'Name',
        'email' => 'Email address',
        'phone' => 'Phone',
        'password' => 'Password',
        'password_confirmation' => 'Confirm password',
        'branch' => 'Branch',
        'default_warehouse' => 'Default warehouse',
        'roles' => 'Roles',
        'is_active' => 'Active',
        'email_verified_at' => 'Email verified at',
        'two_factor_confirmed_at' => 'Two-factor confirmed at',
        'last_login_at' => 'Last login',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
    ],
    'actions' => [
        'reset_password' => 'Send password reset',
        'send_verification' => 'Send verification email',
        'reset_two_factor' => 'Reset two-factor',
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'assign_branch' => 'Assign branch and warehouse',
    ],
    'filters' => [
        'active' => 'Active',
        'branch' => 'Branch',
        'role' => 'Role',
    ],
    'relations' => [
        'shifts' => 'Cashier shifts',
        'activities' => 'Activity',
    ],
    'notifications' => [
        'reset_link_sent' => 'Password reset link sent.',
        'verification_sent' => 'Verification email sent.',
        'two_factor_reset' => 'Two-factor authentication reset.',
        'activated' => 'User activated.',
        'deactivated' => 'User deactivated.',
        'branch_assigned' => 'Branch assignment updated.',
    ],
];
