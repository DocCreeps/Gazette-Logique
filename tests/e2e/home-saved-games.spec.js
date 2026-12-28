import { expect, test } from '@playwright/test';

const sessions = [
    {
        id: 'solo:sudoku:e2e', mode: 'sudoku', status: 'parked', route: '/sudoku',
        puzzle: '0'.repeat(81), solution: '1'.repeat(81), cells: '0'.repeat(81),
        elapsedSeconds: 12, mistakes: 0, hintsUsed: 0, updatedAt: 2,
    },
    {
        id: 'solo:binairo:e2e', mode: 'binairo', status: 'parked', route: '/binairo', size: 6,
        puzzle: '.'.repeat(36), solution: '01'.repeat(18), cells: '.'.repeat(36),
        elapsedSeconds: 24, mistakes: 1, hintsUsed: 0, updatedAt: 1,
    },
];

test('mobile deletion confirms each grid and keeps the alert after the last one', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.addInitScript((initialSessions) => {
        localStorage.setItem('gazette:game-sessions:v1', JSON.stringify(initialSessions));
    }, sessions);

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { name: 'Mes grilles à reprendre' })).toBeVisible();

    for (const mode of ['Sudoku', 'Binairo']) {
        await page.getByRole('button', { name: `Supprimer la grille ${mode}` }).click();
        const dialog = page.getByRole('alertdialog', { name: 'Supprimer cette grille ?' });
        await expect(dialog).toBeVisible();
        await expect(dialog.getByRole('button', { name: 'Annuler' })).toBeFocused();

        const confirmBounds = await dialog.getByRole('button', { name: 'Supprimer la grille' }).boundingBox();
        expect(confirmBounds?.width).toBeGreaterThan(300);
        await dialog.getByRole('button', { name: 'Supprimer la grille' }).click();
        await expect(page.getByText('Grille supprimée et ajoutée aux grilles abandonnées.')).toBeVisible();
    }

    await expect(page.getByRole('heading', { name: 'Mes grilles à reprendre' })).toBeHidden();
    expect(await page.evaluate(() => Number(localStorage.getItem('gazette:game-sessions:discarded')))).toBe(2);
    expect(await page.evaluate(() => JSON.parse(localStorage.getItem('gazette:game-sessions:v1') || '[]'))).toEqual([]);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
});
