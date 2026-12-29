<?php

namespace App\Services\Stock;

use RuntimeException;

/** Stock could not be moved. The message is written for the person at the counter. */
class StockException extends RuntimeException {}
