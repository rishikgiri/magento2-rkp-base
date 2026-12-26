<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;

/**
 * Sends approved template messages with the WhatsApp Cloud API.
 */
class WhatsApp
{
    /**
     * @param Config $config
     * @param Http $http
     * @param ResourceConnection $resource
     */
    public function __construct(
        private readonly Config $config,
        private readonly Http $http,
        private readonly ResourceConnection $resource
    ) {
    }

    /**
     * Is ready
     *
     * @param mixed $store
     * @return bool
     */
    public function isReady($store = null): bool
    {
        return $this->config->get('rkp_base/whatsapp/phone_number_id', $store) !== '' &&
            $this->config->get('rkp_base/whatsapp/token', $store) !== '';
    }

    /**
     * Send
     *
     * @param string $phone international format, digits only
     * @param string $template
     * @param string[] $values fill {{1}}, {{2}} and so on in the template
     * @param string|null $button fills the variable in the address of the first button, or the code of an authentication template
     * @param mixed $store
     * @param string $language
     * @return string the message ID
     * @throws LocalizedException
     */
    public function send(
        string $phone,
        string $template,
        array $values = [],
        ?string $button = null,
        $store = null,
        string $language = ''
    ): string {
        if (!$this->isReady($store)) {
            throw new LocalizedException(__('WhatsApp is not set up. Add the phone number ID and the access token.'));
        }
        if ($template === '') {
            throw new LocalizedException(__('No WhatsApp template is set for this message.'));
        }
        if ($this->hasOptedOut($phone)) {
            throw new LocalizedException(__('The customer asked not to get WhatsApp messages.'));
        }
        $components = [];
        if ($values) {
            $components[] = ['type' => 'body', 'parameters' => array_map([$this, 'text'], array_values($values))];
        }
        if ($button !== null) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => '0',
                'parameters' => [$this->text($button)]
            ];
        }
        $reply = $this->http->json(
            'POST',
            sprintf(
                'https://graph.facebook.com/%s/%s/messages',
                rawurlencode($this->config->get('rkp_base/whatsapp/version')),
                rawurlencode($this->config->get('rkp_base/whatsapp/phone_number_id', $store))
            ),
            [
                'headers' => ['Authorization' => 'Bearer ' . $this->config->secret('rkp_base/whatsapp/token', $store)],
                'json' => [
                    'messaging_product' => 'whatsapp',
                    'to' => $phone,
                    'type' => 'template',
                    'template' => [
                        'name' => $template,
                        'language' => ['code' => $language ?: $this->config->get('rkp_base/whatsapp/language', $store)],
                        'components' => $components
                    ]
                ],
                'timeout' => 20
            ]
        );
        return (string) ($reply['messages'][0]['id'] ?? '');
    }

    /**
     * Has opted out
     *
     * @param string $phone
     * @return bool
     */
    public function hasOptedOut(string $phone): bool
    {
        $connection = $this->resource->getConnection();
        return (bool) $connection->fetchOne(
            $connection
                ->select()
                ->from($this->resource->getTableName('rkp_base_optout'), 'entity_id')
                ->where('phone = ?', $phone)
        );
    }

    /**
     * Set opt out
     *
     * @param string $phone
     * @param bool $optOut
     * @return void
     */
    public function setOptOut(string $phone, bool $optOut): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('rkp_base_optout');
        if ($optOut) {
            $connection->insertOnDuplicate($table, ['phone' => $phone], ['phone']);
        } else {
            $connection->delete($table, ['phone = ?' => $phone]);
        }
    }

    /**
     * Meta rejects values that are empty or have line breaks, tabs or long runs of spaces.
     *
     * @param mixed $value
     * @return array
     */
    private function text($value): array
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));
        return ['type' => 'text', 'text' => $value === '' ? '-' : mb_substr($value, 0, 1000)];
    }
}
