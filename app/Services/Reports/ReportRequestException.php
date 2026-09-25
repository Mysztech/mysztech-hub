<?php

namespace App\Services\Reports;

use RuntimeException;

/**
 * A report that cannot be created as asked (nothing matches, too much, not allowed). The message
 * is written for the person who asked and is shown to them as it is.
 */
class ReportRequestException extends RuntimeException {}
