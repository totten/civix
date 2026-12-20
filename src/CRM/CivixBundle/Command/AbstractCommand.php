<?php
namespace CRM\CivixBundle\Command;

use CRM\CivixBundle\Builder\Info;
use CRM\CivixBundle\UpgradeRequiredException;
use Civix;
use CRM\CivixBundle\Utils\Path;
use CRM\CivixBundle\Utils\Versioning;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractCommand extends Command {

  protected function configure() {
    $this->addOption('yes', NULL, InputOption::VALUE_NONE, '(DEPRECATED) Alias for --no-interaction. All questions confirmed with their default choices.');
  }

  protected function initialize(InputInterface $input, OutputInterface $output) {
    if ($input->hasOption('yes') && $input->getOption('yes')) {
      $output->writeln('<error>ALERT</error>: <comment>The option "--yes" is a deprecated alias. Please use "--no-interaction" or "-n".</comment>');
      // IMHO, `--yes` is a more intuitive name. However, it implies that prompts are boolean, and it's
      // a little ambiguous what it means for multiple-choice questions.
      // By comparison, `--no-interaction` is the standardized name from Symfony Console. It's less ambiguous.
      // But at least
      $input->setOption('no-interaction', TRUE);
      $input->setInteractive(FALSE);
    }
    parent::initialize($input, $output);
  }

  public function run(InputInterface $input, OutputInterface $output): int {
    try {
      \Civix::ioStack()->push($input, $output);
      return parent::run($input, $output);
    }
    catch (UpgradeRequiredException $e) {
      // An expected condition, not a bug: show a plain error instead of a stack-trace.
      \Civix::io()->error($e->getMessage());
      return 1;
    }
    finally {
      \Civix::ioStack()->pop();
    }
  }

  protected function getModuleInfo(&$ctx): Info {
    $basedir = new Path(\CRM\CivixBundle\Application::findExtDir());
    $info = new Info($basedir->string('info.xml'));
    $info->load($ctx);
    $attrs = $info->get()->attributes();
    if ($attrs['type'] != 'module') {
      throw new \RuntimeException('Wrong extension type: ' . $attrs['type']);
    }
    return $info;
  }

  /**
   * @throws \CRM\CivixBundle\UpgradeRequiredException
   */
  protected function assertCurrentFormat() {
    // Note: getModuleInfo() asserts that type is 'module'
    $info = $this->getModuleInfo($ctx);
    $actualVersion = $info->detectFormat();
    $expectedVersion = Civix::upgradeList()->getHeadVersion();
    if (version_compare($actualVersion, $expectedVersion, '<')) {
      throw new UpgradeRequiredException("This extension requires an upgrade for the file-format (current=$actualVersion; expected=$expectedVersion). Please run 'civix upgrade' first.");
    }
  }

  protected function loadCtxInfo(): array {
    $ctx = [];
    $ctx['basedir'] = \CRM\CivixBundle\Application::findExtDir();
    $ctx['type'] = 'module';
    $info = $this->getModuleInfo($ctx);
    return [$ctx, $info];
  }

  protected function recommendCompatibilityBump(InputInterface $input): void {
    if (!$input->isInteractive()) {
      return;
    }

    [$ctx, $info] = $this->loadCtxInfo();
    if ($info->hasMajorVersionPlaceholder()) {
      return;
    }

    $earliestStable = Versioning::getEarliestStableVersion();
    if (!$earliestStable) {
      return;
    }

    $minCompatibility = $info->getCompatibilityVer('MIN');

    if ($minCompatibility === NULL || version_compare($minCompatibility, $earliestStable, '<')) {
      $minText = $minCompatibility ? "set to $minCompatibility which is EOL" : 'undeclared';
      $note = sprintf(
        'This is a good time to bump the minimum compatibility version. It\'s currently %s. The oldest secure release of CiviCRM is %s.',
        $minText,
        $earliestStable
      );
      $this->promptVersionBump($note, $earliestStable, '/^\d+(\.[\w\.\-]+)*$/', function ($answer) {
        Civix::generator()->updateCompatibilityMinimum($answer);
      });
    }
  }

  protected function recommendPhpCompatibilityBump(InputInterface $input): void {
    if (!$input->isInteractive()) {
      return;
    }

    [$ctx, $info] = $this->loadCtxInfo();
    $currentPhpVersions = Info::CURRENT_PHP_VERSIONS;
    $currentPhpStr = implode(', ', $currentPhpVersions);
    $earliestCurrentPhp = $currentPhpVersions[0];
    $latestCurrentPhp = end($currentPhpVersions);

    $declaredVers = $info->getPhpCompatibilityVers();
    $minDeclared = $info->getPhpCompatibilityVer('MIN');
    $maxDeclared = $info->getPhpCompatibilityVer('MAX');

    $needsBump = $minDeclared === NULL
      || version_compare($minDeclared, $earliestCurrentPhp, '<')
      || version_compare($maxDeclared, $latestCurrentPhp, '<');

    if ($needsBump) {
      if ($minDeclared === NULL) {
        $minText = 'undeclared';
      }
      elseif (version_compare($minDeclared, $earliestCurrentPhp, '<')) {
        $minText = 'set to ' . implode(', ', $declaredVers) . ' which is EOL';
      }
      else {
        $minText = 'set to ' . implode(', ', $declaredVers);
      }

      $note = sprintf(
        'This is a good time to bump the PHP compatibility version. It\'s currently %s. The current supported PHP versions are %s.',
        $minText,
        $currentPhpStr
      );
      $this->promptVersionBump($note, $currentPhpStr, '/^\d+(\.[\w\.\-]+)*([,\s]+\d+(\.[\w\.\-]+)*)*$/', function ($answer, $isDefault) use ($currentPhpVersions) {
        $versions = $isDefault ? $currentPhpVersions : preg_split('/[,\s]+/', $answer);
        Civix::generator()->updatePhpCompatibility($versions);
      });
    }
  }

  /**
   * Prompt the user to accept a recommended version or specify a custom one.
   *
   * @param string $note
   * @param string $recommended
   * @param string $versionPattern
   * @param callable $onAccept
   */
  protected function promptVersionBump(string $note, string $recommended, string $versionPattern, callable $onAccept): void {
    $io = Civix::io();
    $io->note($note);
    $questionText = sprintf('Enter a version number to set ("y" to accept %s, "n" to skip) [y/n/x.x]', $recommended);
    $answer = $io->ask($questionText, 'no', function ($value) use ($recommended, $versionPattern) {
      $trimmed = trim((string) $value);
      if (preg_match('/^(y|yes|n|no)$/i', $trimmed) || preg_match($versionPattern, $trimmed)) {
        return $trimmed;
      }
      throw new \RuntimeException(sprintf('Please enter yes, no, or a version number (e.g. %s).', $recommended));
    });

    if (preg_match('/^(y|yes)$/i', $answer)) {
      $onAccept($recommended, TRUE);
    }
    elseif (!preg_match('/^(n|no)$/i', $answer)) {
      $onAccept($answer, FALSE);
    }
  }

}
