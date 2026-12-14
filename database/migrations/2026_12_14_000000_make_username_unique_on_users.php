<?php

use Database\Migrations\Support\UniqueUserIdentifier;

require_once __DIR__.'/support/UniqueUserIdentifier.php';

return new UniqueUserIdentifier('username');
