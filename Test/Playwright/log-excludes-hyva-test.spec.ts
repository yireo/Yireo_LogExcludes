import {test, HYVA_THEME} from './lib/log-excludes';
import {defineLogExcludesTests} from './lib/log-excludes-tests';

test.describe('LogExcludes (Hyva)', function () {
    defineLogExcludesTests(HYVA_THEME);
});
