<?php

test('guests are redirected to the admin login page', function () {
    $this->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(route('filament.admin.auth.login'));
});

test('the admin login page can be rendered', function () {
    $this->get(route('filament.admin.auth.login'))
        ->assertOk();
});
