<?php

namespace Nesk\Puphpeteer;

use Nesk\Rialto\Traits\UsesBasicResourceAsDefault;
use Nesk\Rialto\Interfaces\ShouldHandleProcessDelegation;

class PuppeteerProcessDelegate implements ShouldHandleProcessDelegation
{
    use UsesBasicResourceAsDefault;

    /**
     * {@inheritDoc}
     */
    public function resourceFromOriginalClassName(string $className): ?string
    {
        $class = "Nesk\\Puphpeteer\\Resources\\$className";

        if (class_exists($class)) {
            return $class;
        }

        // Since Puppeteer v21 the resources are protocol-specific implementations (CdpPage, BidiBrowser, etc...)
        // of the documented classes: map them to the resource of the documented class.
        if (preg_match('/^(?:Cdp|Bidi)(\w+)$/', $className, $matches)) {
            $class = "Nesk\\Puphpeteer\\Resources\\{$matches[1]}";

            return class_exists($class) ? $class : null;
        }

        return null;
    }
}
