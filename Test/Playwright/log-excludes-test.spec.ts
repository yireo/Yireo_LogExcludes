import {test, LUMA_THEME} from './lib/log-excludes';
import {defineLogExcludesTests} from './lib/log-excludes-tests';

test.describe('LogExcludes (Luma)', function () {
    defineLogExcludesTests(LUMA_THEME);
});
