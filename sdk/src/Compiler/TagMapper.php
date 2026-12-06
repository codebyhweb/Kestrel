<?php

namespace Kestrel\Compiler;
use Kestrel\Design\AdaptiveRenderer;

/**
 * Kestrel Native Widget Tag Mapper — maps semantic HTML to native widgets.
 * 
 * <Button> is NOT an HTML button. It's a Kestrel semantic component.
 * The AdaptiveRenderer decides what native control it becomes:
 * 
 *   <button>  →  Web: <button>  |  Android: MaterialButton  |  iOS: UIButton
 *   <input>   →  Web: <input>   |  Android: EditText       |  iOS: UITextField
 *   <img>     →  Web: <img>     |  Android: ImageView       |  iOS: UIImageView
 *   <div>     →  Web: <div>     |  Android: ViewGroup       |  iOS: UIView
 *   <dialog>  →  Web: <dialog>  |  Android: AlertDialog     |  iOS: UIAlertController
 * 
 * The developer writes one interface. The renderer respects each platform's design language.
 */
class TagMapper
{
    /**
     * All supported render targets.
     */
    const TARGET_WEB     = 'web';
    const TARGET_ANDROID = 'android';
    const TARGET_IOS     = 'ios';
    const TARGET_WINDOWS = 'windows';
    const TARGET_MACOS   = 'macos';

    /**
     * HTML → Native widget mappings per platform.
     * 
     * Each entry: [htmlTag] => [platform => nativeWidget]
     */
    private static array $mappings = [
        // Layout
        'div' => [
            'web' => 'div',
            'android' => 'ViewGroup (LinearLayout/FrameLayout)',
            'ios' => 'UIView',
            'windows' => 'StackPanel',
            'macos' => 'NSView',
        ],
        'span' => [
            'web' => 'span',
            'android' => 'TextView (inline)',
            'ios' => 'UILabel',
            'windows' => 'TextBlock (inline)',
            'macos' => 'NSTextField (inline)',
        ],
        'p' => [
            'web' => 'p',
            'android' => 'TextView',
            'ios' => 'UILabel',
            'windows' => 'TextBlock',
            'macos' => 'NSTextField',
        ],

        // Headings
        'h1' => ['web' => 'h1', 'android' => 'TextView (textAppearance=H1)', 'ios' => 'UILabel (font=title1)', 'windows' => 'TextBlock', 'macos' => 'NSTextField'],
        'h2' => ['web' => 'h2', 'android' => 'TextView (textAppearance=H2)', 'ios' => 'UILabel (font=title2)', 'windows' => 'TextBlock', 'macos' => 'NSTextField'],
        'h3' => ['web' => 'h3', 'android' => 'TextView (textAppearance=H3)', 'ios' => 'UILabel (font=title3)', 'windows' => 'TextBlock', 'macos' => 'NSTextField'],

        // Interactive
        'button' => [
            'web' => 'button',
            'android' => 'MaterialButton (com.google.android.material.button.MaterialButton)',
            'ios' => 'UIButton',
            'windows' => 'Button (WinUI)',
            'macos' => 'NSButton',
        ],
        'input' => [
            'web' => 'input',
            'android' => 'EditText / TextInputEditText',
            'ios' => 'UITextField',
            'windows' => 'TextBox',
            'macos' => 'NSTextField',
        ],
        'textarea' => [
            'web' => 'textarea',
            'android' => 'EditText (multiline)',
            'ios' => 'UITextView',
            'windows' => 'TextBox (multiline)',
            'macos' => 'NSTextView',
        ],
        'select' => [
            'web' => 'select',
            'android' => 'Spinner / MaterialSpinner',
            'ios' => 'UIPickerView',
            'windows' => 'ComboBox',
            'macos' => 'NSPopUpButton',
        ],
        'form' => [
            'web' => 'form',
            'android' => 'ViewGroup (scrollable form container)',
            'ios' => 'UIScrollView (form)',
            'windows' => 'StackPanel (form)',
            'macos' => 'NSView (form)',
        ],

        // Media
        'img' => [
            'web' => 'img',
            'android' => 'ImageView',
            'ios' => 'UIImageView',
            'windows' => 'Image (WinUI)',
            'macos' => 'NSImageView',
        ],
        'video' => [
            'web' => 'video',
            'android' => 'VideoView / ExoPlayer',
            'ios' => 'AVPlayerViewController',
            'windows' => 'MediaPlayerElement',
            'macos' => 'AVPlayerView',
        ],

        // Navigation
        'a' => [
            'web' => 'a',
            'android' => 'TextView (with link click listener)',
            'ios' => 'link button / UITapGestureRecognizer',
            'windows' => 'HyperlinkButton',
            'macos' => 'NSButton (link)',
        ],
        'nav' => [
            'web' => 'nav',
            'android' => 'BottomNavigationView / NavigationRail',
            'ios' => 'UITabBar / UINavigationBar',
            'windows' => 'NavigationView',
            'macos' => 'NSTabView',
        ],

        // Lists
        'ul' => ['web' => 'ul', 'android' => 'LinearLayout (vertical)', 'ios' => 'UIStackView (vertical)', 'windows' => 'StackPanel', 'macos' => 'NSStackView'],
        'ol' => ['web' => 'ol', 'android' => 'LinearLayout (numbered)', 'ios' => 'UIStackView (numbered)', 'windows' => 'StackPanel', 'macos' => 'NSStackView'],
        'li' => ['web' => 'li', 'android' => 'TextView (list item)', 'ios' => 'UILabel', 'windows' => 'TextBlock', 'macos' => 'NSTextField'],

        // Tables
        'table' => ['web' => 'table', 'android' => 'TableLayout', 'ios' => 'UITableView / UIStackView', 'windows' => 'Grid', 'macos' => 'NSGridView'],
        'tr' => ['web' => 'tr', 'android' => 'TableRow', 'ios' => 'UIView (row)', 'windows' => 'Grid (row)', 'macos' => 'NSView (row)'],
        'td' => ['web' => 'td', 'android' => 'TextView (cell)', 'ios' => 'UILabel (cell)', 'windows' => 'TextBlock (cell)', 'macos' => 'NSTextField (cell)'],

        // Containers
        'header' => ['web' => 'header', 'android' => 'ViewGroup (header)', 'ios' => 'UIView (header)', 'windows' => 'StackPanel', 'macos' => 'NSView'],
        'footer' => ['web' => 'footer', 'android' => 'ViewGroup (footer)', 'ios' => 'UIView (footer)', 'windows' => 'StackPanel', 'macos' => 'NSView'],
        'section' => ['web' => 'section', 'android' => 'ViewGroup (section)', 'ios' => 'UIView (section)', 'windows' => 'StackPanel', 'macos' => 'NSView'],
        'article' => ['web' => 'article', 'android' => 'ViewGroup (article)', 'ios' => 'UIView (article)', 'windows' => 'StackPanel', 'macos' => 'NSView'],
        'aside' => ['web' => 'aside', 'android' => 'ViewGroup (aside)', 'ios' => 'UIView (aside)', 'windows' => 'StackPanel', 'macos' => 'NSView'],
        'main' => ['web' => 'main', 'android' => 'ViewGroup (main content)', 'ios' => 'UIView (main)', 'windows' => 'StackPanel', 'macos' => 'NSView'],
    ];

