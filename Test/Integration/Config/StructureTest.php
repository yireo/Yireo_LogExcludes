<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Integration\Config;

use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Config\Model\Config\Structure\Element\Field;
use Magento\Config\Model\Config\Structure\Element\Section;
use Magento\Framework\Acl\AclResource\ProviderInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\LogExcludes\Config\Backend\Patterns;
use Yireo\LogExcludes\Config\Source\LogLevel;

/**
 * @magentoAppArea adminhtml
 */
final class StructureTest extends TestCase
{
    public function testSectionIsProtectedByOwnAclResource(): void
    {
        $section = Bootstrap::getObjectManager()->get(Structure::class)->getElement('yireo_logexcludes');

        $this->assertInstanceOf(Section::class, $section);
        $this->assertSame('Yireo_LogExcludes::config', $section->getAttribute('resource'));
    }

    public function testAclResourceExists(): void
    {
        $resources = Bootstrap::getObjectManager()->get(ProviderInterface::class)->getAclResources();

        $this->assertContains('Yireo_LogExcludes::config', $this->collectIds($resources));
    }

    public function testFieldsAreOnlyShownInDefaultScope(): void
    {
        foreach (['enabled', 'min_level', 'patterns'] as $fieldId) {
            $field = $this->getField($fieldId);
            $this->assertTrue($field->showInDefault(), $fieldId);
            $this->assertFalse($field->showInWebsite(), $fieldId);
            $this->assertFalse($field->showInStore(), $fieldId);
        }
    }

    public function testFieldModels(): void
    {
        $this->assertSame(Yesno::class, $this->getField('enabled')->getAttribute('source_model'));
        $this->assertSame(LogLevel::class, $this->getField('min_level')->getAttribute('source_model'));
        $this->assertSame(Patterns::class, $this->getField('patterns')->getAttribute('backend_model'));
    }

    public function testFieldsDependOnEnabled(): void
    {
        foreach (['min_level', 'patterns'] as $fieldId) {
            $depends = $this->getField($fieldId)->getAttribute('depends');
            $this->assertSame('1', $depends['fields']['enabled']['value'] ?? null, $fieldId);
        }
    }

    private function getField(string $fieldId): Field
    {
        $field = Bootstrap::getObjectManager()->get(Structure::class)
            ->getElement('yireo_logexcludes/general/' . $fieldId);
        $this->assertInstanceOf(Field::class, $field);

        return $field;
    }

    private function collectIds(array $resources): array
    {
        $ids = [];
        foreach ($resources as $resource) {
            $ids[] = $resource['id'];
            $ids = array_merge($ids, $this->collectIds($resource['children'] ?? []));
        }

        return $ids;
    }
}
