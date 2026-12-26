<?php

use App\Exceptions\CategoryAlreadyExistsException;
use App\Exceptions\CategoryDeletionException;
use App\Exceptions\CategoryNotCreatedException;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\CategoryUpdateException;
use App\Exceptions\DefaultCategoryDeletionException;
use App\Exceptions\FolderNotCreatedException;
use App\Exceptions\ImageStorageException;
use App\Exceptions\InvalidImageException;
use App\Exceptions\ProductNotCreatedException;
use App\Exceptions\ProductNotFoundException;
use App\Exceptions\ProductUpdateException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Where to send a signed-in admin who opens /login again.
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Expected "the user did something we refuse" errors are not bugs,
        // so they are not written to the error log.
        $exceptions->dontReport([
            ProductNotFoundException::class,
            CategoryNotFoundException::class,
            CategoryAlreadyExistsException::class,
            DefaultCategoryDeletionException::class,
            InvalidImageException::class,
        ]);

        // "Not found" -> a friendly 404 page for visitors, or back to the list for the admin.
        $exceptions->render(function (ProductNotFoundException|CategoryNotFoundException $e, Request $request) {
            if ($request->routeIs('admin.*')) {
                $index = $e instanceof ProductNotFoundException
                    ? 'admin.products.index'
                    : 'admin.categories.index';

                return redirect()->route($index)->with('errorMessage', $e->getMessage());
            }

            return response()->view('errors.404', [], 404);
        });

        // Every other service error inside the admin panel -> go back to the
        // page the admin came from, keep what they typed, and show the message.
        $exceptions->render(function (
            CategoryAlreadyExistsException|CategoryDeletionException|CategoryNotCreatedException|
            CategoryUpdateException|DefaultCategoryDeletionException|FolderNotCreatedException|
            ImageStorageException|InvalidImageException|ProductNotCreatedException|
            ProductUpdateException|InvalidArgumentException $e,
            Request $request
        ) {
            if (! $request->routeIs('admin.*')) {
                return null; // let Laravel show its normal error page
            }

            return back()->withInput()->with('errorMessage', $e->getMessage());
        });
    })->create();
