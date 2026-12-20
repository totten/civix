<?php
namespace CRM\CivixBundle\Command;

use Civix;
use CRM\CivixBundle\Builder\Info;
use CRM\CivixBundle\Utils\Files;
use CRM\CivixBundle\Utils\Path;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;

class ReleaseCommand extends AbstractCommand {

  const STAGES = ['alpha', 'beta', 'stable'];

  protected function configure() {
    $this
      ->setName('release')
      ->setDescription('Bump the version and release date in info.xml')
      ->addArgument('version', InputArgument::REQUIRED, 'The new version number, or one of: major, minor, patch')
      ->addOption('date', NULL, InputOption::VALUE_REQUIRED, 'The release date (YYYY-MM-DD)', date('Y-m-d'))
      ->addOption('stage', NULL, InputOption::VALUE_REQUIRED, 'The development stage (' . implode(', ', self::STAGES) . '). Default: guessed from the version')
      ->addOption('skip-checks', NULL, InputOption::VALUE_NONE, 'Skip the pre-flight checks')
      ->setHelp("Prepare info.xml for a new release.

This sets the <version>, <releaseDate> and <develStage> fields.

Examples:
  civix release patch          # 1.2.3 => 1.2.4
  civix release minor          # 1.2.3 => 1.3.0
  civix release major          # 1.2.3 => 2.0.0
  civix release 2.0.0-beta1    # Set an explicit version (develStage=beta)
  civix release patch --date=2025-01-31

When the current version is a pre-release (e.g. 2.0.0-beta1), a bump
drops the suffix, if the result is still higher (e.g. 2.0.0-beta1 => 2.0.0).

Unless --stage is given, develStage is \"alpha\" or \"beta\" if the
version says so, or else \"stable\".

Pre-flight checks:
  Like other commands, this fails if the extension needs \"civix upgrade\".

  Before changing anything, civix warns about likely mistakes (a version
  that is not higher, a git tag that already exists, uncommitted changes,
  or FIXME placeholders) and asks whether to go on. With --no-interaction,
  it stops instead.

  It then offers, as \"civix upgrade\" does, to bump the compatible CiviCRM
  and PHP versions. Use --skip-checks to skip all of this.

Next steps:
  In a git repo, civix then prints the commands to commit and tag the
  release. (It does not run them.) The tag follows the style of the tag for
  the current version, if there is one (e.g. \"1.0.0\", \"v1.0.0\", \"myext-1.0.0\").
");
    parent::configure();
  }

  protected function execute(InputInterface $input, OutputInterface $output): int {
    $io = Civix::io();

    $date = $input->getOption('date');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
      $io->error("Invalid date ($date). Use YYYY-MM-DD.");
      return 1;
    }
    $stage = $input->getOption('stage');
    if ($stage !== NULL && !in_array($stage, self::STAGES, TRUE)) {
      $io->error("Invalid stage ($stage). Use one of: " . implode(', ', self::STAGES));
      return 1;
    }

    // Like other commands, refuse to work on an extension that needs "civix upgrade".
    $this->assertCurrentFormat();

    $basedir = new Path(\CRM\CivixBundle\Application::findExtDir());
    [$ctx, $info] = $this->loadCtxInfo();
    $oldVersion = (string) $info->get()->version;
    try {
      $newVersion = static::resolveVersion($oldVersion, $input->getArgument('version'));
    }
    catch (\InvalidArgumentException $e) {
      $io->error($e->getMessage());
      return 1;
    }
    $stage = $stage ?? static::guessStage($newVersion);
    $isGit = $this->isGitRepo($basedir);
    $tag = $isGit ? $this->findTagPrefix($basedir, $oldVersion, [$ctx['fullName'], $ctx['mainFile']]) . $newVersion : NULL;

    if (!$input->getOption('skip-checks')) {
      $warnings = $this->findWarnings($info, $basedir, $oldVersion, $newVersion, $tag);
      if ($warnings) {
        $io->warning($warnings);
        if (!$io->confirm(sprintf('Release version %s anyway?', $newVersion), FALSE)) {
          $io->writeln('Release cancelled. info.xml was not changed.');
          return 1;
        }
      }

      // Same as "civix upgrade": offer to raise the minimum CiviCRM and PHP versions.
      $this->recommendCompatibilityBump($input);
      $this->recommendPhpCompatibilityBump($input);
    }

    // The bumps above may have rewritten info.xml, so load it again.
    [$ctx, $info] = $this->loadCtxInfo();
    $xml = $info->get();
    static::setField($xml, 'version', $newVersion);
    static::setField($xml, 'releaseDate', $date);
    static::setField($xml, 'develStage', $stage);
    $info->save($ctx, $output);

    $output->writeln(sprintf('<info>Version %s => %s</info> (releaseDate: %s, develStage: %s)', $oldVersion ?: '(none)', $newVersion, $date, $stage));

    // civix does not write to git, but it can save some typing.
    if ($isGit) {
      $output->writeln([
        '',
        'Next steps:',
        sprintf('  git commit -m %s %s', static::shellQuote("Release $tag"), static::shellQuote(Files::relativize($basedir->string('info.xml')))),
        sprintf('  git tag %s', static::shellQuote($tag)),
      ]);
    }
    return 0;
  }

  /**
   * @return string[]
   *   Problems that suggest the release is a mistake.
   */
  protected function findWarnings(Info $info, Path $basedir, string $oldVersion, string $newVersion, ?string $tag): array {
    $warnings = [];

    if (preg_match('/^\d/', $oldVersion) && version_compare($newVersion, $oldVersion, '<=')) {
      $warnings[] = sprintf('The new version (%s) is not higher than the current version (%s).', $newVersion, $oldVersion);
    }

    $fixmes = [];
    foreach (['description', 'license', 'authors/author/name', 'authors/author/email', 'maintainer/author', 'maintainer/email', 'urls/url'] as $xpath) {
      foreach ($info->get()->xpath($xpath) as $node) {
        if (stripos((string) $node, 'FIXME') !== FALSE) {
          $fixmes[] = $xpath;
        }
      }
    }
    if ($fixmes) {
      $warnings[] = sprintf('info.xml has FIXME placeholders in: %s', implode(', ', array_unique($fixmes)));
    }

    if ($tag !== NULL) {
      // Only look at the extension's own folder. The repo may hold other extensions too.
      if ($this->git($basedir, ['status', '--porcelain', '--', '.']) !== '') {
        $warnings[] = 'The extension has uncommitted changes. You may want to commit (or stash) them before you release.';
      }
      foreach (array_unique([$tag, $newVersion, "v$newVersion"]) as $candidate) {
        if ($this->git($basedir, ['tag', '--list', $candidate]) !== '') {
          $warnings[] = sprintf('The git tag "%s" already exists.', $candidate);
        }
      }
    }

    return $warnings;
  }

  /**
   * Find how this repo names its release tags, by looking for a tag of the current version.
   *
   * @return string
   *   The prefix to put before the version. Ex: '', 'v', 'myext-'
   */
  protected function findTagPrefix(Path $basedir, string $oldVersion, array $names): string {
    if ($oldVersion === '') {
      return '';
    }
    $tags = $this->git($basedir, ['tag', '--list', '*' . $oldVersion]);
    return static::pickTagPrefix($tags ? explode("\n", $tags) : [], $oldVersion, $names);
  }

  /**
   * @param string[] $tags
   *   Ex: ['1.0.0', 'v1.0.0', 'myext-1.0.0', 'other-1.0.0']
   * @param string $oldVersion
   *   Ex: '1.0.0'
   * @param string[] $names
   *   Names of this extension, to recognize its tags in a repo of several extensions.
   *   Ex: ['org.example.myext', 'myext']
   * @return string
   *   Ex: '', 'v', 'myext-'
   */
  public static function pickTagPrefix(array $tags, string $oldVersion, array $names): string {
    $prefixes = [];
    foreach ($tags as $tag) {
      $tag = trim($tag);
      if (substr($tag, -strlen($oldVersion)) !== $oldVersion) {
        continue;
      }
      $prefix = substr($tag, 0, -strlen($oldVersion));
      // Ex: '', 'v', 'myext-', 'myext-v', 'myext/'. (But not '2.' from '2.1.0' when the version is '1.0'.)
      if (preg_match('/^(.*[-_\/@])?v?$/', $prefix)) {
        $prefixes[] = $prefix;
      }
    }
    foreach ($prefixes as $prefix) {
      foreach (array_filter($names) as $name) {
        if (stripos($prefix, $name) !== FALSE) {
          return $prefix;
        }
      }
    }
    if (count($prefixes) === 1) {
      return $prefixes[0];
    }
    foreach (['', 'v'] as $common) {
      if (in_array($common, $prefixes, TRUE)) {
        return $common;
      }
    }
    return '';
  }

  public static function shellQuote(string $value): string {
    return preg_match('/^[\w.\/@:+-]+$/', $value) ? $value : escapeshellarg($value);
  }

  protected function isGitRepo(Path $basedir): bool {
    return $this->git($basedir, ['rev-parse', '--is-inside-work-tree']) === 'true';
  }

  /**
   * @return string|null
   *   The trimmed output, or NULL if git failed.
   */
  protected function git(Path $basedir, array $args): ?string {
    $process = new Process(array_merge(['git'], $args), $basedir->string());
    $process->run();
    return $process->isSuccessful() ? trim($process->getOutput()) : NULL;
  }

  /**
   * @param string $oldVersion
   *   The current version. Ex: '1.2.3', '1.2', '2.0.0-beta1'
   * @param string $request
   *   A keyword ('major', 'minor', 'patch') or an explicit version.
   * @return string
   */
  public static function resolveVersion(string $oldVersion, string $request): string {
    if (!in_array($request, ['major', 'minor', 'patch'], TRUE)) {
      if (!preg_match('/^\d+(\.\d+)*([-.+~]?[0-9A-Za-z.+~-]+)?$/', $request)) {
        throw new \InvalidArgumentException("Invalid version ($request)");
      }
      return $request;
    }

    if (!preg_match('/^(\d+)(?:\.(\d+))?(?:\.(\d+))?(.*)$/', $oldVersion, $m)) {
      throw new \InvalidArgumentException("Cannot bump the current version ($oldVersion). Give an explicit version instead.");
    }
    $parts = [(int) $m[1], (int) ($m[2] ?? 0), (int) ($m[3] ?? 0)];
    // Keep the number of parts the extension uses (e.g. "1.2"), but "patch" needs all three.
    $count = count(array_filter([$m[1], $m[2] ?? '', $m[3] ?? ''], 'strlen'));
    $isPrerelease = ($m[4] ?? '') !== '';

    switch ($request) {
      case 'major':
        if (!($isPrerelease && $parts[1] === 0 && $parts[2] === 0)) {
          $parts = [$parts[0] + 1, 0, 0];
        }
        break;

      case 'minor':
        if (!($isPrerelease && $parts[2] === 0)) {
          $parts = [$parts[0], $parts[1] + 1, 0];
        }
        $count = max($count, 2);
        break;

      case 'patch':
        if (!$isPrerelease) {
          $parts[2]++;
          $count = 3;
        }
        break;
    }

    return implode('.', array_slice($parts, 0, $count));
  }

  public static function guessStage(string $version): string {
    if (preg_match('/alpha|dev/i', $version)) {
      return 'alpha';
    }
    if (preg_match('/beta|rc/i', $version)) {
      return 'beta';
    }
    return 'stable';
  }

  private static function setField(\SimpleXMLElement $xml, string $field, string $value): void {
    if (isset($xml->{$field})) {
      $xml->{$field}[0] = $value;
    }
    else {
      $xml->addChild($field, $value);
    }
  }

}
