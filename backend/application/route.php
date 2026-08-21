<?php

use think\Route;

// Liveness and readiness endpoints.
Route::get('/', 'index/Health/index');
Route::get('/health', 'index/Health/index');
Route::get('/api/health', 'index/Health/index');
Route::get('/api/health/live', 'index/Health/live');
Route::get('/api/health/ready', 'index/Health/ready');

// Authentication and session plumbing. The local credential endpoint is
// intentionally environment-backed until the first business user model lands.
Route::get('/login', 'index/Login/index');
Route::post('/login', 'index/Login/login');
Route::get('/api/login', 'index/Login/index');
Route::post('/api/login', 'index/Login/login');
Route::get('/me', 'index/Session/me');
Route::get('/api/me', 'index/Session/me');
Route::get('/getCsrfToken', 'index/Session/csrf');
Route::get('/api/getCsrfToken', 'index/Session/csrf');
Route::get('/api/csrf-token', 'index/Session/csrf');
Route::post('/logout', 'index/Session/logout');
Route::post('/api/logout', 'index/Session/logout');

// Basic information: products. Both forms exist because the Vue dev proxy
// rewrites /api/... to /... before forwarding.
Route::get('/products', 'index/Product/index');
Route::post('/products', 'index/Product/save');
Route::put('/products/:id', 'index/Product/update', array(), array('id' => '\d+'));
Route::delete('/products/:id', 'index/Product/delete', array(), array('id' => '\d+'));
Route::get('/api/products', 'index/Product/index');
Route::post('/api/products', 'index/Product/save');
Route::put('/api/products/:id', 'index/Product/update', array(), array('id' => '\d+'));
Route::delete('/api/products/:id', 'index/Product/delete', array(), array('id' => '\d+'));

// Basic information: product categories (file-manager style tree).
Route::get('/product-categories', 'index/ProductCategory/index');
Route::post('/product-categories', 'index/ProductCategory/save');
Route::put('/product-categories/:id', 'index/ProductCategory/update', array(), array('id' => '\d+'));
Route::delete('/product-categories/:id', 'index/ProductCategory/delete', array(), array('id' => '\d+'));
Route::get('/api/product-categories', 'index/ProductCategory/index');
Route::post('/api/product-categories', 'index/ProductCategory/save');
Route::put('/api/product-categories/:id', 'index/ProductCategory/update', array(), array('id' => '\d+'));
Route::delete('/api/product-categories/:id', 'index/ProductCategory/delete', array(), array('id' => '\d+'));

// Basic information: units (customers/suppliers) and their applicable price.
Route::get('/price-types', 'index/Unit/priceTypes');
Route::get('/api/price-types', 'index/Unit/priceTypes');

// Topbar weather proxy (IP/coordinate based, cached 30 minutes).
Route::get('/weather', 'index/Weather/index');
Route::get('/api/weather', 'index/Weather/index');

// Release notice (login page).
Route::get('/notice/latest', 'index/Notice/latest');
Route::get('/api/notice/latest', 'index/Notice/latest');
Route::get('/notice/history', 'index/Notice/history');
Route::get('/api/notice/history', 'index/Notice/history');

// Home dashboard overview.
Route::get('/dashboard', 'index/Dashboard/index');
Route::get('/api/dashboard', 'index/Dashboard/index');

// Business entry: sale orders (sales/delivery notes).
// 注意：ThinkPHP 5.0 路由按注册顺序前缀匹配，带 :id 的规则必须放在无参数规则之前，
// 否则 /sale-orders/2 会被 /sale-orders（index）先匹配。
Route::get('/api/sale-orders/next-no', 'index/SaleOrder/nextNo');
Route::get('/sale-orders/next-no', 'index/SaleOrder/nextNo');
Route::get('/api/sale-orders/:id', 'index/SaleOrder/detail', array(), array('id' => '\d+'));
Route::get('/sale-orders/:id', 'index/SaleOrder/detail', array(), array('id' => '\d+'));
Route::get('/api/sale-orders', 'index/SaleOrder/index');
Route::get('/sale-orders', 'index/SaleOrder/index');
Route::post('/api/sale-orders', 'index/SaleOrder/save');
Route::post('/sale-orders', 'index/SaleOrder/save');
Route::delete('/api/sale-orders/:id', 'index/SaleOrder/delete', array(), array('id' => '\d+'));
Route::delete('/sale-orders/:id', 'index/SaleOrder/delete', array(), array('id' => '\d+'));

// Business entry: purchase orders (purchase/delivery notes).
Route::get('/api/purchase-orders/next-no', 'index/PurchaseOrder/nextNo');
Route::get('/purchase-orders/next-no', 'index/PurchaseOrder/nextNo');
Route::get('/api/purchase-orders/:id', 'index/PurchaseOrder/detail', array(), array('id' => '\d+'));
Route::get('/purchase-orders/:id', 'index/PurchaseOrder/detail', array(), array('id' => '\d+'));
Route::get('/api/purchase-orders', 'index/PurchaseOrder/index');
Route::get('/purchase-orders', 'index/PurchaseOrder/index');
Route::post('/api/purchase-orders', 'index/PurchaseOrder/save');
Route::post('/purchase-orders', 'index/PurchaseOrder/save');
Route::delete('/api/purchase-orders/:id', 'index/PurchaseOrder/delete', array(), array('id' => '\d+'));
Route::delete('/purchase-orders/:id', 'index/PurchaseOrder/delete', array(), array('id' => '\d+'));

// Business entry: unified order list (all document types, with type filter).
Route::get('/api/entry-orders', 'index/EntryOrder/index');
Route::get('/entry-orders', 'index/EntryOrder/index');
Route::get('/units', 'index/Unit/index');
Route::post('/units', 'index/Unit/save');
Route::put('/units/:id', 'index/Unit/update', array(), array('id' => '\d+'));
Route::delete('/units/:id', 'index/Unit/delete', array(), array('id' => '\d+'));
Route::get('/api/units', 'index/Unit/index');
Route::post('/api/units', 'index/Unit/save');
Route::put('/api/units/:id', 'index/Unit/update', array(), array('id' => '\d+'));
Route::delete('/api/units/:id', 'index/Unit/delete', array(), array('id' => '\d+'));

// Basic information: unit categories (file-manager style tree).
Route::get('/unit-categories', 'index/UnitCategory/index');
Route::post('/unit-categories', 'index/UnitCategory/save');
Route::put('/unit-categories/:id', 'index/UnitCategory/update', array(), array('id' => '\d+'));
Route::delete('/unit-categories/:id', 'index/UnitCategory/delete', array(), array('id' => '\d+'));
Route::get('/api/unit-categories', 'index/UnitCategory/index');
Route::post('/api/unit-categories', 'index/UnitCategory/save');
Route::put('/api/unit-categories/:id', 'index/UnitCategory/update', array(), array('id' => '\d+'));
Route::delete('/api/unit-categories/:id', 'index/UnitCategory/delete', array(), array('id' => '\d+'));
