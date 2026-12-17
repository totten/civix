<?php

namespace CRM\CivixBundle\Utils;

/**
 * @group unit
 */
class FilesTest extends \PHPUnit\Framework\TestCase {

  private $tempDir;

  public function setUp(): void {
    parent::setUp();
    $this->tempDir = sys_get_temp_dir() . '/civix_test_' . uniqid();
    mkdir($this->tempDir);
    mkdir($this->tempDir . '/excluded-dir');
    file_put_contents($this->tempDir . '/included.php', '');
    file_put_contents($this->tempDir . '/excluded.php', '');
    file_put_contents($this->tempDir . '/excluded-dir/nested.php', '');
  }

  public function tearDown(): void {
    unlink($this->tempDir . '/included.php');
    unlink($this->tempDir . '/excluded.php');
    unlink($this->tempDir . '/excluded-dir/nested.php');
    rmdir($this->tempDir . '/excluded-dir');
    rmdir($this->tempDir);
    parent::tearDown();
  }

  public function testFindFilesWithExcludePattern(): void {
    $this->assertSame(
      [$this->tempDir . '/included.php'],
      Files::findFiles($this->tempDir, '*.php', '~excluded~')
    );
  }

}
