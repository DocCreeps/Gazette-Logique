import { expect, test } from '@playwright/test';

const solvedSudoku = '534678912672195348198342567859761423426853791713924856961537284287419635345286179';

test('shared challenge ranking sits beside the grid and shows the final comparison', async ({ page }) => {
    const puzzle = `0${solvedSudoku.slice(1)}`;
    const response = await page.goto(`/sudoku?grid=${puzzle}&defi=60-0-0-easy`);

    expect(response?.status()).toBe(200);
    const leaderboard = page.getByRole('region', { name: 'Classement du défi' });
    await expect(leaderboard).toBeVisible();
    await expect(page.locator('[role="note"]')).toHaveCount(0);
    const boardBox = await page.locator('.aspect-square').boundingBox();
    const leaderboardBox = await leaderboard.boundingBox();
    expect(leaderboardBox.x).toBeGreaterThan(boardBox.x + boardBox.width);
    await expect(leaderboard.locator('[data-challenge-rank]')).toHaveCount(2);

    await page.locator('.aspect-square .grid.grid-cols-9.grid-rows-9 button').first().click();
    await page.keyboard.press('5');

    await expect(page.getByRole('heading', { name: 'Vous avez battu le score !' })).toBeVisible();
    await expect(leaderboard.locator('[data-challenge-rank]').first()).toContainText('Vous');
    await expect(page.getByText('Score du créateur', { exact: true })).toBeVisible();
    await expect(page.getByRole('status')).toContainText('Victoire');
});
