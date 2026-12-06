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




class Home extends \Kestrel\Component
{
    public $count = 0;
    public $name = "Kestrel";
    public $items = ["Reactivity", "Single-File Components", "Native APIs", "Hot Reload"];
    public $loggedIn = true;

    public function increment() {
    $this->count++;
}

    public function resetCount() {
    $this->count = 0;
}

    public function greet() {
    notification()->toast("Hello from Kestrel!", "success");
}


    /**
     * Compiled render method.
     * Source: D:\Antigravity\Kestrel/pages\Home.vx
     */
    public function render(): string
    {
        ob_start(); ?><div class="container">
    <div class="hero">
        <h1>
⚡ Kestrel
        </h1>        <p class="tagline">
Everything is a             <strong>
Component
            </strong>.
        </p>
    </div>    <div class="card">
        <h2>
Counter: <?= $this->_e($this->count) ?>
        </h2>        <div class="flex">
<?php $__button_6a6c797f63ce0 = new \Kestrel\Components\Button(); $__button_6a6c797f63ce0->_applyProps(['text' => '+ Increment', 'variant' => 'primary']); echo $__button_6a6c797f63ce0->render(); ?><?php $__button_6a6c797f63ced = new \Kestrel\Components\Button(); $__button_6a6c797f63ced->_applyProps(['text' => 'Reset', 'variant' => 'secondary']); echo $__button_6a6c797f63ced->render(); ?>
        </div>        <?php if($this->count >= 10): ?>
        <div>
            <p class="badge">
🎉 You reached 10!
            </p>
        </div>
        <?php endif; ?>
    </div>    <div class="card">
        <h2>
Features
        </h2>        <ul>
            <?php foreach($this->items as $item): ?>
            <li>
<?= $this->_e($this->item) ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>    <?php if($this->loggedIn): ?>
    <div class="card">
        <p>
Welcome, <?= $this->_e($this->name) ?>!
        </p><?php $__button_6a6c797f63d63 = new \Kestrel\Components\Button(); $__button_6a6c797f63d63->_applyProps(['text' => 'Say Hello', 'variant' => 'primary']); echo $__button_6a6c797f63d63->render(); ?>
    </div>
    <?php endif; ?>
</div><?php return ob_get_clean();
    }

    public function _styles(): string
    {
        return '.container {
    max-width: 640px;
    margin: 0 auto;
    padding: 2rem;
    font-family: system-ui, -apple-system, sans-serif;
}

.hero { text-align: center; margin-bottom: 2rem; }
.hero h1 { font-size: 3rem; margin: 0; }
.tagline { color: #666; font-size: 1.2rem; }

.card {
    background: #f5f5f5;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1rem;
}

.flex { display: flex; gap: 0.5rem; }

button {
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 8px;
    background: #000;
    color: #fff;
    cursor: pointer;
}

.badge {
    background: #ffd700;
    padding: 0.25rem 0.75rem;
    border-radius: 999px;
    display: inline-block;
}';
    }
}
