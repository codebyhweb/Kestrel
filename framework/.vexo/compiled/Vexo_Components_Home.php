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




class Home extends \Vexo\Component
{
    public $count = 0;
    public $name = "Vexo";
    public $items = ["Reactivity", "Single-File Components", "Native APIs", "Hot Reload"];
    public $loggedIn = true;

    public function increment() {
    $this->count++;
}

    public function resetCount() {
    $this->count = 0;
}

    public function greet() {
    notification()->toast("Hello from Vexo!", "success");
}


    /**
     * Compiled render method.
     * Source: D:\Antigravity\Vexo/pages\Home.vx
     */
    public function render(): string
    {
        ob_start(); ?><div class="container">
    <div class="hero">
        <h1>
⚡ Vexo
        </h1>        <p class="tagline">
Everything is a             <strong>
Component
            </strong>.
        </p>
    </div>    <div class="card">
        <h2>
Counter: <?= $this->_e($this->count) ?>
        </h2>        <div class="flex">
<?php $__button_6a6c797f63ce0 = new \Vexo\Components\Button(); $__button_6a6c797f63ce0->_applyProps(['text' => '+ Increment', 'variant' => 'primary']); echo $__button_6a6c797f63ce0->render(); ?><?php $__button_6a6c797f63ced = new \Vexo\Components\Button(); $__button_6a6c797f63ced->_applyProps(['text' => 'Reset', 'variant' => 'secondary']); echo $__button_6a6c797f63ced->render(); ?>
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
        </p><?php $__button_6a6c797f63d63 = new \Vexo\Components\Button(); $__button_6a6c797f63d63->_applyProps(['text' => 'Say Hello', 'variant' => 'primary']); echo $__button_6a6c797f63d63->render(); ?>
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
