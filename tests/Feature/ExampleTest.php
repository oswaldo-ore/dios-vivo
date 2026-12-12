<?php

it('redirects the root URL to the admin area', function () {
    $this->get('/')->assertRedirect('admin/');
});
