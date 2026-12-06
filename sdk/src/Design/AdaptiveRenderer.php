<?php

namespace Kestrel\Design;

use Kestrel\Engine\IR\ElementNode;
use Kestrel\Native\Bridge\PlatformDetector;

/**
 * Adaptive Renderer — maps semantic components to native widgets.
 * 
 * <Button> is not an HTML button. It's a semantic component.
 * The renderer decides what native control it becomes:
 * 
 *   Android → MaterialButton
 *   iOS     → UIButton
 *   Windows → Button (WinUI)
 *   Linux   → GtkButton
 *   Web     → <button>
 */
class AdaptiveRenderer
{
    /**
     * Semantic component → platform widget mapping.
     */
    const WIDGET_MAP = [
        'button' => [
            'android' => 'com.google.android.material.button.MaterialButton',
            'ios' => 'UIButton',
            'windows' => 'Button',
            'linux' => 'GtkButton',
            'macos' => 'NSButton',
            'web' => 'button',
        ],
        'input' => [
            'android' => 'com.google.android.material.textfield.TextInputEditText',
            'ios' => 'UITextField',
            'windows' => 'TextBox',
            'linux' => 'GtkEntry',
            'macos' => 'NSTextField',
            'web' => 'input',
        ],
        'dialog' => [
            'android' => 'androidx.appcompat.app.AlertDialog',
            'ios' => 'UIAlertController',
            'windows' => 'ContentDialog',
            'linux' => 'GtkDialog',
            'macos' => 'NSAlert',
            'web' => 'dialog',
        ],
        'select' => [
            'android' => 'android.widget.Spinner',
            'ios' => 'UIPickerView',
            'windows' => 'ComboBox',
            'linux' => 'GtkDropDown',
            'macos' => 'NSPopUpButton',
            'web' => 'select',
        ],
        'switch' => [
            'android' => 'android.widget.Switch',
            'ios' => 'UISwitch',
            'windows' => 'ToggleSwitch',
            'linux' => 'GtkSwitch',
            'macos' => 'NSSwitch',
            'web' => 'input[type="checkbox"]',
        ],
        'nav' => [
            'android' => 'com.google.android.material.appbar.MaterialToolbar',
            'ios' => 'UINavigationBar',
            'windows' => 'NavigationView',
            'linux' => 'GtkHeaderBar',
            'macos' => 'NSToolbar',
            'web' => 'nav',
        ],
        'img' => [
            'android' => 'android.widget.ImageView',
            'ios' => 'UIImageView',
            'windows' => 'Image',
            'linux' => 'GtkImage',
            'macos' => 'NSImageView',
            'web' => 'img',
        ],
        'textarea' => [
            'android' => 'android.widget.EditText',
            'ios' => 'UITextView',
            'windows' => 'TextBox',
            'linux' => 'GtkTextView',
            'macos' => 'NSTextView',
            'web' => 'textarea',
        ],
        'video' => [
            'android' => 'androidx.media3.ui.PlayerView',
            'ios' => 'AVPlayerViewController',
            'windows' => 'MediaPlayerElement',
            'linux' => 'GtkMediaFile',
            'macos' => 'AVPlayerView',
            'web' => 'video',
        ],
        'table' => [
            'android' => 'android.widget.TableLayout',
            'ios' => 'UITableView',
            'windows' => 'Grid',
            'linux' => 'GtkGrid',
            'macos' => 'NSGridView',
            'web' => 'table',
        ],
        'menu' => [
            'android' => 'android.widget.PopupMenu',
            'ios' => 'UIMenu',
            'windows' => 'MenuFlyout',
            'linux' => 'GtkMenu',
            'macos' => 'NSMenu',
            'web' => 'menu',
        ],
        'datepicker' => [
            'android' => 'android.widget.DatePicker',
            'ios' => 'UIDatePicker',
            'windows' => 'CalendarDatePicker',
            'linux' => 'GtkCalendar',
            'macos' => 'NSDatePicker',
            'web' => 'input[type="date"]',
        ],
        'slider' => [
            'android' => 'android.widget.SeekBar',
            'ios' => 'UISlider',
            'windows' => 'Slider',
            'linux' => 'GtkScale',
            'macos' => 'NSSlider',
            'web' => 'input[type="range"]',
        ],
        'progress' => [
            'android' => 'android.widget.ProgressBar',
            'ios' => 'UIProgressView',
            'windows' => 'ProgressBar',
            'linux' => 'GtkProgressBar',
            'macos' => 'NSProgressIndicator',
            'web' => 'progress',
        ],
    ];

    /**
     * Get the platform-specific widget for a semantic component.
     * 
     *   AdaptiveRenderer::widget('button') → 'MaterialButton' (on Android)
     *   AdaptiveRenderer::widget('button') → '<button>' (on Web)
     */
    public static function widget(string $semanticTag, ?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();
        $tag = strtolower($semanticTag);

        if (!isset(self::WIDGET_MAP[$tag])) {
            return $tag; // Unknown tags pass through
        }

        return self::WIDGET_MAP[$tag][$platform] ?? self::WIDGET_MAP[$tag]['web'] ?? $tag;
    }

    /**
     * Get the platform-specific accessibility delegate for a component.
     */
    public static function accessibilityDelegate(string $platform): string
    {
        return match ($platform) {
            'android' => 'ViewCompat',
            'ios' => 'UIAccessibility',
            'windows' => 'AutomationProperties',
            'web' => 'aria',
            default => 'aria',
        };
    }

    /**
     * Apply platform-specific styling to an element node.
     */
    public static function applyPlatformStyles(ElementNode $node, string $platform): void
    {
        // Platform-specific attribute overrides
        $tag = $node->tag;

        switch ($platform) {
            case 'android':
                // Material Design specific attributes
                if ($tag === 'button' && !isset($node->attributes['style'])) {
                    $node->attributes['android:theme'] = '@style/Theme.Material3.Light';
                }
                break;

            case 'ios':
                // iOS specific styling
                if ($tag === 'button') {
                    $node->attributes['ios:style'] = 'default';
                }
                break;

            case 'windows':
                // Fluent Design specific
                if ($tag === 'button') {
                    $node->attributes['windows:style'] = 'Accent';
                }
                break;
        }
    }
}
