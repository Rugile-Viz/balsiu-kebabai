<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
passthru('node tests/menu-browser.mjs',$code);
exit($code);
