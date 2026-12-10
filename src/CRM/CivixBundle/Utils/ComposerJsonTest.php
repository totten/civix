<?php

namespace CRM\CivixBundle\Utils;

use CRM\CivixBundle\Builder\Info;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * @group unit
 */
class ComposerJsonTest extends \PHPUnit\Framework\TestCase {

  private string $tmpDir;

  protected function setUp(): void {
    parent::setUp();
    $this->tmpDir = sys_get_temp_dir() . '/civix-composer-test-' . uniqid('', TRUE);
    mkdir($this->tmpDir, 0777, TRUE);
  }

  protected function tearDown(): void {
    if (is_dir($this->tmpDir)) {
      foreach (glob($this->tmpDir . '/*') as $file) {
        @unlink($file);
      }
      @rmdir($this->tmpDir);
    }
    parent::tearDown();
  }

  public function getBumpConstraintExamples(): array {
    return [
      ['>=5.82', '6.4', '>=6.4'],
      ['>= 5.82', '6.4', '>= 6.4'],
      ['^5.82', '6.4', '^6.4'],
      ['~5.82', '6.4', '~6.4'],
      ['>5.82', '6.4', '>6.4'],
      ['5.82', '6.4', '6.4'],
      ['>=5.82.0', '6.4', '>=6.4'],
      ['>=6.4', '6.4', '>=6.4'],
      ['>=6.5', '6.4', '>=6.5'],
      ['>=6.4.1', '6.4', '>=6.4.1'],
      ['*', '6.4', '*'],
      ['dev-master', '6.4', 'dev-master'],
      ['>=5.82 <7.0', '6.4', '>=5.82 <7.0'],
    ];
  }

  /**
   * @dataProvider getBumpConstraintExamples
   */
  public function testBumpConstraint(string $input, string $newMin, string $expected): void {
    $this->assertSame($expected, ComposerJson::bumpConstraint($input, $newMin));
  }

  public function testMissingFileReturnsFalse(): void {
    $this->assertFalse(ComposerJson::raiseCompatibilityMinimum($this->tmpDir . '/composer.json', '6.4'));
  }

  public function testInvalidJsonReturnsFalse(): void {
    $path = $this->tmpDir . '/composer.json';
    file_put_contents($path, '{invalid json');
    $this->assertFalse(ComposerJson::raiseCompatibilityMinimum($path, '6.4'));
    $this->assertSame('{invalid json', file_get_contents($path));
  }

  public function testRaiseCompatibilityMinimumUpdatesCorePackagesAndPreservesFormat(): void {
    $path = $this->tmpDir . '/composer.json';
    $original = [
      'name' => 'unit/test',
      'type' => 'civicrm-ext',
      'authors' => [
        [
          'name' => 'Unit Test Ext',
        ],
      ],
      'config' => [
        'platform' => new \stdClass(),
      ],
      'require' => [
        'php' => '^8.2',
        'civicrm/civicrm-core' => '>=5.82',
        'civicrm/civicrm-packages' => '>=5.89',
        'civicrm/composer-compile-plugin' => '~0.18',
      ],
      'require-dev' => [
        'civicrm/civicrm-core' => '>=5.80',
      ],
    ];
    file_put_contents($path, json_encode($original, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

    $modified = ComposerJson::raiseCompatibilityMinimum($path, '6.4');
    $this->assertTrue($modified);

    $raw = file_get_contents($path);
    $this->assertStringContainsString('"platform": {}', $raw);
    $this->assertStringContainsString('Unit Test Ext', $raw);
    $this->assertStringNotContainsString('https:\\/\\/www.systopia.de', $raw);

    $decoded = json_decode($raw, FALSE);
    $this->assertSame('^8.2', $decoded->require->php);
    $this->assertSame('>=6.4', $decoded->require->{'civicrm/civicrm-core'});
    $this->assertSame('>=6.4', $decoded->require->{'civicrm/civicrm-packages'});
    $this->assertSame('~0.18', $decoded->require->{'civicrm/composer-compile-plugin'});
    $this->assertSame('>=6.4', $decoded->{'require-dev'}->{'civicrm/civicrm-core'});
  }

  public function testAlreadyCurrentReturnsFalseAndDoesNotRewrite(): void {
    $path = $this->tmpDir . '/composer.json';
    $raw = "{\n    \"require\": {\n        \"civicrm/civicrm-core\": \">=6.5\",\n        \"civicrm/civicrm-packages\": \">=6.5\"\n    }\n}\n";
    file_put_contents($path, $raw);

    $this->assertFalse(ComposerJson::raiseCompatibilityMinimum($path, '6.4'));
    $this->assertSame($raw, file_get_contents($path));
  }

  public function testInfoSaveSyncsComposerJson(): void {
    $infoPath = $this->tmpDir . '/info.xml';
    $composerPath = $this->tmpDir . '/composer.json';

    file_put_contents($infoPath, <<<XML
<?xml version="1.0"?>
<extension key="org.example.test" type="module">
  <file>test</file>
  <name>Test</name>
  <compatibility>
    <ver>5.82</ver>
  </compatibility>
</extension>
XML
    );

    file_put_contents($composerPath, json_encode([
      'name' => 'example/org.example.test',
      'require' => [
        'civicrm/civicrm-core' => '>=5.82',
        'civicrm/civicrm-packages' => '>=5.82',
      ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

    $ctx = [];
    $info = new Info($infoPath);
    $info->load($ctx);
    $info->raiseCompatibilityMinimum('6.4');

    $output = new BufferedOutput();
    $info->save($ctx, $output);

    $xml = simplexml_load_file($infoPath);
    $this->assertSame('6.4', (string) $xml->compatibility->ver);

    $composer = json_decode(file_get_contents($composerPath), FALSE);
    $this->assertSame('>=6.4', $composer->require->{'civicrm/civicrm-core'});
    $this->assertSame('>=6.4', $composer->require->{'civicrm/civicrm-packages'});
    $this->assertStringContainsString('composer.json', $output->fetch());
  }

}
