<?php

namespace Perspikapps\KlickPages;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class KlickPagesController
{
    protected ?string $namespace = null;

    protected string $modelClass;

    public function __construct(?string $namespace = null, ?string $modelClass = null)
    {
        $this->namespace = $namespace;
        $this->modelClass = $modelClass ?? config('pages.model', \Perspikapps\KlickPages\KlickPages::class);
    }

    public function view(string $page): View
    {

        if (str_starts_with($page, '_')) {
            abort(404);
        }

        $view = $this->namespace.'::'.config('pages.views.path', 'pages').'.'.$page;

        if (view()->exists($view)) {
            return view($view);
        }

        if ($model = $this->modelClass::find($page)) {
            if ($model->password) {
                abort_unless(request()->query('password') === $model->password, 403);
            }

            seo()
                ->title($model->title)
                ->description(Str::limit($model->content, 100));

            return view(config('pages.views.markdown'), ['page' => $model]);
        }

        abort(404);
    }
}
