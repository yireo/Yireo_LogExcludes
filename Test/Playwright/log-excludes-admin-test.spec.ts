import {
    test,
    expect,
    configure,
    expectWritten,
    logMessage,
    openConfigSection,
    saveConfigSection,
    RESTRICTED_ADMIN_USER,
} from './lib/log-excludes';

const enabledField = '#yireo_logexcludes_general_enabled';
const minLevelField = '#yireo_logexcludes_general_min_level';
const patternsField = '#yireo_logexcludes_general_patterns';

test.describe('LogExcludes configuration', function () {
    test.beforeEach(async function ({page}) {
        await configure(page, {
            config: {
                'yireo_logexcludes/general/enabled': 0,
                'yireo_logexcludes/general/min_level': 400,
                'yireo_logexcludes/general/patterns': '',
            },
        });
    });

    test('shows the level and patterns only when enabled', async function ({page}) {
        await openConfigSection(page);

        await expect(page.locator(enabledField)).toBeVisible();
        await expect(page.locator(minLevelField)).toBeHidden();
        await expect(page.locator(patternsField)).toBeHidden();

        await page.locator(enabledField).selectOption('1');
        await expect(page.locator(minLevelField)).toBeVisible();
        await expect(page.locator(patternsField)).toBeVisible();
        await expect(page.locator(minLevelField)).toHaveValue('400');
    });

    test('saves normalized patterns that are applied right away', async function ({page}) {
        await openConfigSection(page);
        await page.locator(enabledField).selectOption('1');
        await page.locator(patternsField).fill('  AdminSavedPattern  \n\nAdminSavedPattern\nOtherSavedPattern\n');
        await saveConfigSection(page);

        await expect(page.getByText('You saved the configuration.')).toBeVisible();
        await expect(page.locator(patternsField)).toHaveValue('AdminSavedPattern\nOtherSavedPattern');

        await logMessage(page, 'info', 'Message with AdminSavedPattern');
        await expectWritten(page, false);
    });

    test('rejects a pattern that is too short', async function ({page}) {
        await openConfigSection(page);
        await page.locator(enabledField).selectOption('1');
        await page.locator(patternsField).fill('ValidPattern\nabc');
        await saveConfigSection(page);

        await expect(page.getByText('Exclude pattern "abc" is too short: use at least 6 characters.')).toBeVisible();
        await expect(page.locator(patternsField)).toHaveValue('');
    });

    test('hides the section from an admin without its permission', async function ({page}) {
        await openConfigSection(page, RESTRICTED_ADMIN_USER);

        await expect(page.locator('#username')).toHaveCount(0);
        await expect(page.locator(enabledField)).toHaveCount(0);
        await expect(page.locator(patternsField)).toHaveCount(0);
    });
});
