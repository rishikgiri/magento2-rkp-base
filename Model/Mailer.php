<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;

/**
 * Sends template emails.
 */
class Mailer
{
    /**
     * @param TransportBuilder $transportBuilder
     */
    public function __construct(private readonly TransportBuilder $transportBuilder)
    {
    }

    /**
     * Send
     *
     * @param string $template
     * @param string $to
     * @param string $name
     * @param array $vars
     * @param int $storeId
     * @param string $sender
     * @return void
     */
    public function send(
        string $template,
        string $to,
        string $name,
        array $vars,
        int $storeId,
        string $sender = 'general'
    ): void {
        $this->transportBuilder
            ->setTemplateIdentifier($template)
            ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
            ->setTemplateVars($vars)
            ->setFromByScope($sender, $storeId)
            ->addTo($to, $name)
            ->getTransport()
            ->sendMessage();
    }
}
