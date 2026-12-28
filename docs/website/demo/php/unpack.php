<?php

/**
 * Unpacks AgenDAV. Runs first when the demo starts.
 */
$zip = new ZipArchive();
if ($zip->open('/app/agendav.zip') !== true || !$zip->extractTo('/app')) {
    throw new Exception('Could not unpack agendav.zip');
}
$zip->close();
unlink('/app/agendav.zip');
