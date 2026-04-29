<?php

declare(strict_types=1);

/*
 * This is a base blade component that all other blade components should extend.
 *
 */

namespace KlickUi\Components;

use Illuminate\Support\Arr;
use Illuminate\View\Component;
use Str;

abstract class BaseComponent extends Component
{
    public string $id = '';

    public string $name = '';

    public string $class = '';

    public bool $disabled = false;

    protected array $classes = [];

    public function render()
    {
        return function (array $data) {
            foreach ($data['attributes'] as $key => $value) {
                $preProcessMethod = Str::camel('preProcess'.Str::studly($key));
                $data[Str::camel($key)] = method_exists($this, $preProcessMethod) ? $this->$preProcessMethod($data) : $value;
            }

            return view('klick::components.'.strtolower(class_basename($this)), $data)->render();
        };
    }

    // Determines if class is eligible for class expansion regarding the classes cla$classes
    private function isEligible($class, $classes)
    {
        foreach (explode('.', $class) as $class) {
            $values = explode('!', $class);
            $key = array_shift($values);

            if (! in_array($key, $classes)) {
                return false;
            }

            foreach ($values as $key) {
                if (in_array($key, $classes)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function expandtoCssClasses(array $classes)
    {
        $classes = Arr::toCssClasses($classes);

        preg_match_all('/\$([-\w]+)/', $classes, $matches);

        return Arr::join(Arr::where($this->classes, function ($value, $key) use ($matches) {
            return $this->isEligible($key, $matches[1]);
        }), ' ');
    }

    private function preProcessClass(array $data)
    {
        return $this->expandtoCssClasses([
            $data['attributes']['class'] ?? '',
            '$disabled' => isset($data['disabled']),
        ]);
    }
}
