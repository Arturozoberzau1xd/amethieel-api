<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Cloudinary\Cloudinary;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    /**
     * Catálogo público.
     * Solo muestra productos activos.
     */
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->where('active', true)
            ->orderByDesc('id')
            ->get();

        /*
         * Compatibilidad temporal con productos viejos
         * que todavía tengan una imagen guardada en
         * storage de Laravel.
         */
        $products->each(function (Product $product) {
            $this->prepareImageUrl($product);
        });

        return response()->json($products);
    }

    /**
     * Lista de productos para el administrador.
     */
    public function adminIndex(): JsonResponse
    {
        $products = Product::query()
            ->orderByDesc('id')
            ->get();

        $products->each(function (Product $product) {
            $this->prepareImageUrl($product);
        });

        return response()->json($products);
    }

    /**
     * Crear producto.
     */
    public function store(
        StoreProductRequest $request
    ): JsonResponse {
        $data = $request->validated();

        /*
         * "image" contiene un UploadedFile.
         * No debemos intentar guardarlo directamente
         * en MySQL.
         */
        unset($data['image']);

        /*
         * Subir imagen a Cloudinary.
         */
        if ($request->hasFile('image')) {
            try {
                $imageData = $this->uploadImage(
                    $request->file('image')
                );

                $data['image_url'] =
                    $imageData['url'];

                $data['image_public_id'] =
                    $imageData['public_id'];

                /*
                 * Ya no utilizamos la columna image
                 * para los productos nuevos.
                 */
                $data['image'] = null;
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' =>
                        'No se pudo subir la imagen. Inténtalo nuevamente.',
                ], 500);
            }
        }

        $product = Product::create($data);

        return response()->json([
            'message' =>
                'Producto creado correctamente.',
            'product' => $product,
        ], 201);
    }

    /**
     * Mostrar un producto público.
     */
    public function show(
        Product $product
    ): JsonResponse {
        if (!$product->active) {
            return response()->json([
                'message' =>
                    'Producto no encontrado.',
            ], 404);
        }

        $this->prepareImageUrl($product);

        return response()->json($product);
    }

    /**
     * Actualizar producto.
     */
    public function update(
        UpdateProductRequest $request,
        Product $product
    ): JsonResponse {
        $data = $request->validated();

        /*
         * Evitamos enviar el UploadedFile a MySQL.
         */
        unset($data['image']);

        $oldPublicId =
            $product->image_public_id;

        $newPublicId = null;

        /*
         * Si enviaron una imagen nueva,
         * primero la subimos a Cloudinary.
         */
        if ($request->hasFile('image')) {
            try {
                $imageData = $this->uploadImage(
                    $request->file('image')
                );

                $data['image_url'] =
                    $imageData['url'];

                $data['image_public_id'] =
                    $imageData['public_id'];

                $data['image'] = null;

                $newPublicId =
                    $imageData['public_id'];
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' =>
                        'No se pudo subir la nueva imagen.',
                ], 500);
            }
        }

        try {
            $product->update($data);
        } catch (Throwable $exception) {

            /*
             * Si la BD falla después de haber subido
             * una imagen nueva, intentamos eliminar
             * esa imagen para no dejar basura
             * en Cloudinary.
             */
            if ($newPublicId) {
                try {
                    $this->deleteImage(
                        $newPublicId
                    );
                } catch (Throwable $cloudinaryException) {
                    report($cloudinaryException);
                }
            }

            throw $exception;
        }

        /*
         * Si la actualización fue exitosa y había
         * una imagen anterior en Cloudinary,
         * la eliminamos.
         */
        if (
            $newPublicId &&
            $oldPublicId &&
            $oldPublicId !== $newPublicId
        ) {
            try {
                $this->deleteImage(
                    $oldPublicId
                );
            } catch (Throwable $exception) {
                /*
                 * No hacemos fallar la actualización
                 * solo porque no se pudo borrar
                 * la fotografía anterior.
                 */
                report($exception);
            }
        }

        $product->refresh();

        $this->prepareImageUrl($product);

        return response()->json([
            'message' =>
                'Producto actualizado correctamente.',
            'product' => $product,
        ]);
    }

    /**
     * Eliminar producto.
     *
     * Como Product utiliza SoftDeletes,
     * NO eliminamos todavía la imagen
     * de Cloudinary.
     */
    public function destroy(
        Product $product
    ): JsonResponse {
        $product->delete();

        return response()->json([
            'message' =>
                'Producto eliminado correctamente.',
        ]);
    }

    /**
     * Subir una imagen a Cloudinary.
     */
    private function uploadImage(
        $file
    ): array {
        $cloudinary = $this->cloudinary();

        $upload = $cloudinary
            ->uploadApi()
            ->upload(
                $file->getRealPath(),
                [
                    'folder' =>
                        'amethieel/products',

                    'resource_type' =>
                        'image',
                ]
            );

        return [
            'url' =>
                $upload['secure_url'],

            'public_id' =>
                $upload['public_id'],
        ];
    }

    /**
     * Eliminar imagen de Cloudinary.
     */
    private function deleteImage(
        string $publicId
    ): void {
        $this->cloudinary()
            ->uploadApi()
            ->destroy(
                $publicId,
                [
                    'invalidate' => true,
                ]
            );
    }

    /**
     * Crear instancia de Cloudinary.
     */
   private function cloudinary(): Cloudinary
{
    $cloudName =
        config('services.cloudinary.cloud_name');

    $apiKey =
        config('services.cloudinary.api_key');

    $apiSecret =
        config('services.cloudinary.api_secret');

    if (
        !$cloudName ||
        !$apiKey ||
        !$apiSecret
    ) {
        throw new RuntimeException(
            'Las credenciales de Cloudinary no están configuradas.'
        );
    }

    return new Cloudinary([
        'cloud' => [
            'cloud_name' => $cloudName,
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
        ],

        'url' => [
            'secure' => true,
        ],
    ]);
}

    /**
     * Compatibilidad con imágenes antiguas.
     *
     * Si ya tiene image_url de Cloudinary,
     * no hacemos nada.
     *
     * Si todavía es un producto viejo
     * con la columna "image", generamos
     * temporalmente la URL de storage.
     */
    private function prepareImageUrl(
        Product $product
    ): void {
        if ($product->image_url) {
            return;
        }

        if ($product->image) {
            $product->image_url =
                asset(
                    'storage/' .
                    $product->image
                );
        }
    }
}