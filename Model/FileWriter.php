<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;

/**
 * Writes rows to a CSV, XML, JSON or Google Shopping file. The old file stays in place until the new one is complete.
 */
class FileWriter
{
    /**
     * @param Filesystem $filesystem
     */
    public function __construct(private readonly Filesystem $filesystem)
    {
    }

    /**
     * Write
     *
     * @param iterable $rows arrays with the same keys
     * @param string $path
     * @param string $format
     * @param string $directory a DirectoryList code
     * @param string $title
     * @return int the number of rows
     * @throws LocalizedException
     */
    public function write(
        iterable $rows,
        string $path,
        string $format,
        string $directory = DirectoryList::VAR_DIR,
        string $title = ''
    ): int {
        $folder = $this->filesystem->getDirectoryWrite($directory);
        $temporary = $path . '.tmp';
        $stream = $folder->openFile($temporary, 'w');
        $count = 0;
        try {
            $stream->write($this->start($format, $title));
            foreach ($rows as $row) {
                if ($format === 'csv') {
                    if ($count === 0) {
                        $stream->writeCsv(array_keys($row));
                    }
                    $stream->writeCsv(array_values($row));
                } else {
                    $stream->write($this->row($row, $format, $count));
                }
                $count++;
            }
            $stream->write($this->end($format));
        } finally {
            $stream->close();
        }
        $folder->renameFile($temporary, $path);
        return $count;
    }

    /**
     * Start
     *
     * @param string $format
     * @param string $title
     * @return string
     */
    private function start(string $format, string $title): string
    {
        return match ($format) {
            'csv' => '',
            'json' => '[',
            'xml' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<items>\n",
            'google'
                => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<rss version=\"2.0\" xmlns:g=\"http://base.google.com/ns/1.0\">\n<channel>\n<title>" .
                $this->escape($title) .
                "</title>\n<link/>\n<description/>\n",
            default => throw new LocalizedException(__('The file type %1 is not supported.', $format))
        };
    }

    /**
     * Row
     *
     * @param array $row
     * @param string $format
     * @param int $index
     * @return string
     */
    private function row(array $row, string $format, int $index): string
    {
        if ($format === 'json') {
            return ($index ? ",\n" : "\n") .
                json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        }
        $xml = '';
        foreach ($row as $name => $value) {
            if ($format === 'google' && (string) $value === '') {
                continue;
            }
            $tag = ($format === 'google' ? 'g:' : '') . preg_replace('/[^\w.-]/', '_', (string) $name);
            // Google wants a tag for each extra image.
            $values =
                $format === 'google' && $name === 'additional_image_link' ? explode(',', (string) $value) : [$value];
            foreach ($values as $one) {
                $xml .= "<$tag>" . $this->escape((string) $one) . "</$tag>\n";
            }
        }
        return "<item>\n$xml</item>\n";
    }

    /**
     * End
     *
     * @param string $format
     * @return string
     */
    private function end(string $format): string
    {
        return ['json' => "\n]\n", 'xml' => "</items>\n", 'google' => "</channel>\n</rss>\n"][$format] ?? '';
    }

    /**
     * Escape
     *
     * @param string $value
     * @return string
     */
    private function escape(string $value): string
    {
        $value =
            preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES);
    }
}
