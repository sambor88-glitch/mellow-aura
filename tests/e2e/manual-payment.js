import { expect } from '@playwright/test';

// The shop has no payment operator (MA-359): the customer sends the money herself, by BLIK to Kasia's phone
// or by a transfer, and Kasia marks it in the panel. The number comes from E2eSeeder.

export const BLIK_PHONE = '600 100 200';

/** Chooses BLIK to phone in the shop's checkout or on a payment page. */
export async function chooseBlikToPhone(page) {
    await page.locator('input[name="payment_method"][value="blik_phone"]').check({ force: true });
}

/** Kasia, signed in, opens the order and marks that the money came. */
export async function confirmPayment(page, orderNumber) {
    await page.goto(`/panel/zamowienia/${orderNumber}`, { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: 'Wpłata doszła' }).click();
    await page.getByRole('button', { name: 'Tak, opłacone' }).click();
    await expect(page.getByRole('button', { name: 'Wpłata doszła' })).toHaveCount(0);
    await expect(page.locator('main')).toContainText('Opłacone');
}
