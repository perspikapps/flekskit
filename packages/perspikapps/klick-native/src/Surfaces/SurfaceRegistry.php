<?php

namespace Perspikapps\KlickNative\Surfaces;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Perspikapps\KlickNative\Contracts\MobileSurface;
use Perspikapps\KlickNative\Enums\Capability;
use Perspikapps\KlickNative\Support\NativeTab;

/**
 * Discovers the mobile surfaces declared by enabled modules
 * (module.json → "surfaces.mobile") plus the ones packages register.
 */
class SurfaceRegistry
{
    /** @var list<SurfaceDeclaration> */
    protected array $registered = [];

    /** @var Collection<string, SurfaceDeclaration>|null */
    protected ?Collection $resolved = null;

    public function __construct(protected Container $container) {}

    /**
     * Register a surface that is not declared through a module.json.
     */
    public function register(MobileSurface $surface): static
    {
        $this->registered[] = new SurfaceDeclaration($surface, module: null, path: null);
        $this->resolved = null;

        return $this;
    }

    /**
     * All declarations, keyed by surface id.
     *
     * @return Collection<string, SurfaceDeclaration>
     */
    public function declarations(): Collection
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $declarations = collect();

        foreach ([...$this->discoverModules(), ...$this->registered] as $declaration) {
            $id = $declaration->surface->id();

            if ($declarations->has($id)) {
                throw InvalidSurfaceDeclaration::duplicateId($id);
            }

            $declarations->put($id, $declaration);
        }

        return $this->resolved = $declarations;
    }

    /**
     * All surfaces, keyed by id.
     *
     * @return Collection<string, MobileSurface>
     */
    public function all(): Collection
    {
        return $this->declarations()->map(fn (SurfaceDeclaration $d) => $d->surface);
    }

    public function find(string $id): ?MobileSurface
    {
        return $this->declarations()->get($id)?->surface;
    }

    public function isEmpty(): bool
    {
        return $this->declarations()->isEmpty();
    }

    /**
     * Abilities granted to a subject for a team, merged across surfaces.
     *
     * @return list<string>
     */
    public function abilitiesFor(Authenticatable|Model $subject, ?Model $team): array
    {
        return $this->all()
            ->flatMap(fn (MobileSurface $surface) => $surface->abilitiesFor($subject, $team))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Tabs of every surface, in declaration order.
     *
     * @return list<NativeTab>
     */
    public function tabs(): array
    {
        return $this->all()->flatMap(fn (MobileSurface $surface) => $surface->tabs())->values()->all();
    }

    /**
     * Union of the capabilities surfaces require or use.
     *
     * @return list<Capability>
     */
    public function capabilities(): array
    {
        return $this->all()
            ->flatMap(fn (MobileSurface $s) => [...$s->requiredCapabilities(), ...$s->optionalCapabilities()])
            ->unique(fn (Capability $c) => $c->value)
            ->values()
            ->all();
    }

    /**
     * Forget resolved declarations (after enabling/disabling modules in tests).
     */
    public function flush(): void
    {
        $this->resolved = null;
    }

    /**
     * @return list<SurfaceDeclaration>
     */
    protected function discoverModules(): array
    {
        if (! $this->container->bound(RepositoryInterface::class)) {
            return [];
        }

        $declarations = [];

        foreach ($this->container->make(RepositoryInterface::class)->allEnabled() as $module) {
            $mobile = $module->get('surfaces', [])['mobile'] ?? null;

            if (! is_array($mobile)) {
                continue;
            }

            $name = $module->getName();
            $class = $mobile['class'] ?? throw InvalidSurfaceDeclaration::missingClass($name);

            if (! class_exists($class)) {
                throw InvalidSurfaceDeclaration::unknownClass($name, $class);
            }

            $surface = $this->container->make($class);

            if (! $surface instanceof MobileSurface) {
                throw InvalidSurfaceDeclaration::notASurface($name, $class);
            }

            $declarations[] = new SurfaceDeclaration(
                surface: $surface,
                module: $name,
                path: $module->getPath(),
                routes: array_values((array) ($mobile['routes'] ?? [])),
                migrations: $mobile['migrations'] ?? null,
            );
        }

        return $declarations;
    }
}
