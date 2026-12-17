<?php

namespace E2E;

class NavigationMenuHelperTest extends \PHPUnit\Framework\TestCase {

  use CivixProjectTestTrait;

  public static $key = 'civix_navigationhelper';

  public function setUp(): void {
    chdir(static::getWorkspacePath());
    static::cleanDir(static::getKey());
    $this->civixGenerateModule(static::getKey());
    chdir(static::getKey());
  }

  public function testHelperNameInCommentIsRetained(): void {
    $helper = '_civix_navigationhelper_civix_insert_navigation_menu';
    file_put_contents('navigation.php', "<?php\n// $helper is mentioned here\n");

    $this->civixUpgrade();

    $content = file_get_contents('civix_navigationhelper.civix.php');
    $this->assertStringContainsString("function $helper(", $content);
  }

  public function testUsedHelperIsRetained(): void {
    $helper = '_civix_navigationhelper_civix_insert_navigation_menu';
    file_put_contents('navigation.php', "<?php\nfunction civicrm_navigationMenu(&\$menu): void {\n  $helper(\$menu, 'root', ['name' => 'Example']);\n}\n");

    $this->civixUpgrade();

    $content = file_get_contents('civix_navigationhelper.civix.php');
    $this->assertStringContainsString("function $helper(", $content);
  }

  public function testUsedHelperIsRemoved(): void {
    $helper = '_civix_navigationhelper_civix_insert_navigation_menu';
    $wrongHelper = "wrong$helper";
    file_put_contents('navigation.php', "<?php\nfunction civicrm_navigationMenu(&\$menu): void {\n  $wrongHelper(\$menu, 'root', ['name' => 'Example']);\n}\n");

    $this->civixUpgrade();

    $content = file_get_contents('civix_navigationhelper.civix.php');
    $this->assertStringNotContainsString("function $helper(", $content);
  }

}
