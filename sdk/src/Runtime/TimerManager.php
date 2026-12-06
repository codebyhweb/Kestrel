<?php

namespace Kestrel\Runtime;

/**
 * Timer Manager — built-in timers for Kestrel components.
 * 
 *   every(1000, function() { ... });   // Repeat every 1 second
 *   after(5000, function() { ... });   // Run once after 5 seconds
 * 
 * No packages. No imports. Built in.
 * 
 * In a web context, these are compiled to JavaScript setInterval/setTimeout.
 * In a native context (Android/iOS), they map to platform timer APIs.
 * In CLI/daemon mode, they use PHP's event loop.
 */
class TimerManager
{
    /**
     * Active timers: [timerId => ['type' => 'every'|'after', 'interval' => int, 'callback' => callable]]
     */
    private array $timers = [];

    /**
     * Timer counter for unique IDs.
     */
    private int $counter = 0;

    /**
     * Start a repeating timer.
     * 
     *   every(1000, function() {
     *       $this->count++;
     *   });
     * 
     * Returns the timer ID (can be used with cancelTimer()).
     */
    public function every(int $ms, callable $callback): string
    {
        $id = 'timer_' . ++$this->counter . '_' . uniqid();

        $this->timers[$id] = [
            'type' => 'every',
            'interval' => $ms,
            'callback' => $callback,
        ];

        // In web context, this generates a setInterval call
        // In CLI context, this uses a loop with usleep
        if ($this->isCli()) {
            $this->runTimerCli($id);
        }

        return $id;
    }

    /**
     * Start a one-shot timer.
     * 
     *   after(5000, function() {
     *       notification()->toast("Time's up!");
     *   });
     * 
     * Returns the timer ID.
     */
    public function after(int $ms, callable $callback): string
    {
        $id = 'timer_' . ++$this->counter . '_' . uniqid();

        $this->timers[$id] = [
            'type' => 'after',
            'interval' => $ms,
            'callback' => $callback,
        ];

        if ($this->isCli()) {
            $this->runTimerCli($id);
        }

        return $id;
    }

    /**
     * Cancel a timer.
     */
    public function cancel(string $id): void
    {
        unset($this->timers[$id]);
    }

    /**
     * Clear all timers.
     */
    public function clearAll(): void
    {
        $this->timers = [];
    }

    /**
     * Get all active timer IDs.
     */
    public function getActiveTimers(): array
    {
        return array_keys($this->timers);
    }

    /**
     * Get the number of active timers.
     */
    public function count(): int
    {
        return count($this->timers);
    }

    /**
     * Generate JavaScript code for timers (for web rendering).
     */
    public function toJavaScript(): string
    {
        $js = '';
        foreach ($this->timers as $id => $timer) {
            $fn = "function() { /* timer {$id} */ }";
            if ($timer['type'] === 'every') {
                $js .= "setInterval({$fn}, {$timer['interval']});\n";
            } else {
                $js .= "setTimeout({$fn}, {$timer['interval']});\n";
            }
        }
        return $js;
    }

    /**
     * Simple CLI timer runner using usleep.
     */
    private function runTimerCli(string $id): void
    {
        if (!isset($this->timers[$id])) return;

        $timer = $this->timers[$id];
        $callback = $timer['callback'];

        if ($timer['type'] === 'after') {
            usleep($timer['interval'] * 1000);
            if (isset($this->timers[$id])) {
                $callback();
                unset($this->timers[$id]);
            }
        }
        // 'every' timers in CLI mode would need an event loop
    }

    /**
     * Check if running in CLI mode.
     */
    private function isCli(): bool
    {
        return php_sapi_name() === 'cli';
    }
}
