<?php

test('the legal pages are reachable and linked from the footer', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee(route('legal.mentions'))
        ->assertSee(route('legal.privacy'));

    $this->get('/mentions-legales')->assertOk()->assertSee('Hostinger International Ltd');
    $this->get('/confidentialite')->assertOk()->assertSee('CNIL');
});
