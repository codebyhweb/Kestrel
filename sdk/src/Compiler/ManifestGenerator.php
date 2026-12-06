<?php

namespace Kestrel\Compiler;

use Kestrel\Manifest;

/**
 * Kestrel Manifest Generator — from kestrel.yaml to platform manifests.
 * 
 * The compiler reads kestrel.yaml and generates everything platform-specific:
 * 
 *   kestrel.yaml
 *      │
 *      ├─→ Android: AndroidManifest.xml, launcher icons, splash theme
 *      ├─→ iOS:  Info.plist, app icons, launch screen
 *      ├─→ Windows: Package.appxmanifest, icons, splash
 *      ├─→ Web: manifest.json, favicon, service worker
 *      └─→ Linux: .desktop entry, icons
 * 
 * Developers never edit platform manifests directly.
 * They edit kestrel.yaml. The compiler does the rest.
 * 
 * If they need to customize something on a single platform,
 * they can "eject" that platform's manifest — but that's an explicit choice.
 */
class ManifestGenerator
{
    private Manifest $manifest;
    private string $outputDir;

    public function __construct(Manifest $manifest, string $outputDir)
    {
        $this->manifest = $manifest;
        $this->outputDir = $outputDir;
    }

    /**
     * Generate all platform manifests.
     */
    public function generateAll(): array
    {
        $generated = [];

        foreach ($this->manifest->platforms() as $platform) {
            $method = 'generate' . ucfirst($platform);
            if (method_exists($this, $method)) {
                $files = $this->$method();
                $generated[$platform] = $files;
            }
        }

        return $generated;
    }

    /**
     * Generate manifests for a specific platform.
     */
    public function generate(string $platform): array
    {
        $method = 'generate' . ucfirst($platform);
        if (!method_exists($this, $method)) {
            return [];
        }
        return $this->$method();
    }

    // ──────────────────────────────────────────────
    // Android
    // ──────────────────────────────────────────────

    /**
     * Generate AndroidManifest.xml.
     */
    public function generateAndroid(): array
    {
        $files = [];
        $androidDir = $this->outputDir . '/android';

        // AndroidManifest.xml
        $permissions = '';
        foreach ($this->manifest->permissions() as $perm) {
            $androidPerm = $this->androidPermission($perm);
            if ($androidPerm) {
                $permissions .= "    <uses-permission android:name=\"{$androidPerm}\" />\n";
            }
        }

        // Deep links
        $intentFilters = '';
        foreach ($this->manifest->links() as $link) {
            if (str_starts_with($link, 'http')) {
                $parsed = parse_url($link);
                $host = $parsed['host'] ?? '';
                $scheme = $parsed['scheme'] ?? 'https';
                $path = $parsed['path'] ?? '/';
                $intentFilters .= <<<XML
        <intent-filter android:autoVerify="true">
            <action android:name="android.intent.action.VIEW" />
            <category android:name="android.intent.category.DEFAULT" />
            <category android:name="android.intent.category.BROWSABLE" />
            <data android:scheme="{$scheme}" android:host="{$host}" android:pathPrefix="{$path}" />
        </intent-filter>

XML;
            } else {
                $scheme = str_replace(['://', '/'], '', $link);
                $intentFilters .= <<<XML
        <intent-filter>
            <action android:name="android.intent.action.VIEW" />
            <category android:name="android.intent.category.DEFAULT" />
            <category android:name="android.intent.category.BROWSABLE" />
            <data android:scheme="{$scheme}" />
        </intent-filter>

XML;
            }
        }

        $manifest = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<manifest xmlns:android="http://schemas.android.com/apk/res/android"
    package="{$this->manifest->id()}"
    android:versionCode="{$this->manifest->build()}"
    android:versionName="{$this->manifest->version()}">

    <uses-sdk android:minSdkVersion="24" android:targetSdkVersion="34" />

{$permissions}
    <application
        android:label="{$this->manifest->name()}"
        android:icon="@mipmap/ic_launcher"
        android:roundIcon="@mipmap/ic_launcher_round"
        android:supportsRtl="true"
        android:theme="@style/Theme.Kestrel">

        <activity
            android:name=".MainActivity"
            android:exported="true"
            android:theme="@style/Theme.Kestrel.Splash">
{$intentFilters}
            <intent-filter>
                <action android:name="android.intent.action.MAIN" />
                <category android:name="android.intent.category.LAUNCHER" />
            </intent-filter>
        </activity>
    </application>
</manifest>
XML;

        $files['AndroidManifest.xml'] = $manifest;

        // Splash theme
        $splashColor = $this->manifest->splashBackground();
        $files['res/values/themes.xml'] = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<resources>
    <style name="Theme.Kestrel" parent="Theme.Material3.DayNight.NoActionBar">
        <item name="colorPrimary">{$this->manifest->themePrimary()}</item>
    </style>
    <style name="Theme.Kestrel.Splash" parent="Theme.Kestrel">
        <item name="android:windowBackground">{$splashColor}</item>
    </style>
</resources>
XML;

        // Strings
        $files['res/values/strings.xml'] = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<resources>
    <string name="app_name">{$this->manifest->name()}</string>
</resources>
XML;

        return $files;
    }

