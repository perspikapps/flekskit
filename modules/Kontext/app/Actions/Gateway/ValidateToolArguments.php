<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Exceptions\JsonRpcException;

/**
 * Validate tool-call arguments against the subset of JSON Schema most tools
 * use: `required`, property `type`, `enum`, and `additionalProperties: false`.
 */
class ValidateToolArguments
{
    /**
     * @param  array<string, mixed>|null  $schema
     * @param  array<string, mixed>  $arguments
     */
    public function handle(?array $schema, array $arguments): void
    {
        if (! $schema) {
            return;
        }

        $errors = [];
        $properties = (array) ($schema['properties'] ?? []);

        foreach ((array) ($schema['required'] ?? []) as $name) {
            if (! array_key_exists($name, $arguments)) {
                $errors[] = "Missing required argument \"{$name}\".";
            }
        }

        foreach ($arguments as $name => $value) {
            $definition = $properties[$name] ?? null;

            if ($definition === null) {
                if (($schema['additionalProperties'] ?? true) === false) {
                    $errors[] = "Unknown argument \"{$name}\".";
                }

                continue;
            }

            $type = $definition['type'] ?? null;

            if ($type !== null && ! $this->matchesType($value, (array) $type)) {
                $errors[] = "Argument \"{$name}\" must be of type ".implode('|', (array) $type).'.';
            }

            if (isset($definition['enum']) && ! in_array($value, (array) $definition['enum'], true)) {
                $errors[] = "Argument \"{$name}\" must be one of: ".implode(', ', array_map('json_encode', (array) $definition['enum'])).'.';
            }
        }

        if ($errors !== []) {
            throw new JsonRpcException(JsonRpcException::INVALID_PARAMS, 'Invalid tool arguments.', ['errors' => $errors]);
        }
    }

    /**
     * @param  array<int, string>  $types
     */
    protected function matchesType(mixed $value, array $types): bool
    {
        foreach ($types as $type) {
            $matches = match ($type) {
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'array' => is_array($value) && array_is_list($value),
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)),
                'null' => $value === null,
                default => true,
            };

            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
