<?php

namespace Kestrel\DevTools;

/**
 * Every inspector domain implements this interface.
 */
interface InspectorInterface
{
    /**
     * Get the human-readable name of this inspector.
     */
    public function name(): string;

    /**
     * Get the list of supported actions.
     */
    public function actions(): array;

    /**
     * Handle a command action.
     *
     * @param string $action  The action to perform
     * @param array  $params  Parameters
     * @return mixed          Result data
     */
    public function handle(string $action, array $params = []): mixed;
}
