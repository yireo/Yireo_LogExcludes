import {test, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const PATTERN = 'LogExcludesPlaywrightPattern';

export type AdminUser = {
    username: string,
    password: string,
    email: string,
    firstname: string,
    lastname: string,
    resources: string[],
};

export const ADMIN_USER: AdminUser = {
    username: 'logexcludes_admin',
    password: process.env.LOGEXCLUDES_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'logexcludes_admin@example.com',
    firstname: 'Log',
    lastname: 'Excludes',
    resources: [
        'Magento_Backend::admin',
        'Magento_Backend::stores',
        'Magento_Backend::stores_settings',
        'Magento_Config::config',
        'Yireo_LogExcludes::config',
    ],
};

export const RESTRICTED_ADMIN_USER: AdminUser = {
    ...ADMIN_USER,
    username: 'logexcludes_restricted',
    email: 'logexcludes_restricted@example.com',
    resources: ADMIN_USER.resources.filter(resource => resource !== 'Yireo_LogExcludes::config'),
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

export async function configure(page: Page, payload: Record<string, any>) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {config: JSON.stringify(payload)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();
    return data.result ?? {};
}

/**
 * Configure the theme and this module; the configure endpoint resets the theme to Magento/luma when `theme` is missing
 */
export async function configureLogExcludes(page: Page, theme: string, config: Record<string, any>) {
    const result = await configure(page, {
        theme,
        config: {
            'yireo_logexcludes/general/enabled': 1,
            'yireo_logexcludes/general/min_level': 400,
            'yireo_logexcludes/general/patterns': PATTERN,
            ...config,
        },
    });

    const themeErrors: string[] = result.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

/**
 * Open the page of the fixture module Yireo_LogExcludesTestFixture, which logs the message and shows whether it was written
 */
export async function logMessage(page: Page, level: string, message: string) {
    const query = new URLSearchParams({level, message, t: Date.now().toString()});
    const response = await page.goto('/logexcludes_test/index/log?' + query.toString());
    expect(response?.status(), 'Fixture module Yireo_LogExcludesTestFixture is installed').toBe(200);
}

export async function expectWritten(page: Page, written: boolean) {
    await expect(page.locator('#logexcludes-test-result')).toHaveAttribute('data-written', written ? '1' : '0');
}

export async function loginAsAdmin(page: Page, user: AdminUser = ADMIN_USER) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(user.username);
    await page.locator('#login').fill(user.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

export async function openConfigSection(page: Page, user: AdminUser = ADMIN_USER) {
    await configure(page, {adminUser: user, config: {'admin/security/use_form_key': 0}});
    await loginAsAdmin(page, user);
    await page.goto(`/${adminPath()}/admin/system_config/edit/section/yireo_logexcludes/`);
}

export async function saveConfigSection(page: Page) {
    await Promise.all([
        page.waitForResponse(response => response.url().includes('/system_config/save')),
        page.locator('#save').click(),
    ]);
}

export {test, expect};
