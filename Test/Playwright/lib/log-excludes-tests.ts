import {test, expect, configureLogExcludes, logMessage, expectWritten, PATTERN} from './log-excludes';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineLogExcludesTests(theme: string) {
    test('renders the fixture page in the theme', async function ({page}) {
        await configureLogExcludes(page, theme, {});
        await logMessage(page, 'info', 'Other message');

        await expect(page.getByRole('heading', {name: 'LogExcludes Test'})).toBeVisible();
        await expect(page.locator('#logexcludes-test-result')).toContainText('Log record of level INFO was written');
    });

    test('writes a matching message when disabled', async function ({page}) {
        await configureLogExcludes(page, theme, {'yireo_logexcludes/general/enabled': 0});
        await logMessage(page, 'info', `Message with ${PATTERN}`);
        await expectWritten(page, true);
    });

    test('excludes a matching message below the minimum level', async function ({page}) {
        await configureLogExcludes(page, theme, {});
        await logMessage(page, 'info', `Message with ${PATTERN}`);
        await expectWritten(page, false);
        await expect(page.locator('#logexcludes-test-result')).toContainText('Log record of level INFO was excluded');

        await logMessage(page, 'warning', `Message with ${PATTERN}`);
        await expectWritten(page, false);
    });

    test('writes a message that does not match', async function ({page}) {
        await configureLogExcludes(page, theme, {});
        await logMessage(page, 'info', 'Other message');
        await expectWritten(page, true);
    });

    test('writes a matching message at or above the minimum level', async function ({page}) {
        await configureLogExcludes(page, theme, {});
        await logMessage(page, 'error', `Message with ${PATTERN}`);
        await expectWritten(page, true);

        await logMessage(page, 'critical', `Message with ${PATTERN}`);
        await expectWritten(page, true);
    });

    test('excludes a matching critical message when the minimum level is emergency', async function ({page}) {
        await configureLogExcludes(page, theme, {'yireo_logexcludes/general/min_level': 600});
        await logMessage(page, 'critical', `Message with ${PATTERN}`);
        await expectWritten(page, false);
    });

    test('never excludes an emergency message', async function ({page}) {
        await configureLogExcludes(page, theme, {'yireo_logexcludes/general/min_level': 600});
        await logMessage(page, 'emergency', `Message with ${PATTERN}`);
        await expectWritten(page, true);
    });
}
