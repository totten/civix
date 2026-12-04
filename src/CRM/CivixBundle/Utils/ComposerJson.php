<?php

namespace CRM\CivixBundle\Utils;

class ComposerJson {

  const CORE_PACKAGES = [
    'civicrm/civicrm-core',
    'civicrm/civicrm-packages',
  ];

  const REQUIRE_SECTIONS = [
    'require',
    'require-dev',
  ];

  /**
   * Raise the minimum CiviCRM core compatibility version in a composer.json file.
   *
   * @param string $filePath
   *   Path to composer.json.
   * @param string $newMin
   *   New minimum CiviCRM version (e.g. '6.4').
   * @return bool
   *   TRUE if the file existed and was modified, FALSE otherwise.
   */
  public static function raiseCompatibilityMinimum(string $filePath, string $newMin): bool {
    if (!file_exists($filePath)) {
      return FALSE;
    }

    $raw = file_get_contents($filePath);
    if ($raw === FALSE) {
      return FALSE;
    }

    // Decode as objects (not associative arrays) so empty JSON objects like {}
    // are preserved rather than converted to [].
    $data = json_decode($raw, FALSE);
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($data)) {
      return FALSE;
    }

    $modified = FALSE;
    foreach (self::REQUIRE_SECTIONS as $section) {
      if (!isset($data->$section) || !is_object($data->$section)) {
        continue;
      }
      foreach (self::CORE_PACKAGES as $package) {
        if (!isset($data->$section->$package) || !is_string($data->$section->$package)) {
          continue;
        }
        $current = $data->$section->$package;
        $updated = self::bumpConstraint($current, $newMin);
        if ($updated !== $current) {
          $data->$section->$package = $updated;
          $modified = TRUE;
        }
      }
    }

    if (!$modified) {
      return FALSE;
    }

    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($encoded === FALSE) {
      return FALSE;
    }

    file_put_contents($filePath, $encoded . "\n");
    return TRUE;
  }

  /**
   * Bump a simple Composer version constraint if its version is lower than $newMin.
   *
   * @param string $constraint
   *   Existing constraint (e.g. '>=5.82', '^5.82').
   * @param string $newMin
   *   New minimum version (e.g. '6.4').
   * @return string
   *   Updated constraint, or the original constraint if no bump is needed.
   */
  public static function bumpConstraint(string $constraint, string $newMin): string {
    if (preg_match('/^((?:>=|>|\^|~)\s*)?(\d+(?:\.\d+)*)$/', trim($constraint), $matches)) {
      $prefix = $matches[1] ?? '';
      $existingVer = $matches[2];
      if (version_compare($existingVer, $newMin, '<')) {
        return $prefix . $newMin;
      }
    }
    return $constraint;
  }

}
