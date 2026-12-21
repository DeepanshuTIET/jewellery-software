<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\ApprovalRequest;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Consumable;
use App\Models\Counter;
use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\CustomerWishlist;
use App\Models\CustomOrder;
use App\Models\DiamondRateConfig;
use App\Models\DiamondStone;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\GoldScheme;
use App\Models\HallmarkRecord;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceModification;
use App\Models\InvoicePayment;
use App\Models\LabelPrintLog;
use App\Models\LeaveRequest;
use App\Models\LoginHistory;
use App\Models\LoyaltyTransaction;
use App\Models\ManufacturingOrder;
use App\Models\MarketingCampaign;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\RepairJob;
use App\Models\RolePermission;
use App\Models\SalaryPayment;
use App\Models\SalesReturn;
use App\Models\SchemeInstallment;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Subcategory;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // approval_requests and activity_logs store these aliases, not class names, so a model can move namespace.
        Relation::enforceMorphMap([
            'activity_log' => ActivityLog::class,
            'approval_request' => ApprovalRequest::class,
            'attendance' => Attendance::class,
            'branch' => Branch::class,
            'category' => Category::class,
            'consumable' => Consumable::class,
            'counter' => Counter::class,
            'custom_order' => CustomOrder::class,
            'customer' => Customer::class,
            'customer_feedback' => CustomerFeedback::class,
            'customer_wishlist' => CustomerWishlist::class,
            'diamond_rate_config' => DiamondRateConfig::class,
            'diamond_stone' => DiamondStone::class,
            'expense' => Expense::class,
            'financial_account' => FinancialAccount::class,
            'gold_scheme' => GoldScheme::class,
            'hallmark_record' => HallmarkRecord::class,
            'inventory_item' => InventoryItem::class,
            'invoice' => Invoice::class,
            'invoice_item' => InvoiceItem::class,
            'invoice_modification' => InvoiceModification::class,
            'invoice_payment' => InvoicePayment::class,
            'label_print_log' => LabelPrintLog::class,
            'leave_request' => LeaveRequest::class,
            'login_history' => LoginHistory::class,
            'loyalty_transaction' => LoyaltyTransaction::class,
            'manufacturing_order' => ManufacturingOrder::class,
            'marketing_campaign' => MarketingCampaign::class,
            'metal_rate' => MetalRate::class,
            'old_gold_purchase' => OldGoldPurchase::class,
            'product' => Product::class,
            'purchase_invoice' => PurchaseInvoice::class,
            'purchase_order' => PurchaseOrder::class,
            'repair_job' => RepairJob::class,
            'role_permission' => RolePermission::class,
            'salary_payment' => SalaryPayment::class,
            'sales_return' => SalesReturn::class,
            'scheme_installment' => SchemeInstallment::class,
            'setting' => Setting::class,
            'stock_adjustment' => StockAdjustment::class,
            'stock_movement' => StockMovement::class,
            'stock_transfer' => StockTransfer::class,
            'stock_transfer_item' => StockTransferItem::class,
            'subcategory' => Subcategory::class,
            'supplier' => Supplier::class,
            'supplier_payment' => SupplierPayment::class,
            'user' => User::class,
            'voucher' => Voucher::class,
        ]);

        // can:module,pos (any listed key passes) and can:manage,pos; see App\Domains\Shared\Authorization\Permissions.
        Gate::define('module', fn (User $user, string ...$modules): bool => collect($modules)->contains(fn (string $module): bool => $user->canUseModule($module)));
        Gate::define('manage', fn (User $user, string $module): bool => $user->canManage($module));

        // @inr($amount, $decimals): rupees with Indian grouping, e.g. ₹12,34,567.
        Blade::directive('inr', fn (string $expression): string => "<?php echo e(\\App\\Services\\CurrencyFormatter::inr({$expression})); ?>");

        // Only the views that print the business identity; '*' also ran for every component and partial.
        View::composer(['layouts.app', 'auth.login', 'crm.index', 'inventory.labels', 'pos.invoice'], function ($view) {
            try {
                $settings = Setting::whereIn('key', ['business_name', 'tagline'])->pluck('value', 'key');
            } catch (\Throwable) {
                $settings = collect(); // settings table not migrated yet
            }

            $view->with('businessName', $settings->get('business_name') ?: 'JewelERP');
            $view->with('businessTagline', $settings->get('tagline') ?: 'Jewellery Suite');
        });
    }
}
