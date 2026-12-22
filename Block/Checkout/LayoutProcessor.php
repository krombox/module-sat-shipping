<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Block\Checkout;

use Krombox\SatShipping\Model\Checkout\Validator\DoorAddressValidator;
use Krombox\SatShipping\Model\Config;
use Magento\Checkout\Block\Checkout\LayoutProcessorInterface;

class LayoutProcessor implements LayoutProcessorInterface
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * @inheritdoc
     */
    public function process($jsLayout): array
    {
        if (!$this->config->isEnabled()) {
            return $jsLayout;
        }

        $node = &$jsLayout;
        foreach (['components', 'checkout', 'children', 'steps', 'children', 'shipping-step',
                     'children', 'shippingAddress', 'children'] as $key) {
            if (!isset($node[$key]) || !is_array($node[$key])) {
                return $jsLayout;
            }
            $node = &$node[$key];
        }

        $node['sat_shipping'] = [
            'component' => 'Krombox_SatShipping/js/view/sat-shipping',
            'template' => 'Krombox_SatShipping/sat-shipping',
            'displayArea' => 'shippingAdditional',
            'children' => [
                'sat_shipping_city' => [
                    'component' => 'Krombox_SatShipping/js/view/city',
                    'displayArea' => 'sat_shipping_city',
                    'provider' => 'checkoutProvider',
                    'customScope' => 'satShipping',
                    'dataScope' => 'satShipping.city_ref',
                    'label' => __('Delivery city'),
                    'selectedPlaceholders' => [
                        'defaultPlaceholder' => __('Select a city'),
                    ],
                    'filterPlaceholder' => __('Search city...'),
                    'validation' => [
                        'required-entry' => true,
                    ],
                ],
                'sat_shipping_branch' => [
                    'component' => 'Krombox_SatShipping/js/view/branch',
                    'displayArea' => 'sat_shipping_branch',
                    'provider' => 'checkoutProvider',
                    'customScope' => 'satShipping',
                    'dataScope' => 'satShipping.branch_ref',
                    'label' => __('Delivery branch'),
                    'selectedPlaceholders' => [
                        'defaultPlaceholder' => __('Select a branch'),
                    ],
                    'filterPlaceholder' => __('Search branch...'),
                    'validation' => [
                        'required-entry' => true,
                    ],
                ],
                'sat_shipping_door' => [
                    'component' => 'Krombox_SatShipping/js/view/door',
                    'displayArea' => 'sat_shipping_door',
                    'provider' => 'checkoutProvider',
                    'customScope' => 'satShipping',
                    'dataScope' => 'satShipping.door_address',
                    'label' => __('Delivery address'),
                    'placeholder' => __('Street, building, apartment'),
                    'validation' => [
                        'required-entry' => true,
                        'max_text_length' => DoorAddressValidator::MAX_LENGTH,
                    ],
                ],
            ],
        ];

        $sidebarNode = &$jsLayout;
        $hasSidebar = true;
        foreach (['components', 'checkout', 'children', 'sidebar', 'children',
                     'shipping-information', 'children'] as $key) {
            if (!isset($sidebarNode[$key]) || !is_array($sidebarNode[$key])) {
                $hasSidebar = false;
                break;
            }
            $sidebarNode = &$sidebarNode[$key];
        }

        if ($hasSidebar) {
            $sidebarNode['sat_shipping_info'] = [
                'component' => 'Krombox_SatShipping/js/view/shipping-information/sat-shipping-info',
                'displayArea' => 'ship-to',
            ];
        }

        return $jsLayout;
    }
}
