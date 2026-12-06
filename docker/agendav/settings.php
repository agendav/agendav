<?php
/**
 * AgenDAV instance configuration: production Docker image.
 *
 * Empty on purpose. Secrets and per-server values are set with environment
 * variables (see .env.template), the image writes logs to standard output.
 *
 * Mount your own file over /app/config/settings.php for all other settings,
 * copy config/settings.template.php as a start.
 */

return [];
