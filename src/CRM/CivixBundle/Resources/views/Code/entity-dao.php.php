<?php
echo "<" . "?php\n";
if ($classNamespaceDecl) {
  echo "$classNamespaceDecl\n\n";
}
?>

/**
 * DAO stub provides compatibility. It is not intended to be modified in a
 * substantive way. Property annotations may be added, but are not required.
<?php
foreach ($properties as $propName => $propType) {
  echo " * @property $propType \$$propName\n";
}
?> */
class <?php echo $className ?> extends <?php echo $daoBaseClass; ?> {

}
