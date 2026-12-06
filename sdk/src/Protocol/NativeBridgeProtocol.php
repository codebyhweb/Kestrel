<?php

namespace Kestrel\Protocol;

/**
 * Native Bridge Protocol — the single gateway to platform capabilities.
 * 
 * VXS Part IX:
 * 
 *   camera()->capture()
 *     → NativeBridge.call("camera", "capture", [])
 *       → Android: CameraController.takePicture()
 *       → iOS: AVCapturePhotoOutput.capture()
 *       → Windows: MediaCapture.CapturePhotoAsync()
 * 
 * Every native capability is a module speaking the Module Protocol.
 * The bridge resolves the current platform's implementation.
 */
interface NativeBridgeProtocol
{
    /**
     * Route a unified API call to the current platform's implementation.
     */
    public function call(string $module, string $method, array $params = []): mixed;

    /**
     * Register a module implementation for a platform.
     */
    public function register(string $module, string $platform, string $class): void;

    /**
     * Check if a module is available on the current platform.
     */
    public function available(string $module): bool;
}
