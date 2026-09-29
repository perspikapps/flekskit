<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Kontext\Actions\Runtime\DestroyServerRuntime;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Enums\Transport;
use Modules\Kontext\Enums\Visibility;
use Modules\Kontext\Filament\Clusters\Kontext;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\CreateMcpServer;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\EditMcpServer;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\ListMcpServers;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\ViewMcpServer;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\ApiKeysRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\DeploymentsRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\PromptsRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\ResourcesRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\ToolsRelationManager;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RuntimeHost;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Tenant-scoped management of hosted MCP servers.
 */
class McpServerResource extends Resource
{
    protected static ?string $model = McpServer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server';

    protected static ?string $navigationLabel = 'Servers';

    protected static ?string $modelLabel = 'MCP Server';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Kontext::class;

    protected static bool $isScopedToTenant = true;

    protected static ?string $tenantOwnershipRelationshipName = 'team';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Explicit tenant filter on top of Filament's tenancy global scope, which
     * is only registered once the panel has booted.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('team_id', Filament::getTenant()?->getKey());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('General')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('slug')
                        ->helperText('Part of the endpoint URL. Generated from the name.')
                        ->disabled()
                        ->dehydrated(false)
                        ->visibleOn(['edit', 'view']),
                    TextInput::make('version')->default('1.0.0')->maxLength(32),
                    Textarea::make('description')->rows(2)->columnSpanFull(),
                    Textarea::make('instructions')
                        ->helperText('Sent to clients in the initialize result to guide the model.')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Access')
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    Select::make('visibility')->options(Visibility::options())->default(Visibility::Private->value)->required()
                        ->helperText('Public servers are listed in the catalog.'),
                    Select::make('auth_mode')->label('Authentication')->options(AuthMode::options())->default(AuthMode::ApiKey->value)->required(),
                    TextInput::make('rate_limit_per_minute')->label('Rate limit / min')->numeric()->minValue(1)
                        ->placeholder((string) config('kontext.rate_limit_per_minute')),
                    Toggle::make('is_active')->label('Active')->default(true),
                ]),

            Section::make('Runtime')
                ->schema([
                    Select::make('runtime')
                        ->options(Runtime::options())
                        ->default(Runtime::Builtin->value)
                        ->required()
                        ->live()
                        ->helperText('Built-in: define tools in Kontext. Container: run an MCP server package or repository.'),
                ]),

            Section::make('Source')
                ->relationship('source')
                ->visible(fn (Get $get) => $get('runtime') === Runtime::Container->value)
                ->columns(['default' => 1, 'md' => 2])
                ->schema(static::sourceFields()),

            Section::make('Environment')
                ->description('Injected into the container. Values are encrypted and never displayed again.')
                ->visible(fn (Get $get) => $get('runtime') === Runtime::Container->value)
                ->collapsible()
                ->schema([
                    Repeater::make('envVars')
                        ->relationship()
                        ->hiddenLabel()
                        ->columns(['default' => 1, 'md' => 3])
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('key')->required()->regex('/^[A-Za-z_][A-Za-z0-9_]*$/')->maxLength(128)
                                ->notIn(['KONTEXT_UPSTREAM_TOKEN', 'KONTEXT_COMMAND', 'KONTEXT_PORT', 'PORT']),
                            TextInput::make('value')
                                ->password()
                                ->revealable()
                                ->placeholder('Unchanged')
                                ->dehydrated(fn ($state) => filled($state)),
                            Toggle::make('is_secret')->label('Secret (redacted in logs)')->default(true)->inline(false),
                        ]),
                ]),
        ]);
    }

    /**
     * @return array<int, Component|Field>
     */
    public static function sourceFields(): array
    {
        $isGithub = fn (Get $get) => $get('type') === SourceType::GitHub->value;

        return [
            Select::make('type')->options(SourceType::options())->default(SourceType::Npm->value)->required()->live(),
            TextInput::make('package')
                ->helperText('npm: @scope/name · PyPI: name')
                ->regex('/^(@[a-z0-9][a-z0-9._-]*\/)?[a-zA-Z0-9][a-zA-Z0-9._-]*$/')
                ->required(fn (Get $get) => ! $isGithub($get))
                ->visible(fn (Get $get) => ! $isGithub($get)),
            TextInput::make('version')->default('latest')->visible(fn (Get $get) => ! $isGithub($get)),
            Select::make('github_repository_id')
                ->label('GitHub repository')
                ->options(fn () => static::visibleGithubRepositories()->pluck('full_name', 'id'))
                ->searchable()
                ->required($isGithub)
                ->visible($isGithub),
            TextInput::make('ref')->label('Git ref')->placeholder('main')->visible($isGithub),
            Select::make('build_strategy')
                ->options(BuildStrategy::options())
                ->default(BuildStrategy::Node->value)
                ->live()
                ->required($isGithub)
                ->visible($isGithub),
            TextInput::make('dockerfile_path')->placeholder('Dockerfile')
                ->visible(fn (Get $get) => $isGithub($get) && $get('build_strategy') === BuildStrategy::Dockerfile->value),
            Select::make('transport')
                ->options(Transport::options())
                ->default(Transport::Stdio->value)
                ->helperText('HTTP images must serve Streamable HTTP on /mcp and only run on private networks.')
                ->visible(fn (Get $get) => $isGithub($get) && $get('build_strategy') === BuildStrategy::Dockerfile->value),
            TextInput::make('command')
                ->helperText('Start command of the stdio server (e.g. "node dist/index.js").')
                ->visible($isGithub),
            TextInput::make('container_port')->numeric()->minValue(1)->maxValue(65535)->placeholder('8080')
                ->visible(fn (Get $get) => $get('transport') === Transport::Http->value),
            TagsInput::make('args')->label('Arguments')->placeholder('Add argument')->columnSpanFull(),
            Grid::make(['default' => 1, 'md' => 3])->columnSpanFull()->schema([
                Select::make('size')->options(collect(config('kontext.runtime.sizes'))->mapWithKeys(
                    fn (array $size, string $name) => [$name => ucfirst($name)." ({$size['cpus']} vCPU, {$size['memory_mb']} MB)"]
                ))->default('small')->required(),
                TextInput::make('region')->placeholder('Fly region, e.g. cdg'),
                Select::make('preferred_host_id')->label('Runtime host')
                    ->options(fn () => RuntimeHost::query()
                        ->availableTo((int) Filament::getTenant()?->getKey())
                        ->where('is_active', true)
                        ->orderByRaw('team_id is null')
                        ->get()
                        ->mapWithKeys(fn (RuntimeHost $host) => [$host->id => $host->team_id ? "{$host->name} (your Fly.io account)" : $host->name]))
                    ->placeholder('Automatic (your Fly.io account first)'),
            ]),
            Toggle::make('always_on')
                ->label('Always on')
                ->helperText('Keep one machine running instead of scaling to zero (no cold starts, higher cost).'),
            Toggle::make('auto_deploy_on_release')->label('Deploy automatically when a release is published')->visible($isGithub),
        ];
    }

    /**
     * GitHub repositories connected through GitHub Apps visible to the tenant.
     *
     * @return Builder<GithubRepository>
     */
    public static function visibleGithubRepositories(): Builder
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return GithubRepository::query()->whereRaw('1 = 0');
        }

        $targetIds = GithubAppVisibility::query()
            ->where('tenant_id', $tenant->id)
            ->where('enabled', true)
            ->with('githubApp.targets')
            ->get()
            ->pluck('githubApp.targets')
            ->flatten()
            ->pluck('id');

        return GithubRepository::query()
            ->whereHas('installation', fn (Builder $query) => $query->whereIn('target_id', $targetIds))
            ->orderBy('full_name');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()
                    ->description(fn (McpServer $record) => $record->slug),
                TextColumn::make('runtime')->badge(),
                TextColumn::make('currentDeployment.status')->label('Deployment')->badge()
                    ->color(fn (?DeploymentStatus $state) => $state?->color() ?? 'gray')
                    ->placeholder('—'),
                TextColumn::make('visibility')->badge()->toggleable(),
                TextColumn::make('auth_mode')->label('Auth')->badge()->toggleable(),
                TextColumn::make('tools_count')->counts('tools')->label('Tools'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('updated_at')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('runtime')->options(Runtime::options()),
                SelectFilter::make('visibility')->options(Visibility::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->before(fn (McpServer $record) => (new DestroyServerRuntime)->handle($record)),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            ToolsRelationManager::class,
            ResourcesRelationManager::class,
            PromptsRelationManager::class,
            ApiKeysRelationManager::class,
            DeploymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMcpServers::route('/'),
            'create' => CreateMcpServer::route('/create'),
            'view' => ViewMcpServer::route('/{record}'),
            'edit' => EditMcpServer::route('/{record}/edit'),
        ];
    }
}
