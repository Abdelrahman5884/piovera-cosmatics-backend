<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

trait ApiResponse
{
    protected function successResponse(
        mixed $data = null,
        string $message = 'تمت العملية بنجاح',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    protected function createdResponse(mixed $data = null, string $message = 'تم الإنشاء بنجاح'): JsonResponse
    {
        return $this->successResponse($data, $message, 201);
    }

    protected function paginatedOrCollectionResponse(
        mixed $items,
        string $resourceClass,
        string $message = 'تم جلب البيانات بنجاح'
    ): JsonResponse {
        if ($items instanceof LengthAwarePaginator) {
            /** @var ResourceCollection $collection */
            $collection = $resourceClass::collection($items->getCollection());

            return $this->successResponse(
                data: $collection->resolve(request()),
                message: $message,
                meta: [
                    'currentPage' => $items->currentPage(),
                    'lastPage' => $items->lastPage(),
                    'perPage' => $items->perPage(),
                    'total' => $items->total(),
                ]
            );
        }

        /** @var ResourceCollection $collection */
        $collection = $resourceClass::collection($items);

        return $this->successResponse(
            data: $collection->resolve(request()),
            message: $message,
        );
    }

    protected function resourceResponse(
        JsonResource $resource,
        string $message = 'تمت العملية بنجاح',
        int $status = 200
    ): JsonResponse {
        return $this->successResponse($resource->resolve(request()), $message, $status);
    }

    protected function errorResponse(
        string $message,
        int $status = 400,
        string $errorCode = 'ERROR',
        array $errors = []
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
            'errorCode' => $errorCode,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
