<?php

namespace Kestrel\Design;

use Kestrel\Native\Bridge\PlatformDetector;

/**
 * Kestrel Accessibility — every component supports accessibility by default.
 * 
 * In templates:
 *   <Button accessibility-label="Save changes">Save</Button>
 *   <img src="photo.jpg" alt="Team photo">
 *   <input @model="email" aria-label="Email address">
 * 
 * The renderer translates these into platform-specific accessibility APIs:
 *   Android → contentDescription, ViewImportantForAccessibility
 *   iOS     → accessibilityLabel, accessibilityHint
 *   Windows → AutomationProperties.Name
 *   Web     → aria-label, alt, role
 */
class Accessibility
{
    /**
     * Known accessibility attributes.
     */
    const ATTRIBUTES = [
        'accessibility-label',
        'accessibility-hint',
        'accessibility-role',
        'accessibility-hidden',
        'aria-label',
        'aria-describedby',
        'aria-hidden',
        'role',
        'alt',
    ];

    /**
     * Map a Kestrel accessibility attribute to the platform-specific attribute.
     * 
     *   Accessibility::map('accessibility-label', 'android')
     *   → 'android:contentDescription'
     */
    public static function map(string $attr, ?string $platform = null): string
    {
        $platform = $platform ?? PlatformDetector::current();

        return match ($platform) {
            'android' => self::toAndroid($attr),
            'ios' => self::toIos($attr),
            'windows' => self::toWindows($attr),
            default => self::toWeb($attr), // web, linux, macos fallback to web
        };
    }

    /**
     * Get the platform-specific role for an HTML element.
     */
    public static function role(string $tag, ?string $platform = null): ?string
    {
        $platform = $platform ?? PlatformDetector::current();

        return match ($platform) {
            'android' => self::androidRole($tag),
            'ios' => self::iosRole($tag),
            'windows' => self::windowsRole($tag),
            default => self::webRole($tag),
        };
    }

    /**
     * Generate accessibility attributes for a component.
     */
    public static function generateAttributes(string $tag, array $attrs, ?string $platform = null): array
    {
        $platform = $platform ?? PlatformDetector::current();
        $result = [];

        // Map label
        if (isset($attrs['accessibility-label']) || isset($attrs['aria-label'])) {
            $label = $attrs['accessibility-label'] ?? $attrs['aria-label'];
            $result[self::map('accessibility-label', $platform)] = $label;
        }

        // Map hint
        if (isset($attrs['accessibility-hint'])) {
            $result[self::map('accessibility-hint', $platform)] = $attrs['accessibility-hint'];
        }

        // Map hidden
        if (isset($attrs['accessibility-hidden']) && $attrs['accessibility-hidden']) {
            $result[self::map('accessibility-hidden', $platform)] = 'true';
        }

        // Map alt text (for images)
        if (isset($attrs['alt'])) {
            $result[self::map('alt', $platform)] = $attrs['alt'];
        }

        // Add role
        $role = self::role($tag, $platform);
        if ($role) {
            $result[self::map('role', $platform)] = $role;
        }

        return $result;
    }

    private static function toAndroid(string $attr): string
    {
        return match ($attr) {
            'accessibility-label', 'aria-label' => 'android:contentDescription',
            'accessibility-hint' => 'android:accessibilityHint',
            'accessibility-hidden' => 'android:importantForAccessibility',
            'accessibility-role', 'role' => 'android:accessibilityRole',
            'alt' => 'android:contentDescription',
            default => $attr,
        };
    }

    private static function toIos(string $attr): string
    {
        return match ($attr) {
            'accessibility-label', 'aria-label' => 'accessibilityLabel',
            'accessibility-hint' => 'accessibilityHint',
            'accessibility-hidden' => 'isAccessibilityElement',
            'accessibility-role', 'role' => 'accessibilityTraits',
            'alt' => 'accessibilityLabel',
            default => $attr,
        };
    }

    private static function toWindows(string $attr): string
    {
        return match ($attr) {
            'accessibility-label', 'aria-label' => 'AutomationProperties.Name',
            'accessibility-hint' => 'AutomationProperties.HelpText',
            'accessibility-hidden' => 'AutomationProperties.IsOffscreen',
            'accessibility-role', 'role' => 'AutomationProperties.AutomationId',
            'alt' => 'AutomationProperties.Name',
            default => $attr,
        };
    }

    private static function toWeb(string $attr): string
    {
        return match ($attr) {
            'accessibility-label' => 'aria-label',
            'accessibility-hint' => 'aria-describedby',
            'accessibility-hidden' => 'aria-hidden',
            'accessibility-role' => 'role',
            default => $attr,
        };
    }

    private static function androidRole(string $tag): ?string
    {
        return match ($tag) {
            'button' => 'android.widget.Button',
            'img' => 'android.widget.ImageView',
            'input' => 'android.widget.EditText',
            'nav' => 'android.view.View',
            default => null,
        };
    }

    private static function iosRole(string $tag): ?string
    {
        return match ($tag) {
            'button' => 'UIAccessibilityTraitButton',
            'img' => 'UIAccessibilityTraitImage',
            'input' => 'UIAccessibilityTraitNone',
            default => null,
        };
    }

    private static function windowsRole(string $tag): ?string
    {
        return match ($tag) {
            'button' => 'Button',
            'img' => 'Image',
            'input' => 'TextBox',
            default => null,
        };
    }

    private static function webRole(string $tag): ?string
    {
        return match ($tag) {
            'button' => 'button',
            'nav' => 'navigation',
            'img' => 'img',
            'input' => 'textbox',
            'dialog' => 'dialog',
            default => null,
        };
    }

    /**
     * Check if an attribute is an accessibility attribute.
     */
    public static function isAccessibilityAttr(string $name): bool
    {
        return in_array($name, self::ATTRIBUTES, true);
    }
}