    /**
     * Get the native widget for a given HTML tag and target.
     * 
     * Delegates to the Adaptive Renderer for platform-specific mappings.
     * 
     *   TagMapper::map('button', 'android') → 'MaterialButton'
     *   TagMapper::map('button', 'web')     → '<button>'
     *   TagMapper::map('dialog', 'ios')     → 'UIAlertController'
     */
    public static function map(string $htmlTag, string $target = self::TARGET_WEB): string
    {
        // First check adaptive renderer (semantic components)
        $adaptive = AdaptiveRenderer::widget($htmlTag, $target);
        if ($adaptive !== $htmlTag) {
            return $adaptive;
        }

        // Fallback to static mappings
        $tag = strtolower($htmlTag);
        if (!isset(self::$mappings[$tag])) {
            return match ($target) {
                self::TARGET_ANDROID => 'ViewGroup',
                self::TARGET_IOS => 'UIView',
                self::TARGET_WINDOWS => 'StackPanel',
                self::TARGET_MACOS => 'NSView',
                default => $tag,
            };
        }

        return self::$mappings[$tag][$target] ?? self::$mappings[$tag][self::TARGET_WEB] ?? $tag;
    }

    /**
     * Check if a tag has native mappings for a given target.
     */
    public static function hasMapping(string $htmlTag, string $target): bool
    {
        $tag = strtolower($htmlTag);
        return isset(self::$mappings[$tag][$target]);
    }

    /**
     * Get all mappings for a tag across all platforms.
     */
    public static function all(string $htmlTag): ?array
    {
        $tag = strtolower($htmlTag);
        return self::$mappings[$tag] ?? null;
    }

    /**
     * Register custom widget mappings (for packages/themes).
     */
    public static function register(string $htmlTag, array $mappings): void
    {
        $tag = strtolower($htmlTag);
        self::$mappings[$tag] = $mappings;
    }

    /**
     * Transform a template string for a given target platform.
     * Replaces HTML tags with platform-specific widget declarations.
     */
    public static function transformTemplate(string $template, string $target): string
    {
        if ($target === self::TARGET_WEB) {
            return $template; // No transformation needed for web
        }

        $result = $template;

        // Replace opening tags
        $result = preg_replace_callback(
            '/<(\w+)([^>]*)>/',
            function ($m) use ($target) {
                $tag = $m[1];
                $attrs = $m[2];

                // Skip Kestrel component tags (capitalized)
                if (ctype_upper($tag[0]) && !in_array(strtolower($tag), TagMapper::HTML_TAGS, true)) {
                    return $m[0];
                }

                $native = self::map($tag, $target);
                return "<{$native}{$attrs}>";
            },
            $result
        );

        // Replace closing tags
        $result = preg_replace_callback(
            '/<\/(\w+)>/',
            function ($m) use ($target) {
                $tag = $m[1];
                if (ctype_upper($tag[0]) && !in_array(strtolower($tag), TagMapper::HTML_TAGS, true)) {
                    return $m[0];
                }
                $native = self::map($tag, $target);
                return "</{$native}>";
            },
            $result
        );

        return $result;
    }
}
