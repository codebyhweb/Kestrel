<?php

namespace Kestrel\Components;

use Kestrel\Component;

use Kestrel\Support\App;
use Kestrel\Support\Http;
use Kestrel\Support\Storage;
use Kestrel\Support\Cache;
use Kestrel\Support\Config;
use Kestrel\Support\Router;
use Kestrel\Support\Event;
use Kestrel\Support\Logger;
use Kestrel\Support\File;
use Kestrel\Support\Path;
use Kestrel\Support\Image;
use Kestrel\Support\Json;
use Kestrel\Support\Date;
use Kestrel\Support\Time;
use Kestrel\Support\Timer;
use Kestrel\Support\Process;
use Kestrel\Support\Queue;
use Kestrel\Support\Collection;
use Kestrel\Support\Validator;
use Kestrel\Support\Crypto;
use Kestrel\Support\Device;
use Kestrel\Support\Platform;
use Kestrel\Support\Permission;
use Kestrel\Support\Clipboard;
use Kestrel\Support\Notification;
use Kestrel\Support\Animation;
use Kestrel\Support\Color;
use Kestrel\Support\Theme;
use Kestrel\Support\Network;





class Button extends Component
{
    public $text = "Button";
    public $variant = "primary";
    public $size = "md";
    public $disabled = false;
    public $loading = false;

    public function mount()
    {
        $this->props([
            'text' => 'Button',
            'variant' => 'primary',
            'size' => 'md',
            'disabled' => false,
            'loading' => false,
        ]);
    }

    public function getClasses()
    {
        $base = "kestrel-btn kestrel-btn-{$this->variant} kestrel-btn-{$this->size}";
        if ($this->disabled || $this->loading) {
            $base .= " kestrel-btn-disabled";
        }
        return $base;
    }

    /**
     * Compiled render method.
     * Source: D:\Antigravity\Kestrel/components\ui\Button.vx
     */
    public function render(): string
    {
        ob_start(); ?><button class="{{ $this->getClasses() }}" disabled="@disabled || $loading"onclick="kestrel.event('click', '$emit(&#039;click&#039;)', this)">
    <?php if($this->loading): ?>
    <span class="spinner"></span>
    <?php endif; ?><?= $this->_e($this->loading ? "Loading..." : $this->text) ?>


</button><?php return ob_get_clean();
    }

    public function _styles(): string
    {
        return '.kestrel-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.15s ease;
}

.kestrel-btn:active {
    transform: scale(0.97);
}

/* Variants */
.kestrel-btn-primary {
    background: #000;
    color: #fff;
}
.kestrel-btn-primary:hover {
    background: #333;
}

.kestrel-btn-secondary {
    background: #e5e7eb;
    color: #111;
}
.kestrel-btn-secondary:hover {
    background: #d1d5db;
}

.kestrel-btn-ghost {
    background: transparent;
    color: #111;
}
.kestrel-btn-ghost:hover {
    background: #f3f4f6;
}

.kestrel-btn-danger {
    background: #dc2626;
    color: #fff;
}
.kestrel-btn-danger:hover {
    background: #b91c1c;
}

/* Sizes */
.kestrel-btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8rem; }
.kestrel-btn-md { padding: 0.5rem 1rem; font-size: 0.9rem; }
.kestrel-btn-lg { padding: 0.75rem 1.5rem; font-size: 1rem; }

.kestrel-btn-disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.spinner {
    width: 14px;
    height: 14px;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}';
    }
}
