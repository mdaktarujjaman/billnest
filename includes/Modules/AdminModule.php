<?php

namespace BillNest\Modules;

use BillNest\Module;
use BillNest\Admin\AdminMenu;
use BillNest\Admin\DashboardPage;
use BillNest\Admin\ProductsPage;
use BillNest\Admin\CategoriesPage;
use BillNest\Admin\CustomersPage;
use BillNest\Admin\SuppliersPage;
use BillNest\Admin\PurchasePage;
use BillNest\Admin\PurchaseListPage;
use BillNest\Admin\PosPage;
use BillNest\Admin\SalesListPage;
use BillNest\Admin\DueCollectionPage;
use BillNest\Admin\CashbookPage;
use BillNest\Admin\ReportsPage;
use BillNest\Admin\DiscountRulesPage;
use BillNest\Admin\SettingsPage;

if (! defined('ABSPATH')) {
    exit;
}

class AdminModule implements Module
{

    public function init(): void
    {
        $menu = new AdminMenu();

        $menu->register_page(new DashboardPage());
        $menu->register_page(new ProductsPage());
        $menu->register_page(new CategoriesPage());
        $menu->register_page(new CustomersPage());
        $menu->register_page(new SuppliersPage());
        $menu->register_page(new PurchasePage());
        $menu->register_page(new PurchaseListPage());
        $menu->register_page(new PosPage());
        $menu->register_page(new SalesListPage());
        $menu->register_page(new DueCollectionPage());
        $menu->register_page(new CashbookPage());
        $menu->register_page(new ReportsPage());
        $menu->register_page(new DiscountRulesPage());
        $menu->register_page(new SettingsPage());

        $menu->init();
    }
}