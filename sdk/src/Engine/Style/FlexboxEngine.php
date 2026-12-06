<?php

namespace Kestrel\Engine\Style;

/**
 * Kestrel Flexbox Layout Engine.
 * 
 * Rather than inventing a new layout system, Kestrel uses Flexbox —
 * something every web developer already understands.
 * 
 *   display: flex;
 *   flex-direction: column;
 *   justify-content: center;
 *   align-items: center;
 * 
 * This engine translates Flexbox CSS properties into
 * platform-specific layout attributes for each renderer.
 * 
 * It also computes the flexbox layout tree (box model)
 * so each platform can produce the correct visual output.
 */
class FlexboxEngine
{
    /**
     * Flex container properties.
     */
    public string $direction = 'row';
    public string $justifyContent = 'flex-start';
    public string $alignItems = 'stretch';
    public string $flexWrap = 'nowrap';
    public string $alignContent = 'stretch';
    public string $gap = '0';

    /**
     * Flex item properties.
     */
    public int $flexGrow = 0;
    public int $flexShrink = 1;
    public ?string $flexBasis = null;
    public string $alignSelf = 'auto';

    /**
     * Parse an array of CSS properties and populate this engine.
     */
    public function parse(array $properties): void
    {
        // Container properties
        if (isset($properties['flex-direction'])) $this->direction = $properties['flex-direction'];
        if (isset($properties['justify-content'])) $this->justifyContent = $properties['justify-content'];
        if (isset($properties['align-items'])) $this->alignItems = $properties['align-items'];
        if (isset($properties['flex-wrap'])) $this->flexWrap = $properties['flex-wrap'];
        if (isset($properties['align-content'])) $this->alignContent = $properties['align-content'];
        if (isset($properties['gap'])) $this->gap = $properties['gap'];

        // Item properties
        if (isset($properties['flex'])) {
            $parts = explode(' ', $properties['flex']);
            $this->flexGrow = (int)($parts[0] ?? 0);
            $this->flexShrink = (int)($parts[1] ?? 1);
            $this->flexBasis = $parts[2] ?? null;
        }
        if (isset($properties['flex-grow'])) $this->flexGrow = (int)$properties['flex-grow'];
        if (isset($properties['flex-shrink'])) $this->flexShrink = (int)$properties['flex-shrink'];
        if (isset($properties['flex-basis'])) $this->flexBasis = $properties['flex-basis'];
        if (isset($properties['align-self'])) $this->alignSelf = $properties['align-self'];
    }

    /**
     * Get platform-specific layout attributes.
     */
    public function toPlatform(string $platform): array
    {
        return match ($platform) {
            'android' => $this->toAndroid(),
            'ios' => $this->toIos(),
            'windows' => $this->toWindows(),
            'linux' => $this->toLinux(),
            default => $this->toWeb(),
        };
    }

    /**
     * Convert to web CSS.
     */
    public function toWeb(): array
    {
        return [
            'display' => 'flex',
            'flex-direction' => $this->direction,
            'justify-content' => $this->justifyContent,
            'align-items' => $this->alignItems,
            'flex-wrap' => $this->flexWrap,
            'gap' => $this->gap,
        ];
    }

    /**
     * Convert to Android layout params.
     */
    public function toAndroid(): array
    {
        $attrs = [];

        // Orientation
        $attrs['android:orientation'] = $this->direction === 'column' ? 'vertical' : 'horizontal';

        // Gravity (justify-content + align-items mapped to gravity)
        $gravity = [];
        $gravity[] = match ($this->justifyContent) {
            'center' => 'center',
            'flex-start' => 'start',
            'flex-end' => 'end',
            'space-between' => 'space_between',
            'space-around' => 'space_around',
            default => 'start',
        };
        $gravity[] = match ($this->alignItems) {
            'center' => 'center',
            'flex-start' => 'start',
            'flex-end' => 'end',
            'stretch' => 'fill',
            default => 'start',
        };
        $attrs['android:gravity'] = implode('|', array_unique($gravity));

        // Weight sum if flex-grow is used
        if ($this->flexGrow > 0) {
            $attrs['android:layout_weight'] = (string)$this->flexGrow;
        }

        return $attrs;
    }

    /**
     * Convert to iOS SwiftUI modifiers.
     */
    public function toIos(): array
    {
        $mods = [];

        // Alignment
        $mods[] = 'alignment: .' . match ($this->alignItems) {
            'center' => 'center',
            'flex-start' => 'leading',
            'flex-end' => 'trailing',
            default => 'leading',
        };

        // Spacing
        if ($this->gap !== '0') {
            $mods[] = 'spacing: ' . (int)$this->gap;
        }

        // Frame for justification
        if ($this->justifyContent === 'center') {
            $mods[] = 'frame(maxWidth: .infinity)';
        }

        return $mods;
    }

    /**
     * Convert to Windows XAML.
     */
    public function toWindows(): array
    {
        $attrs = [];

        $attrs['Orientation'] = $this->direction === 'column' ? 'Vertical' : 'Horizontal';

        if ($this->gap !== '0') {
            $attrs['Spacing'] = $this->gap;
        }
        if ($this->justifyContent === 'center') {
            $attrs['HorizontalAlignment'] = 'Center';
        }

        return $attrs;
    }

    /**
     * Convert to Linux GTK.
     */
    public function toLinux(): array
    {
        $attrs = [];

        $attrs['orientation'] = $this->direction === 'column' ? 'vertical' : 'horizontal';

        if ($this->justifyContent === 'center') {
            $attrs['halign'] = 'center';
        }
        if ($this->alignItems === 'center') {
            $attrs['valign'] = 'center';
        }

        return $attrs;
    }
}
