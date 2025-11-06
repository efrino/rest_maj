<?php
echo "Current Host: " . $_SERVER['HTTP_HOST'] . "<br>";
echo "Environment: " . (defined('ENVIRONMENT') ? ENVIRONMENT : 'Not Set');
