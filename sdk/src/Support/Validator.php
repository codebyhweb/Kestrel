<?php

namespace Kestrel\Support;

use Kestrel\Language\Validation;

/**
 * VSL: Validator — form/data validation facade.
 * 
 *   $errors = Validator::make($data, [
 *       'email' => 'required|email',
 *       'password' => 'required|min:8',
 *   ]);
 * 
 * Returns an array of field => [messages] (empty when valid).
 */
class Validator
{
    /**
     * Validate data against rules.
     * 
     * @param array $data
     * @param array $rules ['field' => 'rule1|rule2:param']
     * @param array $messages Custom messages
     * @return array Field errors (empty = valid)
     */
    public static function make(array $data, array $rules, array $messages = []): array
    {
        $validation = (new Validation())
            ->withData($data)
            ->withMessages($messages);

        $validation->validate($rules);

        return $validation->errors();
    }

    /**
     * Validate and return whether it passed.
     */
    public static function passes(array $data, array $rules, array $messages = []): bool
    {
        return self::make($data, $rules, $messages) === [];
    }

    /**
     * Validate and return whether it failed.
     */
    public static function fails(array $data, array $rules, array $messages = []): bool
    {
        return !self::passes($data, $rules, $messages);
    }
}
