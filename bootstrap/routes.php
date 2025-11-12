<?php

use FastRoute\RouteCollector;
use Symfony\Component\HttpFoundation\Response;

return FastRoute\simpleDispatcher(function (RouteCollector $r) {

    /* ============================================================
     *  PUBLIC WEB ROUTES
     * ============================================================ */

 $r->addRoute('GET', '/', ['App\Controllers\Web\HomeController', 'index']);


    $r->addRoute('GET', '/health', function () {
        return new Response(json_encode([
            'status' => 'ok',
            'php'    => PHP_VERSION,
            'time'   => date('c')
        ]), 200, ['Content-Type' => 'application/json']);
    });


    /* -----------------------------
     *  PRODUCT + CATEGORY
     * ----------------------------- */
    $r->addRoute('GET', '/products',       ['App\Controllers\Web\ProductController', 'index']);
    $r->addRoute('GET', '/product/{slugOrId}', ['App\Controllers\Web\ProductController', 'show']);
    $r->addRoute('GET', '/category/{slugOrId}', ['App\Controllers\Web\CategoryController', 'show']);


    /* -----------------------------
     *  CART
     * ----------------------------- */
    $r->addRoute('GET',  '/cart',            ['App\Controllers\Web\CartController', 'index']);
    $r->addRoute('POST', '/cart/add',        ['App\Controllers\Web\CartController', 'add']);
    $r->addRoute('POST', '/cart/remove',     ['App\Controllers\Web\CartController', 'remove']);
    $r->addRoute('POST', '/cart/update',     ['App\Controllers\Web\CartController', 'update']);
    $r->addRoute('POST', '/cart/coupon/apply',  ['App\Controllers\Web\CouponController','apply']);
    $r->addRoute('POST', '/cart/coupon/remove', ['App\Controllers\Web\CouponController','remove']);


    /* -----------------------------
     *  CHECKOUT
     * ----------------------------- */
    $r->addRoute('GET',  '/checkout',          ['App\Controllers\Web\CheckoutController', 'index']);
    $r->addRoute('POST', '/checkout/address',  ['App\Controllers\Web\CheckoutController', 'saveAddress']);
    $r->addRoute('POST', '/checkout/payment',  ['App\Controllers\Web\CheckoutController', 'pay']);
    $r->addRoute('GET', '/checkout/payment', ['App\Controllers\Web\CheckoutController', 'paymentPage']);
    $r->addRoute('GET',  '/checkout/review',   ['App\Controllers\Web\CheckoutController', 'review']);
    $r->addRoute('POST', '/checkout/place',    ['App\Controllers\Web\CheckoutController', 'place']);


    /* -----------------------------
     *  AUTH + ACCOUNT
     * ----------------------------- */
    $r->addRoute('GET',  '/login',     ['App\Controllers\Web\AccountController','loginForm']);
    $r->addRoute('POST', '/login',     ['App\Controllers\Web\AccountController','login']);
    $r->addRoute('GET',  '/register',  ['App\Controllers\Web\AccountController','registerForm']);
    $r->addRoute('POST', '/register',  ['App\Controllers\Web\AccountController','register']);
    $r->addRoute('GET', '/logout', ['App\Controllers\Web\AccountController', 'logout']);
    $r->addRoute('POST', '/logout',    ['App\Controllers\Web\AccountController','logout']);
    $r->addRoute('GET',  '/orders',    ['App\Controllers\Web\AccountController','orders']);


    /* -----------------------------
     *  REVIEWS + Q&A + PRICE ALERTS
     * ----------------------------- */
    $r->addRoute('POST','/product/{slugOrId}/reviews', ['App\Controllers\Web\ReviewController','store']);
    $r->addRoute('POST','/alerts/subscribe',       ['App\Controllers\Web\PriceAlertController','subscribe']);
    $r->addRoute('POST','/alerts/unsubscribe',     ['App\Controllers\Web\PriceAlertController','unsubscribe']);
    $r->addRoute('POST','/product/questions/add',  ['App\Controllers\Web\QAController','ask']);
    $r->addRoute('POST','/product/answers/add',    ['App\Controllers\Web\QAController','answer']);
    $r->addRoute('POST','/product/qna/vote',       ['App\Controllers\Web\QAController','vote']);


    /* -----------------------------
     *  WISHLIST
     * ----------------------------- */
    $r->addRoute('GET',  '/wishlist',              ['App\Controllers\Web\WishlistController', 'index']);
    $r->addRoute('POST', '/wishlist/add',          ['App\Controllers\Web\WishlistController', 'add']);
    $r->addRoute('POST', '/wishlist/remove',       ['App\Controllers\Web\WishlistController', 'remove']);
    $r->addRoute('POST', '/wishlist/move-to-cart', ['App\Controllers\Web\WishlistController', 'moveToCart']);


    /* -----------------------------
     *  COMPARE
     * ----------------------------- */
    $r->addRoute('GET',  '/compare',               ['App\Controllers\Web\CompareController','index']);
    $r->addRoute('POST', '/compare/add',           ['App\Controllers\Web\CompareController','add']);
    $r->addRoute('POST', '/compare/remove',        ['App\Controllers\Web\CompareController','remove']);
    $r->addRoute('POST', '/compare/clear',         ['App\Controllers\Web\CompareController','clear']);


    /* -----------------------------
     *  CONTACT
     * ----------------------------- */
    $r->addRoute('GET',  '/contact', ['App\Controllers\Web\ContactController','form']);
    $r->addRoute('POST', '/contact', ['App\Controllers\Web\ContactController','submit']);


    /* -----------------------------
     *  PAYMENT PAGES
     * ----------------------------- */
    $r->addRoute('GET', '/payment/success', ['App\Controllers\Web\PaymentController','success']);
    $r->addRoute('GET', '/payment/failed',  ['App\Controllers\Web\PaymentController','failed']);



    /* ============================================================
     *  ADMIN ROUTES
     * ============================================================ */

    // Dashboard
    $r->addRoute('GET', '/admin', ['App\Controllers\Admin\DashboardController','index']);

    // Categories
    $r->addRoute('GET',  '/admin/categories',          ['App\Controllers\Admin\CategoryAdminController','index']);
    $r->addRoute('GET',  '/admin/categories/create',   ['App\Controllers\Admin\CategoryAdminController','create']);
    $r->addRoute('POST', '/admin/categories',          ['App\Controllers\Admin\CategoryAdminController','store']);
    $r->addRoute('POST', '/admin/categories/delete',   ['App\Controllers\Admin\CategoryAdminController','delete']);

    // Products
    $r->addRoute('GET',  '/admin/products',               ['App\Controllers\Admin\ProductAdminController','index']);
    $r->addRoute('GET',  '/admin/products/create',        ['App\Controllers\Admin\ProductAdminController','create']);
    $r->addRoute('POST', '/admin/products',               ['App\Controllers\Admin\ProductAdminController','store']);
    $r->addRoute('GET',  '/admin/products/{id:\d+}/edit', ['App\Controllers\Admin\ProductAdminController','edit']);
    $r->addRoute('POST', '/admin/products/{id:\d+}/update', ['App\Controllers\Admin\ProductAdminController','update']);
    $r->addRoute('POST', '/admin/products/{id:\d+}/delete', ['App\Controllers\Admin\ProductAdminController','destroy']);
    $r->addRoute('GET',  '/admin/products/import',         ['App\Controllers\Admin\ProductAdminController','importForm']);
    $r->addRoute('POST', '/admin/products/import',         ['App\Controllers\Admin\ProductAdminController','import']);

    // Orders
    $r->addRoute('GET',  '/admin/orders',                 ['App\Controllers\Admin\OrderAdminController','index']);
    $r->addRoute('GET',  '/admin/orders/{id:\d+}',        ['App\Controllers\Admin\OrderAdminController','show']);
    $r->addRoute('POST', '/admin/orders/{id:\d+}/status', ['App\Controllers\Admin\OrderAdminController','updateStatus']);
    $r->addRoute('POST', '/admin/orders/export',          ['App\Controllers\Admin\OrderAdminController','exportCsv']);

    // Reviews
    $r->addRoute('GET',  '/admin/reviews',                 ['App\Controllers\Admin\ReviewAdminController','index']);
    $r->addRoute('POST', '/admin/reviews/{id:\d+}/approve',['App\Controllers\Admin\ReviewAdminController','approve']);
    $r->addRoute('POST', '/admin/reviews/{id:\d+}/reject', ['App\Controllers\Admin\ReviewAdminController','reject']);
    $r->addRoute('POST', '/admin/reviews/{id:\d+}/delete', ['App\Controllers\Admin\ReviewAdminController','destroy']);

    // Warehouses + Stock
    $r->addRoute('GET',  '/admin/warehouses',                 ['App\Controllers\Admin\WarehouseAdminController','index']);
    $r->addRoute('GET',  '/admin/warehouses/create',          ['App\Controllers\Admin\WarehouseAdminController','create']);
    $r->addRoute('POST', '/admin/warehouses',                 ['App\Controllers\Admin\WarehouseAdminController','store']);
    $r->addRoute('GET',  '/admin/warehouses/{id:\d+}/edit',   ['App\Controllers\Admin\WarehouseAdminController','edit']);
    $r->addRoute('POST', '/admin/warehouses/{id:\d+}',        ['App\Controllers\Admin\WarehouseAdminController','update']);

    $r->addRoute('GET',  '/admin/products/{id:\d+}/stock',    ['App\Controllers\Admin\ProductStockAdminController','index']);
    $r->addRoute('POST', '/admin/products/{id:\d+}/stock/add',['App\Controllers\Admin\ProductStockAdminController','add']);
    $r->addRoute('POST', '/admin/products/{id:\d+}/stock/out',['App\Controllers\Admin\ProductStockAdminController','out']);
    $r->addRoute('POST', '/admin/products/{id:\d+}/stock/transfer',['App\Controllers\Admin\ProductStockAdminController','transfer']);


    /* ============================================================
     *  API ROUTES
     * ============================================================ */

    // Auth
    $r->addRoute('POST','/api/v1/auth/register', ['App\Controllers\Api\AuthApiController','register']);
    $r->addRoute('POST','/api/v1/auth/login',    ['App\Controllers\Api\AuthApiController','login']);
    $r->addRoute('POST','/api/v1/auth/refresh',  ['App\Controllers\Api\AuthApiController','refresh']);

    // Products
    $r->addRoute('GET', '/api/v1/products',       ['App\Controllers\Api\ProductApiController','index']);
    $r->addRoute('GET', '/api/v1/products/{slugOrId}', ['App\Controllers\Api\ProductApiController','show']);

    // Orders
    $r->addRoute('GET',  '/api/v1/orders', ['App\Controllers\Api\OrderApiController','index']);
    $r->addRoute('POST', '/api/v1/orders', ['App\Controllers\Api\OrderApiController','create']);

    // Coupons
    $r->addRoute('POST','/api/v1/cart/coupon/apply',  ['App\Controllers\Api\CouponApiController','apply']);
    $r->addRoute('POST','/api/v1/cart/coupon/remove', ['App\Controllers\Api\CouponApiController','remove']);

    // Wishlist
    $r->addRoute('GET',  '/api/v1/wishlist', ['App\Controllers\Api\WishlistApiController','index']);
    $r->addRoute('POST', '/api/v1/wishlist/add', ['App\Controllers\Api\WishlistApiController','add']);
    $r->addRoute('POST', '/api/v1/wishlist/remove', ['App\Controllers\Api\WishlistApiController','remove']);

    // Compare
    $r->addRoute('GET',  '/api/v1/compare', ['App\Controllers\Api\CompareApiController','index']);
    $r->addRoute('POST', '/api/v1/compare/add', ['App\Controllers\Api\CompareApiController','add']);
    $r->addRoute('POST', '/api/v1/compare/remove', ['App\Controllers\Api\CompareApiController','remove']);

    // Reviews API
    $r->addRoute('GET',  '/api/v1/products/{slugOrId}/reviews', ['App\Controllers\Api\ReviewApiController','index']);
    $r->addRoute('POST', '/api/v1/products/{slugOrId}/reviews', ['App\Controllers\Api\ReviewApiController','store']);

    // Search API
    $r->addRoute('GET', '/api/v1/search',  ['App\Controllers\Api\SearchApiController','index']);
    $r->addRoute('GET', '/api/v1/suggest', ['App\Controllers\Api\SearchApiController','suggest']);

    // Payment Webhooks
    $r->addRoute('POST', '/api/webhook/stripe', ['App\Controllers\Api\WebhookController','stripe']);
    $r->addRoute('POST', '/api/webhook/paypal', ['App\Controllers\Api\WebhookController','paypal']);

});
