<?php

use think\Route;

// Liveness and readiness endpoints.
Route::get('/', 'index/Health/index');
Route::get('/api', 'index/Health/index');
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
