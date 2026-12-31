<?php

namespace App\Support;

use Illuminate\Log\Logger;
use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\LogRecord;

/**
 * Masque les numéros de téléphone dans les fichiers de journal : une erreur SQL
 * peut contenir les valeurs envoyées. Appliqué à la ligne finale, donc aussi à
 * la pile d'appels.
 */
class MaskPhoneNumbers
{
    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $handler->setFormatter(self::wrap($handler->getFormatter()));
            }
        }
    }

    public static function mask(string $text): string
    {
        return preg_replace('/(?<!\d)(?:\+|00)[1-9]\d{4,12}(\d{2})(?!\d)/', '+•••$1', $text) ?? '[ligne illisible]';
    }

    private static function wrap(FormatterInterface $formatter): FormatterInterface
    {
        return new class($formatter) implements FormatterInterface
        {
            public function __construct(private readonly FormatterInterface $formatter) {}

            public function format(LogRecord $record): mixed
            {
                $line = $this->formatter->format($record);

                return is_string($line) ? MaskPhoneNumbers::mask($line) : $line;
            }

            public function formatBatch(array $records): mixed
            {
                return implode('', array_map($this->format(...), $records));
            }
        };
    }
}
