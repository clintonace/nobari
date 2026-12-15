<?php

namespace App\Services\Security;

use RuntimeException;

/** clamd could not be reached, or gave an answer other than clean or infected. */
class VirusScanUnavailable extends RuntimeException {}
