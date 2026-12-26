<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads store settings.
 */
class Config
{
    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Get
     *
     * @param string $path
     * @param mixed $store
     * @return string
     */
    public function get(string $path, $store = null): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $store));
    }

    /**
     * Flag
     *
     * @param string $path
     * @param mixed $store
     * @return bool
     */
    public function flag(string $path, $store = null): bool
    {
        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $store);
    }

    /**
     * Secret
     *
     * @param string $path
     * @param mixed $store
     * @return string
     */
    public function secret(string $path, $store = null): string
    {
        return $this->decrypt($this->get($path, $store));
    }

    /**
     * Decrypt
     *
     * @param string|null $value
     * @return string
     */
    public function decrypt(?string $value): string
    {
        return (string) $value === '' ? '' : trim($this->encryptor->decrypt($value));
    }

    /**
     * Splits a comma or line separated setting.
     *
     * @param string $path
     * @param mixed $store
     * @return string[]
     */
    public function list(string $path, $store = null): array
    {
        return self::split($this->get($path, $store));
    }

    /**
     * Split
     *
     * @param string|null $text
     * @return string[]
     */
    public static function split(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\r\n]+/', (string) $text)), 'strlen'));
    }
}
