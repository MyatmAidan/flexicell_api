<?php

namespace App\Providers;

use App\Repositories\Auth\AuthRepository;
use App\Repositories\Auth\AuthRepositoryInterface;
use App\Repositories\Blog\BlogRepository;
use App\Repositories\Blog\BlogRepositoryInterface;
use App\Repositories\Brand\BrandRepository;
use App\Repositories\Brand\BrandRepositoryInterface;
use App\Repositories\Category\CategoryRepository;
use App\Repositories\Category\CategoryRepositoryInterface;
use App\Repositories\Customer\CustomerRepository;
use App\Repositories\Customer\CustomerRepositoryInterface;
use App\Repositories\Device\DeviceRepository;
use App\Repositories\Device\DeviceRepositoryInterface;
use App\Repositories\InstallmentRate\InstallmentRateRepository;
use App\Repositories\InstallmentRate\InstallmentRateRepositoryInterface;
use App\Repositories\PhoneModel\PhoneModelRepository;
use App\Repositories\PhoneModel\PhoneModelRepositoryInterface;
use App\Repositories\Product\ProductRepository;
use App\Repositories\Product\ProductRepositoryInterface;
use App\Repositories\Role\RoleRepository;
use App\Repositories\Role\RoleRepositoryInterface;
use App\Repositories\Supplier\SupplierRepository;
use App\Repositories\Supplier\SupplierRepositoryInterface;
use App\Repositories\SupplierPurchase\SupplierPurchaseRepository;
use App\Repositories\SupplierPurchase\SupplierPurchaseRepositoryInterface;
use App\Repositories\User\UserRepository;
use App\Repositories\User\UserRepositoryInterface;
use App\Services\Auth\AuthService;
use App\Services\Auth\AuthServiceInterface;
use App\Services\Blog\BlogService;
use App\Services\Blog\BlogServiceInterface;
use App\Services\Brand\BrandService;
use App\Services\Brand\BrandServiceInterface;
use App\Services\Category\CategoryService;
use App\Services\Category\CategoryServiceInterface;
use App\Services\Customer\CustomerService;
use App\Services\Customer\CustomerServiceInterface;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\DashboardServiceInterface;
use App\Services\Device\DeviceService;
use App\Services\Device\DeviceServiceInterface;
use App\Services\DirectSale\DirectSaleService;
use App\Services\DirectSale\DirectSaleServiceInterface;
use App\Services\Installment\InstallmentService;
use App\Services\Installment\InstallmentServiceInterface;
use App\Services\InstallmentRate\InstallmentRateService;
use App\Services\InstallmentRate\InstallmentRateServiceInterface;
use App\Services\Order\OrderService;
use App\Services\Order\OrderServiceInterface;
use App\Services\PhoneModel\PhoneModelService;
use App\Services\PhoneModel\PhoneModelServiceInterface;
use App\Services\Product\ProductService;
use App\Services\Product\ProductServiceInterface;
use App\Services\Profile\ProfileService;
use App\Services\Profile\ProfileServiceInterface;
use App\Services\Role\RoleService;
use App\Services\Role\RoleServiceInterface;
use App\Services\Storefront\StorefrontService;
use App\Services\Storefront\StorefrontServiceInterface;
use App\Services\Supplier\SupplierService;
use App\Services\Supplier\SupplierServiceInterface;
use App\Services\SupplierPurchase\SupplierPurchaseService;
use App\Services\SupplierPurchase\SupplierPurchaseServiceInterface;
use App\Services\Telegram\TelegramService;
use App\Services\Telegram\TelegramServiceInterface;
use App\Services\TradeInSale\TradeInSaleService;
use App\Services\TradeInSale\TradeInSaleServiceInterface;
use App\Services\User\UserService;
use App\Services\User\UserServiceInterface;
use App\Services\UserPermission\UserPermissionService;
use App\Services\UserPermission\UserPermissionServiceInterface;
use App\Services\WarrantyDetail\WarrantyDetailService;
use App\Services\WarrantyDetail\WarrantyDetailServiceInterface;
use Illuminate\Support\ServiceProvider;

class RepositoryAndServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    private array $binds = [
        AuthRepositoryInterface::class => AuthRepository::class,
        AuthServiceInterface::class => AuthService::class,
        BrandRepositoryInterface::class => BrandRepository::class,
        BrandServiceInterface::class => BrandService::class,
        CategoryRepositoryInterface::class => CategoryRepository::class,
        CategoryServiceInterface::class => CategoryService::class,
        CustomerRepositoryInterface::class => CustomerRepository::class,
        CustomerServiceInterface::class => CustomerService::class,
        SupplierRepositoryInterface::class => SupplierRepository::class,
        SupplierServiceInterface::class => SupplierService::class,
        InstallmentRateRepositoryInterface::class => InstallmentRateRepository::class,
        InstallmentRateServiceInterface::class => InstallmentRateService::class,
        RoleRepositoryInterface::class => RoleRepository::class,
        RoleServiceInterface::class => RoleService::class,
        UserRepositoryInterface::class => UserRepository::class,
        UserServiceInterface::class => UserService::class,
        UserPermissionServiceInterface::class => UserPermissionService::class,
        ProfileServiceInterface::class => ProfileService::class,
        DashboardServiceInterface::class => DashboardService::class,
        PhoneModelRepositoryInterface::class => PhoneModelRepository::class,
        PhoneModelServiceInterface::class => PhoneModelService::class,
        ProductRepositoryInterface::class => ProductRepository::class,
        ProductServiceInterface::class => ProductService::class,
        DeviceRepositoryInterface::class => DeviceRepository::class,
        DeviceServiceInterface::class => DeviceService::class,
        SupplierPurchaseRepositoryInterface::class => SupplierPurchaseRepository::class,
        SupplierPurchaseServiceInterface::class => SupplierPurchaseService::class,
        OrderServiceInterface::class => OrderService::class,
        InstallmentServiceInterface::class => InstallmentService::class,
        WarrantyDetailServiceInterface::class => WarrantyDetailService::class,
        BlogRepositoryInterface::class => BlogRepository::class,
        BlogServiceInterface::class => BlogService::class,
        DirectSaleServiceInterface::class => DirectSaleService::class,
        TradeInSaleServiceInterface::class => TradeInSaleService::class,
        StorefrontServiceInterface::class => StorefrontService::class,
        TelegramServiceInterface::class => TelegramService::class,
    ];

    public function register(): void
    {
        foreach ($this->binds as $interface => $implementation) {
            $this->app->bind($interface, $implementation);
        }
    }
}
