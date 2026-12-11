# Read log-exclude configuration at default scope

- Date: 2026-12-11
- Status: Accepted

## Context
`Yireo\LogExcludes\Config\Config` was changed to read its values with `ScopeInterface::SCOPE_STORE`. The configuration
is read by `Yireo\LogExcludes\Util\MessageMatcher`, which is called from the plugin on
`Magento\Framework\Logger\Monolog::addRecord()`. That plugin also runs during `bin/magento setup:install`. A store-scope
read without a store code asks the store manager for the current store before any store or website exists. As a result,
`Magento\Store\Model\WebsiteRepository` caches an empty website list. The schema patch
`Magento\InventorySales\Setup\Patch\Schema\InitializeWebsiteDefaultSock` then fails with "The default website isn't
defined" and the installation aborts.

## Decision
All reads in `Config::isEnabled()`, `Config::getMinimumLevel()` and `Config::getPatterns()` now pass
`ScopeConfigInterface::SCOPE_TYPE_DEFAULT` explicitly. The settings can only be configured at default scope
(`etc/adminhtml/system.xml` has `showInWebsite="0"` and `showInStore="0"`), so a store scope adds nothing. A default-scope
read never touches the store manager, which keeps a logger plugin safe to run during installation and upgrades.

## Consequences
- Backward compatibility: none; values configured at default scope behave as before.
- Configuration: store-scope or website-scope values for `yireo_logexcludes/general/*` (only possible via CLI or
  direct database edits) are ignored.
- Behavior: `setup:install` works again with this module enabled.
