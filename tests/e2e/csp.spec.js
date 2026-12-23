import { expect, test } from '@playwright/test';

// The server runs with CSP_MODE=enforce (playwright.config.js). Alpine's CSP build and the policy must let every page
// render without a violation, an unsupported expression or a missing helper: any of them shows up in the console.
const pages = ['/', '/sudoku', '/binairo', '/sudoku/du-jour', '/binairo/du-jour', '/sudoku/grille/hard-48213', '/binairo/grille/6-easy-1', '/solveur', '/statistiques', '/versus'];

const problem = /Content Security Policy|Refused to|CSP Parser Error|Alpine Expression Error|Undefined variable|is not defined|Cannot read propert/i;

for (const path of pages) {
    test(`${path} renders with no CSP violation or Alpine expression error`, async ({ page }) => {
        const problems = [];

        page.on('console', (message) => {
            if (['error', 'warning'].includes(message.type()) && problem.test(message.text())) problems.push(message.text());
        });
        page.on('pageerror', (error) => problems.push(error.message));
        await page.addInitScript(() => {
            document.addEventListener('securitypolicyviolation', (event) => {
                console.error(`Content Security Policy violation: ${event.violatedDirective} ${event.blockedURI}`);
            });
        });

        const response = await page.goto(path);
        expect(response?.status()).toBeLessThan(400);

        const policy = response?.headers()['content-security-policy'] ?? '';
        expect(policy).toContain("script-src 'self'");
        expect(policy).not.toContain('unsafe-eval');
        expect(policy).not.toMatch(/script-src[^;]*unsafe-inline/);

        if (path === '/sudoku/grille/hard-48213') await expect(page.getByText('#048213', { exact: true })).toBeVisible();
        if (path === '/binairo/grille/6-easy-1') await expect(page.getByText('#1', { exact: true })).toBeVisible();
        await page.waitForLoadState('networkidle');
        expect(problems).toEqual([]);
    });
}
