<?php

test('statistics page shows counts without listing unfinished grids', function () {
    $this->get(route('stats'))
        ->assertOk()
        ->assertSee('En attente')
        ->assertSee('Abandonnées')
        ->assertSee("x-show=\"statusCount('parked') > 0\"", false)
        ->assertSee("x-show=\"statusCount('abandoned') > 0\"", false)
        ->assertSee('Grilles terminées')
        ->assertSee('Bilan des grilles')
        ->assertSee('Statistiques Versus')
        ->assertSee('Résultats des défis')
        ->assertSeeInOrder([
            'Bilan des grilles',
            'Meilleurs temps',
            'Parties récentes',
            'Par mode et difficulté',
            'Statistiques Versus',
            'Résultats des défis',
        ])
        ->assertDontSee('Gérer les grilles à reprendre')
        ->assertDontSee('recoverableSessions');
});

test('statistics tables are keyboard accessible and adapt to narrow screens', function () {
    $response = $this->get(route('stats'));

    $response->assertOk()
        ->assertSee('focus-visible:outline-stone-900', false)
        ->assertSee('min-w-[700px]', false)
        ->assertSee('scope="col"', false)
        ->assertSee('aria-label="Historique des défis, tableau défilable horizontalement"', false);

    expect(substr_count($response->getContent(), 'role="region"'))->toBe(5)
        ->and(substr_count($response->getContent(), '<caption class="sr-only">'))->toBe(5);
});
