<div class="sticky top-0 z-50 w-full">
    <x-klick::navigation :menu="[
                [ 'label' => 'Modules', 'route' => 'modules', ],
                [ 'label' => 'Billing', 'route' => 'billing.index', ],
                [ 'label' => 'Team', 'items' => [
                    [ 'label' => 'Members', 'route' => 'team.members', ],
                    [ 'label' => 'Roles', 'route' => 'team.roles', ],
                ],],
                [ 'label' => 'Settings', 'route' => 'settings.index', ],
                [ 'label' => 'Support', 'route' => 'support.index', ],
            ]" />
</div>