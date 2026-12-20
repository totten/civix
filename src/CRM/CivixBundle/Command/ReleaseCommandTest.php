<?php

namespace CRM\CivixBundle\Command;

/**
 * @group unit
 */
class ReleaseCommandTest extends \PHPUnit\Framework\TestCase {

  public function getVersionExamples(): array {
    return [
      // [$oldVersion, $request, $expectVersion]
      ['1.2.3', 'patch', '1.2.4'],
      ['1.2.3', 'minor', '1.3.0'],
      ['1.2.3', 'major', '2.0.0'],
      ['1.2', 'patch', '1.2.1'],
      ['1.2', 'minor', '1.3'],
      ['1.2', 'major', '2.0'],
      ['1', 'minor', '1.1'],
      ['2.0.0-beta1', 'patch', '2.0.0'],
      ['2.0.0-beta1', 'minor', '2.0.0'],
      ['2.0.0-beta1', 'major', '2.0.0'],
      ['2.1.1-beta1', 'patch', '2.1.1'],
      ['2.1.1-beta1', 'minor', '2.2.0'],
      ['2.1.1-beta1', 'major', '3.0.0'],
      ['2.0-alpha', 'major', '2.0'],
      ['1.2.3', '3.0.0-rc1', '3.0.0-rc1'],
      ['1.2.3', '4.5', '4.5'],
      ['FIXME', '1.0.0', '1.0.0'],
    ];
  }

  /**
   * @dataProvider getVersionExamples
   */
  public function testResolveVersion(string $oldVersion, string $request, string $expectVersion): void {
    $this->assertEquals($expectVersion, ReleaseCommand::resolveVersion($oldVersion, $request));
  }

  public function getInvalidExamples(): array {
    return [
      ['1.2.3', 'banana'],
      ['1.2.3', '1.2 3'],
      ['FIXME', 'patch'],
    ];
  }

  /**
   * @dataProvider getInvalidExamples
   */
  public function testResolveVersionInvalid(string $oldVersion, string $request): void {
    $this->expectException(\InvalidArgumentException::class);
    ReleaseCommand::resolveVersion($oldVersion, $request);
  }

  public function getStageExamples(): array {
    return [
      ['1.0.0', 'stable'],
      ['1.0.0-alpha2', 'alpha'],
      ['1.0.0-dev', 'alpha'],
      ['1.0.0-beta1', 'beta'],
      ['1.0.0-RC1', 'beta'],
    ];
  }

  /**
   * @dataProvider getStageExamples
   */
  public function testGuessStage(string $version, string $expectStage): void {
    $this->assertEquals($expectStage, ReleaseCommand::guessStage($version));
  }

  public function getTagPrefixExamples(): array {
    return [
      // [$tags, $oldVersion, $expectPrefix]
      [[], '1.0.0', ''],
      [['1.0.0'], '1.0.0', ''],
      [['v1.0.0'], '1.0.0', 'v'],
      [['myext-1.0.0'], '1.0.0', 'myext-'],
      [['otherext-1.0.0', 'myext-v1.0.0'], '1.0.0', 'myext-v'],
      [['org.example.myext/1.0.0', 'otherext/1.0.0'], '1.0.0', 'org.example.myext/'],
      [['otherext-1.0.0'], '1.0.0', 'otherext-'],
      [['otherext-1.0.0', 'v1.0.0'], '1.0.0', 'v'],
      [['1.0.0', 'v1.0.0'], '1.0.0', ''],
      // Not a tag of version 1.0
      [['2.1.0'], '1.0', ''],
      [['v2.1.0', 'v1.0'], '1.0', 'v'],
    ];
  }

  /**
   * @dataProvider getTagPrefixExamples
   */
  public function testPickTagPrefix(array $tags, string $oldVersion, string $expectPrefix): void {
    $this->assertSame($expectPrefix, ReleaseCommand::pickTagPrefix($tags, $oldVersion, ['org.example.myext', 'myext']));
  }

  public function testShellQuote(): void {
    $this->assertSame('v1.0.0', ReleaseCommand::shellQuote('v1.0.0'));
    $this->assertSame('info.xml', ReleaseCommand::shellQuote('info.xml'));
    $this->assertSame("'Release 1.0.0'", ReleaseCommand::shellQuote('Release 1.0.0'));
  }

}
