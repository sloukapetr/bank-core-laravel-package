<?php

declare(strict_types=1);

namespace SloukaPetr\Bank;

use SloukaPetr\Bank\Contracts\StatementParser;
use SloukaPetr\Bank\Exceptions\UnsupportedStatementFormat;

final class ParserRegistry
{
    /** @var list<StatementParser> */
    private array $parsers = [];

    public function register(StatementParser $parser): void
    {
        $this->parsers[] = $parser;
    }

    /**
     * @return list<StatementParser>
     */
    public function all(): array
    {
        return $this->parsers;
    }

    public function detect(string $content): StatementParser
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($content)) {
                return $parser;
            }
        }

        throw new UnsupportedStatementFormat($this->unknownFormatMessage($content));
    }

    private function unknownFormatMessage(string $content): string
    {
        $head = mb_substr($content, 0, 20);
        $preview = preg_replace('/\p{Cc}/u', '', $head);

        if (! is_string($preview)) {
            $preview = '';
        }

        return 'Unsupported statement format (length '.strlen($content).', starts with "'.$preview.'").';
    }
}
