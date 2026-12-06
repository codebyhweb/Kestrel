<?php

namespace Vexo\Components;

use Vexo\Component;

use Vexo\Support\App;
use Vexo\Support\Http;
use Vexo\Support\Storage;
use Vexo\Support\Cache;
use Vexo\Support\Config;
use Vexo\Support\Router;
use Vexo\Support\Event;
use Vexo\Support\Logger;
use Vexo\Support\File;
use Vexo\Support\Path;
use Vexo\Support\Image;
use Vexo\Support\Json;
use Vexo\Support\Date;
use Vexo\Support\Time;
use Vexo\Support\Timer;
use Vexo\Support\Process;
use Vexo\Support\Queue;
use Vexo\Support\Collection;
use Vexo\Support\Validator;
use Vexo\Support\Crypto;
use Vexo\Support\Device;
use Vexo\Support\Platform;
use Vexo\Support\Permission;
use Vexo\Support\Clipboard;
use Vexo\Support\Notification;
use Vexo\Support\Animation;
use Vexo\Support\Color;
use Vexo\Support\Theme;
use Vexo\Support\Network;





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
        $base = "vexo-btn vexo-btn-{$this->variant} vexo-btn-{$this->size}";
        if ($this->disabled || $this->loading) {
            $base .= " vexo-btn-disabled";
        }
        return $base;
    }

    /**
     * Compiled render method.
     * Source: D:\Antigravity\Vexo/components\ui\Button.vx
     */
    public function render(): string
    {
        ob_start(); ?><button class="{{ $this->getClasses() }}" disabled="@disabled || $loading"onclick="vexo.event('click', '$emit(&#039;click&#039;)', this)">
    <?php if($this->loading): ?>
    <span class="spinner"></span>
    <?php endif; ?><?= $this->_e($this->loading ? "Loading..." : $this->text) ?>


</button><?php return ob_get_clean();
    }

    public function _styles(): string
    {
        return '.vexo-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.15s ease;
}

.vexo-btn:active {
    transform: scale(0.97);
}

/* Variants */
.vexo-btn-primary {
    background: #000;
    color: #fff;
}
.vexo-btn-primary:hover {
    background: #333;
}

.vexo-btn-secondary {
    background: #e5e7eb;
    color: #111;
}
.vexo-btn-secondary:hover {
    background: #d1d5db;
}

.vexo-btn-ghost {
    background: transparent;
    color: #111;
}
.vexo-btn-ghost:hover {
    background: #f3f4f6;
}

.vexo-btn-danger {
    background: #dc2626;
    color: #fff;
}
.vexo-btn-danger:hover {
    background: #b91c1c;
}

/* Sizes */
.vexo-btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8rem; }
.vexo-btn-md { padding: 0.5rem 1rem; font-size: 0.9rem; }
.vexo-btn-lg { padding: 0.75rem 1.5rem; font-size: 1rem; }

.vexo-btn-disabled {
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
