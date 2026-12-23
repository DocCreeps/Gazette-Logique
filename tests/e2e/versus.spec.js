import { expect, test } from '@playwright/test';

test('host and guest start a Versus room with the enforced CSP', async ({ browser }) => {
    const browserErrors = [];
    const contexts = [];
    const watchBrowserErrors = (page) => {
        page.on('console', (message) => {
            if (message.type() !== 'error') return;
            browserErrors.push(message.text());
        });
        page.on('pageerror', (error) => browserErrors.push(error.message));
    };

    try {
        const hostContext = await browser.newContext();
        contexts.push(hostContext);
        const host = await hostContext.newPage();
        watchBrowserErrors(host);
        const updates = [];
        host.on('websocket', (socket) => {
            socket.on('framereceived', ({ payload }) => {
                if (typeof payload === 'string' && payload.includes('versus.room.updated')) updates.push(payload);
            });
        });

        const lobbyResponse = await host.goto('/versus');
        expect(lobbyResponse?.status()).toBe(200);
        expect(lobbyResponse?.headers()['content-security-policy']).toContain("default-src 'self'");

        await host.locator('[name="nickname"]').fill('Hote');
        await host.locator('[name="game_mode"]').selectOption('sudoku');
        await host.locator('[name="difficulty"]').selectOption('easy');
        await host.locator('[name="max_players"]').selectOption('3');
        await host.locator('[name="visibility"]').selectOption('private');
        await host.getByRole('button', { name: 'Créer la room' }).click();
        await expect(host).toHaveURL(/\/versus\/[A-Za-z0-9]{12}$/);
        expect(await host.evaluate(() => Boolean(window.Alpine))).toBe(true);
        await expect(host.getByText('En attente', { exact: true })).toBeVisible();

        const roomUrl = host.url();
        await expect(host.locator('[data-versus-invite]')).toHaveValue(roomUrl);

        const guestContext = await browser.newContext();
        contexts.push(guestContext);
        const guest = await guestContext.newPage();
        watchBrowserErrors(guest);
        await guest.goto(roomUrl);
        await guest.locator('form[action$="/join"] [name="nickname"]').fill('Invite');
        await guest.getByRole('button', { name: 'Rejoindre la room' }).click();
        await expect(guest).toHaveURL(roomUrl);

        const thirdContext = await browser.newContext();
        contexts.push(thirdContext);
        const thirdPlayer = await thirdContext.newPage();
        watchBrowserErrors(thirdPlayer);
        await thirdPlayer.goto(roomUrl);
        await thirdPlayer.locator('form[action$="/join"] [name="nickname"]').fill('Troisième');
        await thirdPlayer.getByRole('button', { name: 'Rejoindre la room' }).click();
        await expect(thirdPlayer).toHaveURL(roomUrl);

        await expect(host.getByText('3/3 joueurs', { exact: true })).toBeVisible();
        const startButton = host.getByRole('button', { name: 'Commencer la partie' });
        await expect(startButton).toBeEnabled();
        await startButton.click();
        await expect(host.locator('[data-versus-room-status]')).toHaveText('En cours');
        if (process.env.E2E_REVERB === '1') {
            await expect(host.getByText('Temps réel', { exact: true })).toBeVisible();
            await expect.poll(() => updates.length).toBeGreaterThan(0);
        } else {
            await expect(host.getByText('Synchronisation', { exact: true })).toBeVisible();
        }
        const leaderboard = host.locator('[data-versus-leaderboard]');
        await expect(leaderboard.locator('[data-versus-player]')).toHaveCount(3);
        await expect(leaderboard.locator('[data-player-self]:visible')).toHaveText(['Vous']);
        await expect(leaderboard.locator('[data-versus-player]').filter({ hasText: 'Hote' }).locator('[data-player-self]')).toBeVisible();
        await expect(leaderboard.locator('[data-versus-player]').first().getByText(/complété/i)).toHaveCount(1);
        await expect(leaderboard.locator('[data-versus-player]').first().getByText(/erreur/i)).toHaveCount(1);
        expect(browserErrors).toEqual([]);
    } finally {
        await Promise.all(contexts.map((context) => context.close()));
    }
});
