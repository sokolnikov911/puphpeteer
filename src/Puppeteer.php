<?php

namespace Nesk\Puphpeteer;

use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Process;
use Nesk\Rialto\AbstractEntryPoint;
use Composer\Semver\Semver;

/**
 * @property-read mixed devices
 * @property-read mixed errors
 * @method \Nesk\Puphpeteer\Resources\Browser connect(array<string, mixed> $options)
 * @method void registerCustomQueryHandler(string $name, mixed $queryHandler)
 * @method void unregisterCustomQueryHandler(string $name)
 * @method string[] customQueryHandlerNames()
 * @method void clearCustomQueryHandlers()
 */
class Puppeteer extends AbstractEntryPoint
{
    /**
     * Default options.
     *
     * @var array
     */
    protected $options = [
        'read_timeout' => 30,

        // Logs the output of Browser's console methods (console.log, console.debug, etc...) to the PHP logger
        'log_browser_console' => false,
    ];

    /**
     * Instantiate Puppeteer's entry point.
     */
    public function __construct(array $userOptions = [])
    {
        if (!empty($userOptions['logger']) && $userOptions['logger'] instanceof LoggerInterface) {
            $this->checkPuppeteerVersion($userOptions['executable_path'] ?? 'node', $userOptions['logger']);
        }

        parent::__construct(
            __DIR__.'/PuppeteerConnectionDelegate.js',
            new PuppeteerProcessDelegate,
            $this->options,
            $userOptions
        );
    }

    private function checkPuppeteerVersion(string $nodePath, LoggerInterface $logger): void {
        $currentVersion = $this->currentPuppeteerVersion($nodePath);
        $acceptedVersions = $this->acceptedPuppeteerVersion();

        if ($currentVersion === null) {
            $logger->warning("Puppeteer doesn't seem to be installed.");

            return;
        }

        try {
            $satisfies = Semver::satisfies($currentVersion, $acceptedVersions);
        } catch (\UnexpectedValueException $exception) {
            $satisfies = false;
        }

        if (!$satisfies) {
            $logger->warning(
                "The installed version of Puppeteer (v$currentVersion) doesn't match the requirements"
                ." ($acceptedVersions), you may encounter issues."
            );
        }
    }

    private function currentPuppeteerVersion(string $nodePath): ?string {
        $process = new Process([$nodePath, __DIR__.'/get-puppeteer-version.js']);
        $process->mustRun();

        return json_decode($process->getOutput());
    }

    private function acceptedPuppeteerVersion(): string {
        $npmManifestPath = __DIR__.'/../package.json';
        $npmManifest = json_decode(file_get_contents($npmManifestPath));

        return $npmManifest->dependencies->puppeteer;
    }
}
