<?php
header('Content-Type: application/json');
echo json_encode(array('status' => 400, 'ERROR_NAME' => 'Auto-updater is disabled on this installation.'));
exit();
