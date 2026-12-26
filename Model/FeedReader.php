<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;

/**
 * Reads rows from a CSV, XML or JSON file in var/ or at a web address.
 */
class FeedReader
{
    /**
     * @param Http $http
     * @param Filesystem $filesystem
     */
    public function __construct(private readonly Http $http, private readonly Filesystem $filesystem)
    {
    }

    /**
     * Read
     *
     * @param string $location a web address, or a path inside the var folder
     * @param string $format csv, xml or json
     * @param string $path where the rows are, such as data.items for JSON or //item for XML
     * @param string $header an extra request header, such as "Authorization: Bearer abc"
     * @return array[]
     * @throws LocalizedException
     */
    public function read(string $location, string $format, string $path = '', string $header = ''): array
    {
        return $this->parse($this->load($location, $header), $format, $path);
    }

    /**
     * Parse
     *
     * @param string $content
     * @param string $format
     * @param string $path
     * @return array
     * @throws LocalizedException
     */
    public function parse(string $content, string $format, string $path = ''): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $rows = match ($format) {
            'csv' => $this->csv($content),
            'xml' => $this->xml($content, $path ?: '/*/*'),
            'json' => $this->json($content, $path),
            default => throw new LocalizedException(__('The file type %1 is not supported.', $format))
        };
        if (!$rows) {
            throw new LocalizedException(__('No rows were found. Check the file type and the path to the rows.'));
        }
        return $rows;
    }

    /**
     * Load
     *
     * @param string $location
     * @param string $header
     * @return string
     */
    private function load(string $location, string $header): string
    {
        if (preg_match('#^https?://#i', $location)) {
            $headers = [];
            if ($header !== '') {
                [$name, $value] = array_map('trim', explode(':', $header, 2) + [1 => '']);
                $headers[$name] = $value;
            }
            $response = $this->http->request('GET', $location, ['headers' => $headers, 'timeout' => 300]);
            if ($response['status'] !== 200) {
                throw new LocalizedException(
                    __('The file could not be downloaded. The server replied with %1.', $response['status'])
                );
            }
            return $response['body'];
        }
        $directory = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);
        if (!$directory->isFile($location)) {
            throw new LocalizedException(__('The file var/%1 does not exist.', $location));
        }
        return $directory->readFile($location);
    }

    /**
     * Csv
     *
     * @param string $content
     * @return array
     */
    private function csv(string $content): array
    {
        $first = strtok($content, "\n") ?: '';
        $counts = array_map(fn($d) => substr_count($first, $d), [',' => ',', ';' => ';', "\t" => "\t", '|' => '|']);
        arsort($counts);
        $delimiter = key($counts);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        $head = array_map('trim', fgetcsv($stream, 0, $delimiter, '"', '') ?: []);
        $rows = [];
        while (($line = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            if ($line === [null]) {
                continue;
            }
            $line = array_slice(array_pad($line, count($head), ''), 0, count($head));
            $rows[] = array_combine($head, $line);
        }
        fclose($stream);
        return $rows;
    }

    /**
     * Xml
     *
     * @param string $content
     * @param string $path
     * @return array
     */
    private function xml(string $content, string $path): array
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        $nodes = $xml === false ? false : $xml->xpath($path);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($nodes === false) {
            throw new LocalizedException(__('The XML file or the path to its rows is not valid.'));
        }
        return array_map(fn($node) => $this->node($node), $nodes ?: []);
    }

    /**
     * Node
     *
     * @param \SimpleXMLElement $node
     * @return array
     */
    private function node(\SimpleXMLElement $node): array
    {
        $row = [];
        foreach ($node->attributes() as $name => $value) {
            $row['@' . $name] = (string) $value;
        }
        foreach ($node->children() as $name => $child) {
            $value = $child->count() ? $this->node($child) : (string) $child;
            if (!isset($row[$name])) {
                $row[$name] = $value;
            } elseif (is_string($row[$name]) && is_string($value)) {
                $row[$name] .= ',' . $value; // repeated tags, such as several images
            }
        }
        return $row;
    }

    /**
     * Json
     *
     * @param string $content
     * @param string $path
     * @return array
     */
    private function json(string $content, string $path): array
    {
        $data = json_decode($content, true);
        foreach ($path === '' ? [] : explode('.', $path) as $key) {
            $data = $data[$key] ?? null;
        }
        if (!is_array($data)) {
            throw new LocalizedException(__('The JSON file or the path to its rows is not valid.'));
        }
        return array_values(array_filter($data, 'is_array'));
    }
}
