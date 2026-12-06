<?php

namespace Kestrel\Engine\Style;

/**
 * Kestrel Icon System.
 * 
 * Maps icon names to cross-platform icon sets.
 * 
 *   <icon name="home" />
 *   <icon name="settings" />
 *   <icon name="user" />
 * 
 * Each platform renderer uses the mapped icon identifier.
 */
class IconMapper
{
    /**
     * Icon name → platform-specific identifiers.
     */
    public static array $ICONS = [
        'home' => [
            'web' => '🏠',
            'android' => 'ic_home',
            'ios' => 'house',
            'windows' => 'Home',
            'linux' => 'go-home',
        ],
        'settings' => [
            'web' => '⚙️',
            'android' => 'ic_settings',
            'ios' => 'gear',
            'windows' => 'Setting',
            'linux' => 'preferences-system',
        ],
        'user' => [
            'web' => '👤',
            'android' => 'ic_person',
            'ios' => 'person',
            'windows' => 'User',
            'linux' => 'avatar-default',
        ],
        'search' => [
            'web' => '🔍',
            'android' => 'ic_search',
            'ios' => 'magnifyingglass',
            'windows' => 'Search',
            'linux' => 'edit-find',
        ],
        'menu' => [
            'web' => '☰',
            'android' => 'ic_menu',
            'ios' => 'line.3.horizontal',
            'windows' => 'Menu',
            'linux' => 'open-menu',
        ],
        'close' => [
            'web' => '✕',
            'android' => 'ic_close',
            'ios' => 'xmark',
            'windows' => 'Cancel',
            'linux' => 'window-close',
        ],
        'back' => [
            'web' => '←',
            'android' => 'ic_arrow_back',
            'ios' => 'chevron.left',
            'windows' => 'Back',
            'linux' => 'go-previous',
        ],
        'forward' => [
            'web' => '→',
            'android' => 'ic_arrow_forward',
            'ios' => 'chevron.right',
            'windows' => 'Forward',
            'linux' => 'go-next',
        ],
        'add' => [
            'web' => '+',
            'android' => 'ic_add',
            'ios' => 'plus',
            'windows' => 'Add',
            'linux' => 'list-add',
        ],
        'delete' => [
            'web' => '🗑',
            'android' => 'ic_delete',
            'ios' => 'trash',
            'windows' => 'Delete',
            'linux' => 'edit-delete',
        ],
        'edit' => [
            'web' => '✏️',
            'android' => 'ic_edit',
            'ios' => 'pencil',
            'windows' => 'Edit',
            'linux' => 'document-edit',
        ],
        'save' => [
            'web' => '💾',
            'android' => 'ic_save',
            'ios' => 'square.and.arrow.down',
            'windows' => 'Save',
            'linux' => 'document-save',
        ],
        'refresh' => [
            'web' => '🔄',
            'android' => 'ic_refresh',
            'ios' => 'arrow.clockwise',
            'windows' => 'Refresh',
            'linux' => 'view-refresh',
        ],
        'notification' => [
            'web' => '🔔',
            'android' => 'ic_notifications',
            'ios' => 'bell',
            'windows' => 'Notification',
            'linux' => 'notification',
        ],
        'email' => [
            'web' => '✉️',
            'android' => 'ic_email',
            'ios' => 'envelope',
            'windows' => 'Mail',
            'linux' => 'mail-unread',
        ],
        'lock' => [
            'web' => '🔒',
            'android' => 'ic_lock',
            'ios' => 'lock',
            'windows' => 'Lock',
            'linux' => 'lock',
        ],
        'check' => [
            'web' => '✓',
            'android' => 'ic_check',
            'ios' => 'checkmark',
            'windows' => 'Accept',
            'linux' => 'emblem-checked',
        ],
        'warning' => [
            'web' => '⚠️',
            'android' => 'ic_warning',
            'ios' => 'exclamationmark.triangle',
            'windows' => 'Warning',
            'linux' => 'dialog-warning',
        ],
        'info' => [
            'web' => 'ℹ️',
            'android' => 'ic_info',
            'ios' => 'info.circle',
            'windows' => 'Info',
            'linux' => 'dialog-information',
        ],
        'camera' => [
            'web' => '📷',
            'android' => 'ic_camera',
            'ios' => 'camera',
            'windows' => 'Camera',
            'linux' => 'camera-photo',
        ],
        'location' => [
            'web' => '📍',
            'android' => 'ic_location',
            'ios' => 'location',
            'windows' => 'MapPin',
            'linux' => 'mark-location',
        ],
        'chart' => [
            'web' => '📊',
            'android' => 'ic_chart',
            'ios' => 'chart.bar',
            'windows' => 'Chart',
            'linux' => 'office-chart-bar',
        ],
        'download' => [
            'web' => '⬇️',
            'android' => 'ic_download',
            'ios' => 'arrow.down.circle',
            'windows' => 'Download',
            'linux' => 'document-save-as',
        ],
        'upload' => [
            'web' => '⬆️',
            'android' => 'ic_upload',
            'ios' => 'arrow.up.circle',
            'windows' => 'Upload',
            'linux' => 'document-open',
        ],
    ];

    /**
     * Get the icon identifier for a specific platform.
     */
    public static function get(string $name, string $platform = 'web'): string
    {
        $icon = self::$ICONS[$name] ?? null;
        if ($icon === null) return $name;
        return $icon[$platform] ?? $icon['web'] ?? $name;
    }

    /**
     * Check if an icon name exists.
     */
    public static function has(string $name): bool
    {
        return isset(self::$ICONS[$name]);
    }

    /**
     * Get all available icon names.
     */
    public static function all(): array
    {
        return array_keys(self::$ICONS);
    }

    /**
     * Register a custom icon.
     */
    public static function register(string $name, array $platforms): void
    {
        self::$ICONS[$name] = $platforms;
    }
}
