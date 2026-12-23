import { expect, test } from '@playwright/test';

const records = [
    {
        id: 'challenge-win', mode: 'sudoku', difficulty: 'easy', errors: 0, hintsUsed: 0,
        elapsedSeconds: 95, completedAt: '2026-04-05T00:00:00.000Z', daily: false, versus: false, size: null,
        challenge: { won: true, targetSeconds: 120, targetErrors: 2, targetHints: 1 },
    },
    {
        id: 'challenge-loss', mode: 'binairo', difficulty: 'hard', errors: 3, hintsUsed: 2,
        elapsedSeconds: 400, completedAt: '2026-04-04T12:00:00.000Z', daily: false, versus: false, size: 8,
        challenge: { won: false, targetSeconds: 360, targetErrors: 2, targetHints: 1 },
    },
    {
        id: 'sudoku-easy', mode: 'sudoku', difficulty: 'easy', errors: 2, hintsUsed: 1,
        elapsedSeconds: 120, completedAt: '2026-04-04T00:00:00.000Z', daily: false, versus: false, size: null,
    },
    {
        id: 'binairo-easy', mode: 'binairo', difficulty: 'easy', errors: 1, hintsUsed: 0,
        elapsedSeconds: 240, completedAt: '2026-04-03T00:00:00.000Z', daily: true, versus: false, size: 8,
    },
    {
        id: 'versus-win', mode: 'sudoku', difficulty: 'hard', errors: 1, hintsUsed: 1,
        elapsedSeconds: 300, completedAt: '2026-04-02T00:00:00.000Z', daily: false, versus: true,
        versusPlacement: 1, versusParticipants: 4, size: null,
    },
    {
        id: 'versus-second', mode: 'binairo', difficulty: 'hard', errors: 3, hintsUsed: 2,
        elapsedSeconds: 360, completedAt: '2026-04-01T00:00:00.000Z', daily: false, versus: true,
        versusPlacement: 2, versusParticipants: 4, size: 8,
    },
];

test('statistics show mode breakdowns, Versus and shared challenge results', async ({ page }) => {
    const browserErrors = [];
    page.on('console', (message) => {
        if (message.type() === 'error') browserErrors.push(message.text());
    });
    page.on('pageerror', (error) => browserErrors.push(error.message));
    await page.addInitScript((initialRecords) => {
        localStorage.setItem('gazette:game-statistics:v1', JSON.stringify(initialRecords));
    }, records);

    const response = await page.goto('/statistiques');
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { name: 'Par mode et difficulté' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Difficulté globale' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Statistiques Versus' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Résultats des défis' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Sudoku', exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Binairo', exact: true })).toBeVisible();
    await expect(page.getByText('2 résultats classés')).toBeVisible();
    await expect(page.getByRole('cell', { name: '1re place' })).toBeVisible();
    await expect(page.getByRole('cell', { name: '2e place' })).toBeVisible();
    await expect(page.getByRole('cell', { name: 'Victoire', exact: true })).toBeVisible();
    await expect(page.getByRole('cell', { name: 'Défaite', exact: true })).toBeVisible();

    const headings = await page.locator('h2').allTextContents();
    expect(headings.indexOf('Meilleurs temps')).toBeLessThan(headings.indexOf('Par mode et difficulté'));
    expect(headings.indexOf('Parties récentes')).toBeLessThan(headings.indexOf('Par mode et difficulté'));
    expect(browserErrors).toEqual([]);
});

test('statistics stay hidden until a game is completed', async ({ page }) => {
    await page.addInitScript(() => {
        localStorage.setItem('gazette:game-statistics:v1', '[]');
    });

    const response = await page.goto('/statistiques');
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { name: 'Votre carnet est encore vierge' })).toBeVisible();
    await expect(page.getByRole('region', { name: 'Résumé des résultats' })).toHaveCount(0);
    await expect(page.getByRole('heading', { name: 'Statistiques Versus' })).toHaveCount(0);
});
