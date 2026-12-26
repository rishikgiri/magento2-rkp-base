<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Whatsapp;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\Http as Request;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Event\ManagerInterface;
use Rkp\Base\Model\Config;
use Rkp\Base\Model\WhatsApp;

/**
 * Receives delivery updates and STOP or START replies from Meta.
 */
class Webhook implements HttpGetActionInterface, HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @param Request $request
     * @param RawFactory $rawFactory
     * @param Config $config
     * @param WhatsApp $whatsApp
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        private readonly Request $request,
        private readonly RawFactory $rawFactory,
        private readonly Config $config,
        private readonly WhatsApp $whatsApp,
        private readonly ManagerInterface $eventManager
    ) {
    }

    /**
     * Run it
     *
     * @return mixed
     */
    public function execute()
    {
        $result = $this->rawFactory->create()->setHeader('Content-Type', 'text/plain', true);
        if ($this->request->isGet()) {
            $token = $this->config->secret('rkp_base/whatsapp/verify_token');
            $valid = $token !== '' && hash_equals($token, (string) $this->request->getParam('hub_verify_token'));
            return $valid
                ? $result->setContents(preg_replace('/\W/', '', (string) $this->request->getParam('hub_challenge')))
                : $result->setHttpResponseCode(403)->setContents('Forbidden');
        }
        $secret = $this->config->secret('rkp_base/whatsapp/app_secret');
        $body = (string) $this->request->getContent();
        $signature = (string) $this->request->getHeader('X-Hub-Signature-256');
        if ($secret === '' || !hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $signature)) {
            return $result->setHttpResponseCode(403)->setContents('Forbidden');
        }
        foreach (json_decode($body, true)['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $this->handle($change['value'] ?? []);
            }
        }
        return $result->setContents('OK');
    }

    /**
     * Handle
     *
     * @param array $value
     * @return void
     */
    private function handle(array $value): void
    {
        foreach ($value['statuses'] ?? [] as $status) {
            $this->eventManager->dispatch('rkp_whatsapp_status', [
                'message_id' => (string) ($status['id'] ?? ''),
                'status' => (string) ($status['status'] ?? ''),
                'error' => (string) ($status['errors'][0]['title'] ?? '')
            ]);
        }
        foreach ($value['messages'] ?? [] as $message) {
            $text = strtoupper(trim((string) ($message['text']['body'] ?? ($message['button']['text'] ?? ''))));
            $phone = preg_replace('/\D/', '', (string) ($message['from'] ?? ''));
            if ($phone !== '' && in_array($text, ['STOP', 'UNSUBSCRIBE', 'START'], true)) {
                $this->whatsApp->setOptOut($phone, $text !== 'START');
            }
        }
    }

    /**
     * Create csrf validation exception
     *
     * @param RequestInterface $request
     * @return InvalidRequestException|null
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * Meta can't send a form key. The signature is checked instead.
     *
     * @param RequestInterface $request
     * @return bool|null
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
