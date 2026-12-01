<?php

use App\Models\Addon;

test('returns a successful response', function () {
    Addon::factory()->enabled()->create(['key' => 'ecommerce']);

    $response = $this->get(route('home'));

    $response->assertOk();
});