    /**
     * Map Kestrel permissions to Android permissions.
     */
    private function androidPermission(string $perm): ?string
    {
        return [
            'camera' => 'android.permission.CAMERA',
            'location' => 'android.permission.ACCESS_FINE_LOCATION',
            'storage' => 'android.permission.READ_EXTERNAL_STORAGE',
            'notifications' => 'android.permission.POST_NOTIFICATIONS',
            'microphone' => 'android.permission.RECORD_AUDIO',
            'contacts' => 'android.permission.READ_CONTACTS',
            'bluetooth' => 'android.permission.BLUETOOTH',
            'nfc' => 'android.permission.NFC',
        ][$perm] ?? null;
    }

    // ──────────────────────────────────────────────
    // iOS
    // ──────────────────────────────────────────────

    /**
     * Generate Info.plist.
     */
    public function generateIos(): array
    {
        $files = [];
        $iosDir = $this->outputDir . '/ios';

        $usageDescriptions = '';
        foreach ($this->manifest->permissions() as $perm) {
            $desc = $this->manifest->permissionDescription($perm);
            $plistKey = $this->iosPermissionKey($perm);
            if ($plistKey) {
                $usageDescriptions .= "    <key>{$plistKey}</key>\n";
                $usageDescriptions .= "    <string>{$desc}</string>\n";
            }
        }

        // Deep links
        $cfUrlTypes = '';
        $assoDomains = '';
        foreach ($this->manifest->links() as $i => $link) {
            if (str_starts_with($link, 'http')) {
                $parsed = parse_url($link);
                $host = $parsed['host'] ?? '';
                $assoDomains .= "        <string>applinks:{$host}</string>\n";
            } else {
                $scheme = str_replace(['://', '/'], '', $link);
                $cfUrlTypes .= <<<XML
    <key>CFBundleURLTypes</key>
    <array>
        <dict>
            <key>CFBundleURLName</key>
            <string>{$this->manifest->id()}</string>
            <key>CFBundleURLSchemes</key>
            <array>
                <string>{$scheme}</string>
            </array>
        </dict>
    </array>
XML;
            }
        }

        $files['Info.plist'] = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>CFBundleDevelopmentRegion</key>
    <string>{$this->manifest->defaultLocale()}</string>
    <key>CFBundleDisplayName</key>
    <string>{$this->manifest->name()}</string>
    <key>CFBundleExecutable</key>
    <string>\$(EXECUTABLE_NAME)</string>
    <key>CFBundleIdentifier</key>
    <string>{$this->manifest->id()}</string>
    <key>CFBundleInfoDictionaryVersion</key>
    <string>6.0</string>
    <key>CFBundleName</key>
    <string>{$this->manifest->name()}</string>
    <key>CFBundlePackageType</key>
    <string>APPL</string>
    <key>CFBundleShortVersionString</key>
    <string>{$this->manifest->version()}</string>
    <key>CFBundleVersion</key>
    <string>{$this->manifest->build()}</string>
    <key>LSRequiresIPhoneOS</key>
    <true/>
    <key>UILaunchStoryboardName</key>
    <string>LaunchScreen</key>
    <key>UIRequiredDeviceCapabilities</key>
    <array>
        <string>arm64</string>
    </array>
{$usageDescriptions}{$cfUrlTypes}
</dict>
</plist>
XML;

        // Associated domains for universal links
        if ($assoDomains) {
            $files['apple-app-site-association'] = json_encode([
                'applinks' => [
                    'apps' => [],
                    'details' => [
                        [
                            'appID' => $this->manifest->id(),
                            'paths' => ['*'],
                        ]
                    ]
                ]
            ], JSON_PRETTY_PRINT);
        }

        return $files;
    }

