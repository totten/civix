<?php

/**
 * Mirror a select list of backports from `civicrm-core:mixin/`.
 */
return [
  'polyfill' => [
    'sha256' => 'fe28125744b6c78a62a3a365253295df0f15b6335cdc8c0e7ad28827625a0fa8',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/4d32ebf95a5214cc5cea8a0d2578cb8d2c511746/mixin/polyfill.php',
    // ^^ This revision was technically merged in 6.0. However, it's basically NFC compared to the prior 5.58-era revision.
    'local' => 'extern/mixin/polyfill.php',
    'provided-by' => '5.45.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'afform-entity-php@1' => [
    'version' => '1.0.0',
    'sha256' => '1f737bc96e019dac459aade88206778cf141c59d322d5aa56c02ee4afb9eb649',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.50.0/mixin/afform-entity-php@1/mixin.php',
    'local' => 'extern/mixin/afform-entity-php@1/mixin.php',
    'provided-by' => '5.50.beta1',
    'minimum' => '5.31', /* See #246. Scanner introduced as global (5.31) then became optional (5.50 mixin). Mixin should be enabled for 5.50 compat, but it's a technical nullop on 5.31. */
  ],
  'ang-php@1' => [
    'version' => '1.0.0',
    'sha256' => '7dc91fab620fc6ba74a5a00347a2d8f39846c97c8cf20cf4291a1002d3d9c245',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.45.3/mixin/ang-php@1/mixin.php',
    'local' => 'extern/mixin/ang-php@1/mixin.php',
    'provided-by' => '5.45.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'case-xml@1' => [
    'version' => '1.0.0',
    'sha256' => '23a4f7d128b286c79acf20598a9017a0fac213115a64504d8f84c2096ce1f490',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.45.3/mixin/case-xml@1/mixin.php',
    'local' => 'extern/mixin/case-xml@1/mixin.php',
    'provided-by' => '5.45.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'entity-types-php@1' => [
    'version' => '1.0.1',
    'sha256' => '6d20aade2bcbc16f502c18a70fb951e9be95bd29d8304841f3a6dde635a52d9f',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/216a9e60ed747f648e9f844543f7b9c95b644ae9/mixin/entity-types-php@1/mixin.php',
    'local' => 'extern/mixin/entity-types-php@1/mixin.php',
    'provided-by' => '6.9',
    'minimum' => '5.45',
  ],
  'entity-types-php@2' => [
    'version' => '2.0.0',
    'sha256' => 'ea98aa9ec3a4ee2c0c2f19cf264f20db344d4d25e2dc714e0ba45cccb1cf6c56',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5d5c59c9453fabf1c3f709c7b8e26c680312d9a8/mixin/entity-types-php@2/mixin.php',
    'local' => 'extern/mixin/entity-types-php@2/mixin.php',
    'provided-by' => '5.73',
    'minimum' => '5.45',
  ],
  'include-path@1' => [
    'version' => '1.0.1',
    'sha256' => '869b4a5a21c2141ea1b453b8f05ed863c8c0b03c9efbcf3f19aefca8de1f2fa6',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/13808b0bfba2b04e45ef414d0c17171c9f8ba94f/mixin/include-path%401/mixin.php',
    'local' => 'extern/mixin/include-path@1/mixin.php',
    'provided-by' => '6.21.alpha1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'menu-xml@1' => [
    'version' => '1.0.0',
    'sha256' => '4f5be44d6764816b22d0a5cdc2e047cfd9ec4acf48e548f82bb20c05db933d0e',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.45.3/mixin/menu-xml@1/mixin.php',
    'local' => 'extern/mixin/menu-xml@1/mixin.php',
    'provided-by' => '5.45.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'mgd-php@1' => [
    'version' => '1.0.0',
    'sha256' => '458fef1ae4b649bae7826bfc9f3b7d55c6a3f577d2eae4cbc1c520c48d6d4d7d',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.45.3/mixin/mgd-php@1/mixin.php',
    'local' => 'extern/mixin/mgd-php@1/mixin.php',
    'provided-by' => '5.45.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'mgd-php@2' => [
    'version' => '2.0.0',
    'sha256' => '842556ce199aee263aaf762c54cf36335649f940cf05b129b135dd2e30091fe1',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/2442175547aa43718bbaa01fbc61fcfa18813e5b/mixin/mgd-php@2/mixin.php',
    'local' => 'extern/mixin/mgd-php@2/mixin.php',
    'provided-by' => '6.9.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'scan-classes@1' => [
    // scan-classes is not meaningful to backport before 5.51 (see 'minimum'). For 5.51-5.62, the backport provides v1.1 (which skips test folders).
    'version' => '1.1.0',
    'sha256' => '830f2b4365f905f6a3bda7d230d97db6a21c3f514d737fed693ac7b7afbaec6e',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5c786e75224fbfa5530662d4c1793d5e4d659c67/mixin/scan-classes@1/mixin.php',
    'local' => 'extern/mixin/scan-classes@1/mixin.php',
    'provided-by' => '5.63',
    'minimum' => '5.51', /* No point in deploying no systems that lack civicrm-core:693067e365915ce280217047009c9e87d70d0719 */
  ],
  'setting-admin@1' => [
    'version' => '1.0.1',
    'sha256' => 'b7b5209c88d07a483886f73f0f709fa510c5c35dc1a3e415cda56eb3ac9b8bf8',
    'remote' => 'file://' . __DIR__ . '/mixin-mods/setting-admin@1.0.1.mixin.php',
    'local' => 'extern/mixin/setting-admin@1/mixin.php',
    'provided-by' => '5.68.beta1',
    'minimum' => '5.27', /* civix ships a special backport from `./mixin-mods/` to provide broader compatibility. Compat may go back further; haven't tested. Mainline has higher requirements. */
  ],
  'setting-php@1' => [
    'version' => '1.1.0',
    'sha256' => '96918ea85701e1ce5ce064c199aea2f34212bb6fe8c9d167755f0d2a1c74da2f',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/8e91f4f96ab9b6e8bb9be69ff6ef7b82ab3d532d/mixin/setting-php@1/mixin.php',
    'local' => 'extern/mixin/setting-php@1/mixin.php',
    'provided-by' => '6.20.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
  'smarty@1' => [
    // Newer variant. Prettier name.
    'version' => '1.0.3',
    'sha256' => 'a10fbe1508383b7a6e038416e4bb2204bcbf0484e9419b759e27985353c15c63',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.74.0/mixin/smarty%401/mixin.php',
    'local' => 'extern/mixin/smarty@1/mixin.php',
    'provided-by' => '5.74',
    'minimum' => '5.27', /* Compat may go back to 5.25; only really tested 5.33 */
  ],
  'smarty-v2@1' => [
    // Original variant. Name was more specific than we actually need.
    'version' => '1.0.3',
    'sha256' => '06b5a9b69289d30221ecb0239c99341a4b661cc1d33ee7c9c48e2722402a2210',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.74.0/mixin/smarty-v2%401/mixin.php',
    'local' => 'extern/mixin/smarty-v2@1/mixin.php',
    'provided-by' => '5.74',
    'minimum' => '5.27', /* Compat may go back to 5.25; only really tested 5.33 */
  ],
  'theme-php@1' => [
    'version' => '1.0.0',
    'sha256' => '2d4bd2442fde152c8f31805ac265c2249d5cf771185f1ac870fd1fcbb18db3ed',
    'remote' => 'https://raw.githubusercontent.com/civicrm/civicrm-core/5.45.3/mixin/theme-php@1/mixin.php',
    'local' => 'extern/mixin/theme-php@1/mixin.php',
    'provided-by' => '5.45.beta1',
    'minimum' => '5.27', /* Compat may go back further; haven't tested */
  ],
];
