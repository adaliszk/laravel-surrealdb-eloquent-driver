<?php

declare(strict_types=1);

namespace AdaLiszk\Laravel\Surreal;

use Illuminate\Database\Schema\Grammars\Grammar;

final class SurrealSchemaGrammar extends Grammar
{
    public function compileTables($schema): string
    {
        return 'RETURN object::keys((INFO FOR DATABASE).tables)';
    }
}
