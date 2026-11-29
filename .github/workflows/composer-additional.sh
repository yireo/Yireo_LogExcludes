# The Playwright tests need the fixture module Yireo_LogExcludesTestFixture, which adds a frontend page that logs a message
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Fixture/LogExcludesTestFixture
  composer require -n -- yireo/magento2-log-excludes:@dev yireo/magento2-log-excludes-test-fixture:@dev
  ;;
esac
