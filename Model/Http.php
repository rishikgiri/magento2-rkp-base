<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use GuzzleHttp\ClientFactory;
use GuzzleHttp\Exception\GuzzleException;
use Magento\Framework\Exception\LocalizedException;

/**
 * Sends requests to other services. Redirects are not followed, so credentials never reach another host.
 */
class Http
{
    /**
     * @param ClientFactory $clientFactory
     */
    public function __construct(private readonly ClientFactory $clientFactory)
    {
    }

    /**
     * Request
     *
     * @param string $method
     * @param string $url
     * @param array $options Guzzle options, such as headers, json, body or auth
     * @return array{status: int, body: string}
     * @throws LocalizedException when the service can't be reached
     */
    public function request(string $method, string $url, array $options = []): array
    {
        if (!preg_match('#^https?://#i', $url)) {
            throw new LocalizedException(__('The address must start with https:// or http://.'));
        }
        try {
            $response = $this->clientFactory->create()->request(
                $method,
                $url,
                $options + [
                    'http_errors' => false,
                    'allow_redirects' => false,
                    'connect_timeout' => 10,
                    'timeout' => 60
                ]
            );
        } catch (GuzzleException $e) {
            // The original message can contain the address with its keys.
            throw new LocalizedException(__('Could not reach %1.', parse_url($url, PHP_URL_HOST)), $e);
        }
        return ['status' => $response->getStatusCode(), 'body' => (string) $response->getBody()];
    }

    /**
     * Sends a request, and returns the decoded JSON reply.
     *
     * @param string $method
     * @param string $url
     * @param array $options
     * @return array
     * @throws LocalizedException for any reply other than 2xx
     */
    public function json(string $method, string $url, array $options = []): array
    {
        $response = $this->request($method, $url, $options);
        $data = json_decode($response['body'], true);
        if ($response['status'] < 200 || $response['status'] > 299) {
            $error = is_array($data) ? $data['error']['message'] ?? ($data['message'] ?? ($data['error'] ?? '')) : '';
            throw new LocalizedException(
                __(
                    'The service replied with error %1. %2',
                    $response['status'],
                    is_string($error) ? mb_substr($error, 0, 500) : ''
                )
            );
        }
        return is_array($data) ? $data : [];
    }
}
