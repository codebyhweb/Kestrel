<?php

namespace Vexo\Language;

use Vexo\Component;
use Vexo\Language\Validation;

/**
 * Error Component — displays validation errors for a field.
 * 
 *   <input @model="email">
 *   <error field="email" />
 * 
 * The runtime automatically shows errors after validation.
 * 
 *   <error field="email" class="text-red-500" />
 */
class ErrorComponent extends Component
{
    /** The field to show errors for */
    public string $field = '';

    /** CSS class for the error message */
    public string $class = 'vexo-error';

    /** CSS class when visible */
    public string $activeClass = 'vexo-error-visible';

    public function mount(): void
    {
        $this->props([
            'field' => '',
            'class' => 'vexo-error',
            'activeClass' => 'vexo-error-visible',
        ]);
    }

    /**
     * Get the error message for the bound field.
     */
    public function getError(): ?string
    {
        // Access validation from the component's runtime
        // In a full implementation, validation state is shared
        // via the Inspector Protocol or component scope
        return null;
    }

    public function render(): string
    {
        $error = $this->getError();
        if (!$error) return '';

        return '<div class="' . htmlspecialchars($this->class) . ' ' . htmlspecialchars($this->activeClass) . '">'
             . htmlspecialchars($error)
             . '</div>';
    }
}
