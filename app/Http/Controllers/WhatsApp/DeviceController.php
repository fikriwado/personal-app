<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsApp\PairDeviceRequest;
use App\Http\Requests\WhatsApp\StoreDeviceRequest;
use App\Http\Resources\WhatsApp\DeviceResource;
use App\Models\WhatsAppDevice;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\Exceptions\GowaAlreadyLoggedInException;
use App\Services\WhatsApp\Exceptions\GowaAuthenticationException;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\Exceptions\GowaUnavailableException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DeviceController extends Controller
{
    public function __construct(private readonly DeviceService $service) {}

    public function index(): AnonymousResourceCollection
    {
        return DeviceResource::collection($this->service->devicesForIndex());
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        try {
            $device = $this->service->create($request->string('name')->toString());
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'device' => new DeviceResource($device),
        ], 201);
    }

    public function destroy(WhatsAppDevice $device): JsonResponse|Response
    {
        try {
            $this->service->delete($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->noContent();
    }

    public function logout(WhatsAppDevice $device): JsonResponse
    {
        try {
            $device = $this->service->disconnect($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'device' => new DeviceResource($device),
        ]);
    }

    public function qr(WhatsAppDevice $device): JsonResponse
    {
        try {
            $payload = $this->service->startQr($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json($payload);
    }

    public function pair(PairDeviceRequest $request, WhatsAppDevice $device): JsonResponse
    {
        try {
            $payload = $this->service->startPairing($device, $request->string('phone')->toString());
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json($payload);
    }

    public function status(WhatsAppDevice $device): JsonResponse
    {
        try {
            $device = $this->service->refreshStatus($device);
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'device' => new DeviceResource($device),
        ]);
    }

    private function gowaError(GowaException $exception): JsonResponse
    {
        $status = match (true) {
            $exception instanceof GowaUnavailableException => 503,
            $exception instanceof GowaAuthenticationException => 502,
            $exception instanceof GowaAlreadyLoggedInException => 409,
            default => 422,
        };

        return response()->json(['message' => $exception->getMessage()], $status);
    }
}