    /**
     * Map Kestrel permissions to iOS Info.plist keys.
     */
    private function iosPermissionKey(string $perm): ?string
    {
        return [
            'camera' => 'NSCameraUsageDescription',
            'location' => 'NSLocationWhenInUseUsageDescription',
            'storage' => 'NSPhotoLibraryUsageDescription',
            'notifications' => null,
            'microphone' => 'NSMicrophoneUsageDescription',
            'contacts' => 'NSContactsUsageDescription',
            'bluetooth' => 'NSBluetoothAlwaysUsageDescription',
            'nfc' => null,
        ][$perm] ?? null;
    }

    // ──────────────────────────────────────────────
    // Windows
    // ──────────────────────────────────────────────

    /**
     * Generate Package.appxmanifest.
     */
    public function generateWindows(): array
    {
        $files = [];

        $capabilities = '';
        foreach ($this->manifest->permissions() as $perm) {
            $winCap = $this->windowsCapability($perm);
            if ($winCap) {
                $capabilities .= "    <Capability Name=\"{$winCap}\" />\n";
            }
        }

        // Deep links
        $protocols = '';
        foreach ($this->manifest->links() as $link) {
            if (!str_starts_with($link, 'http')) {
                $scheme = str_replace(['://', '/'], '', $link);
                $protocols .= "    <uap:Protocol Name=\"{$scheme}\" />\n";
            }
        }

        $id = str_replace('.', '', $this->manifest->id());
        $files['Package.appxmanifest'] = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<Package xmlns="http://schemas.microsoft.com/appx/manifest/foundation/windows10"
         xmlns:uap="http://schemas.microsoft.com/appx/manifest/uap/windows10"
         xmlns:rescap="http://schemas.microsoft.com/appx/manifest/foundation/windows10/restrictedcapabilities">

    <Identity Name="{$id}" Publisher="CN={$this->manifest->name()}" Version="{$this->manifest->version()}.{$this->manifest->build()}" />
    <Properties>
        <DisplayName>{$this->manifest->name()}</DisplayName>
        <PublisherDisplayName>{$this->manifest->name()}</PublisherDisplayName>
        <Logo>assets\icon.png</Logo>
    </Properties>
    <Capabilities>
{$capabilities}
    </Capabilities>
    <Applications>
        <Application Id="App" Executable="kestrel.exe" EntryPoint="Kestrel.App">
            <uap:VisualElements DisplayName="{$this->manifest->name()}" Description="{$this->manifest->description()}" Square150x150Logo="assets\icon.png" Square44x44Logo="assets\icon.png" BackgroundColor="{$this->manifest->splashBackground()}">
                <uap:SplashScreen Image="assets\splash.png" BackgroundColor="{$this->manifest->splashBackground()}" />
            </uap:VisualElements>
            <Extensions>
{$protocols}
            </Extensions>
        </Application>
    </Applications>
</Package>
XML;

        return $files;
    }

