<?php

use App\Modules\Admin\AdminServiceProvider;
use App\Modules\Cart\CartServiceProvider;
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Checkout\CheckoutServiceProvider;
use App\Modules\Consent\ConsentServiceProvider;
use App\Modules\Content\ContentServiceProvider;
use App\Modules\Customers\CustomersServiceProvider;
use App\Modules\CustomOrders\CustomOrdersServiceProvider;
use App\Modules\Firing\FiringServiceProvider;
use App\Modules\Gifts\GiftsServiceProvider;
use App\Modules\Localization\LocalizationServiceProvider;
use App\Modules\Monitoring\MonitoringServiceProvider;
use App\Modules\MugConfigurator\MugConfiguratorServiceProvider;
use App\Modules\Payments\PaymentsServiceProvider;
use App\Modules\SalesLimit\SalesLimitServiceProvider;
use App\Modules\Settings\SettingsServiceProvider;
use App\Modules\Shared\SharedServiceProvider;
use App\Modules\Shipping\ShippingServiceProvider;
use App\Modules\Workshops\WorkshopsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    LocalizationServiceProvider::class,
    SettingsServiceProvider::class,
    AdminServiceProvider::class,
    CatalogServiceProvider::class,
    CartServiceProvider::class,
    CheckoutServiceProvider::class,
    PaymentsServiceProvider::class,
    ShippingServiceProvider::class,
    GiftsServiceProvider::class,
    MugConfiguratorServiceProvider::class,
    ContentServiceProvider::class,
    CustomOrdersServiceProvider::class,
    ConsentServiceProvider::class,
    WorkshopsServiceProvider::class,
    FiringServiceProvider::class,
    CustomersServiceProvider::class,
    MonitoringServiceProvider::class,
    SalesLimitServiceProvider::class,
];
