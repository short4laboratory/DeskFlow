<?php

test('serves the space catalog', function () {
    $response = $this->get(route('spaces.index'));

    $response->assertOk();
});