    /**
     * Map Kestrel permissions to Windows capabilities.
     */
    private function windowsCapability(string $perm): ?string
    {
        return [
            'camera' => 'webcam',
            'location' => 'location',
            'storage' => 'broadFileSystemAccess',
            'notifications' => 'userNotificationListener',
            'microphone' => 'microphone',
            'contacts' => 'contacts',
            'bluetooth' => 'bluetooth',
        ][$perm] ?? null;
    }

    // ──────────────────────────────────────────────
    // Web (PWA)
    // ──────────────────────────────────────────────

    /**
     * Generate web manifest (PWA).
     */
    public function generateWeb(): array
    {
        $files = [];

        $icons = [];
        $sizes = [192, 512];
        foreach ($sizes as $size) {
            $icons[] = [
                'src' => "/icons/icon-{$size}x{$size}.png",
                'sizes' => "{$size}x{$size}",
                'type' => 'image/png',
            ];
        }

        $files['manifest.json'] = json_encode([
            'name' => $this->manifest->name(),
            'short_name' => substr($this->manifest->name(), 0, 12),
            'description' => $this->manifest->description(),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => $this->manifest->splashBackground(),
            'theme_color' => $this->manifest->themePrimary(),
            'icons' => $icons,
            'lang' => $this->manifest->defaultLocale(),
            'scope' => '/',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        // Service worker stub
        $files['service-worker.js'] = <<<JS
// Kestrel Service Worker — generated from manifest
const CACHE_NAME = 'kestrel-{$this->manifest->version()}';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll([
                '/',
                '/manifest.json',
            ]);
        })
    );
});

self.addEventListener('fetch', (event) => {
    event.respondWith(
        caches.match(event.request).then((response) => {
            return response || fetch(event.request);
        })
    );
});
JS;

        return $files;
    }

    // ──────────────────────────────────────────────
    // Linux
    // ──────────────────────────────────────────────

    /**
     * Generate Linux .desktop file.
     */
    public function generateLinux(): array
    {
        $files = [];

        $files["{$this->manifest->id()}.desktop"] = <<<INI
[Desktop Entry]
Type=Application
Name={$this->manifest->name()}
Comment={$this->manifest->description()}
Exec=kestrel
Icon={$this->manifest->id()}
Terminal=false
Categories=Utility;
StartupNotify=true
INI;

        // AppStream metadata
        $files["{$this->manifest->id()}.appdata.xml"] = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<component type="desktop">
    <id>{$this->manifest->id()}</id>
    <name>{$this->manifest->name()}</name>
    <summary>{$this->manifest->description()}</summary>
    <metadata_license>CC0-1.0</metadata_license>
    <project_license>MIT</project_license>
</component>
XML;

        return $files;
    }

    // ──────────────────────────────────────────────
    // macOS
    // ──────────────────────────────────────────────

    /**
     * Generate macOS Info.plist (standalone, not iOS-derived).
     */
    public function generateMacos(): array
    {
        $files = [];

        $files['Info.plist'] = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>CFBundleDevelopmentRegion</key>
    <string>{$this->manifest->defaultLocale()}</string>
    <key>CFBundleDisplayName</key>
    <string>{$this->manifest->name()}</string>
    <key>CFBundleExecutable</key>
    <string>\$(EXECUTABLE_NAME)</string>
    <key>CFBundleIdentifier</key>
    <string>{$this->manifest->id()}</string>
    <key>CFBundleInfoDictionaryVersion</key>
    <string>6.0</string>
    <key>CFBundleName</key>
    <string>{$this->manifest->name()}</string>
    <key>CFBundlePackageType</key>
    <string>APPL</string>
    <key>CFBundleShortVersionString</key>
    <string>{$this->manifest->version()}</string>
    <key>CFBundleVersion</key>
    <string>{$this->manifest->build()}</string>
    <key>LSMinimumSystemVersion</key>
    <string>11.0</string>
    <key>NSHighResolutionCapable</key>
    <true/>
</dict>
</plist>
XML;

        return $files;
    }
}
