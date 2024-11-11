<?php
// config.php

// Time window for rate limiting (in seconds)
define('TIME_WINDOW', 300); // 5 minutes

// Maximum allowed login attempts within the time window
define('MAX_ATTEMPTS', 5);

// List of allowed countries
$allowed_countries = ['Poland', 'Germany', 'USA'];

// List of legitimate user agents
$legitimate_agents = ['Mozilla', 'Chrome', 'Firefox', 'Safari'];

// Minimum time (in seconds) considered as a valid submission time
define('MIN_SUBMISSION_TIME', 1); // 1 second

// Enable or disable geolocation check
define('ENABLE_GEOLOCATION_CHECK', true);

// Enable or disable user-agent filtering
define('ENABLE_USER_AGENT_CHECK', true);

// Enable or disable time-difference check
define('ENABLE_TIME_DIFFERENCE_CHECK', true);
?>
