<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Label;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Exception\ApiException;
use Magento\Framework\Exception\LocalizedException;
use Zend_Pdf;
use Zend_Pdf_Exception;

class LabelProvider
{
    /**
     * @param ClientInterface $client
     */
    public function __construct(
        private readonly ClientInterface $client
    ) {
    }

    /**
     * @param string $waybillRef
     * @param int|null $storeId
     * @return string
     * @throws LocalizedException
     * @throws ApiException
     */
    public function get(string $waybillRef, ?int $storeId = null): string
    {
        if ($waybillRef === '') {
            throw new LocalizedException(__('SAT API did not return a waybill reference.'));
        }

        $pdfBinary = $this->client->printWaybillLabel($waybillRef, $storeId);

        try {
            Zend_Pdf::parse($pdfBinary);
        } catch (Zend_Pdf_Exception $e) {
            throw new LocalizedException(
                __('SAT Shipping API returned an unreadable label PDF: %1', $e->getMessage()),
                $e
            );
        }

        return $pdfBinary;
    }
}
