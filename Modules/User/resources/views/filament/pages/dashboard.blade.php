<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Welcome Section --}}
        <x-filament::section>
            <x-slot name="heading">
                Welcome back, {{ auth()->user()->name }}!
            </x-slot>

            <x-slot name="description">
                Manage your tenants, view recent activity, and monitor your subscriptions.
            </x-slot>

            <div class="grid gap-6 md:grid-cols-3">
                {{-- Stats Cards --}}
                <x-filament::card>
                    <div class="space-y-2">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Active Tenants
                        </div>
                        <div class="text-3xl font-bold">
                            {{ auth()->user()->tenants()->count() ?? 0 }}
                        </div>
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="space-y-2">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Recent Transactions
                        </div>
                        <div class="text-3xl font-bold">
                            {{ auth()->user()->transactions()->count() ?? 0 }}
                        </div>
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="space-y-2">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Account Status
                        </div>
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                            Active
                        </div>
                    </div>
                </x-filament::card>
            </div>
        </x-filament::section>

        {{-- Widgets --}}
        @if (count($this->getVisibleWidgets()))
            <x-filament-widgets::widgets
                :columns="$this->getColumns()"
                :data="$this->getWidgetData()"
                :widgets="$this->getVisibleWidgets()"
            />
        @endif
    </div>
</x-filament-panels::page>
