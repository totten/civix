<?php

namespace CRM\CivixBundle;

/**
 * The extension uses an old civix format. The user should run "civix upgrade" first.
 *
 * This is an expected condition (not a bug), so commands report it as a plain error.
 */
class UpgradeRequiredException extends \RuntimeException {
}
