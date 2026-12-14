<flux:sidebar sticky collapsible class="bg-white dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700">
    <flux:sidebar.header>
        <flux:sidebar.brand
            href="{{ route('dashboard') }}"
            name="RAW SPORTS"
            wire:navigate
        />

        <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
    </flux:sidebar.header>

    <flux:sidebar.nav>
        <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
            Dashboard
        </flux:sidebar.item>

        @can('booking.view')
            <flux:sidebar.item icon="calendar" :href="route('bookings.index')" :current="request()->routeIs('bookings.*')" wire:navigate>
                Data Booking
            </flux:sidebar.item>
        @endcan

        @can('court.view')
            <flux:sidebar.item icon="map-pin" :href="route('courts.index')" :current="request()->routeIs('courts.*')" wire:navigate>
                Data Lapangan
            </flux:sidebar.item>
        @endcan

        @canany(['rbac.manage', 'user.manage'])
            <flux:sidebar.group expandable icon="shield-check" heading="Pengaturan Akses" class="grid">
                @can('rbac.manage')
                    <flux:sidebar.item :href="route('rbac.index')" :current="request()->routeIs('rbac.*')" wire:navigate>
                        Role &amp; Permission
                    </flux:sidebar.item>
                @endcan

                @can('user.manage')
                    <flux:sidebar.item :href="route('users.index')" :current="request()->routeIs('users.*')" wire:navigate>
                        Manajemen User
                    </flux:sidebar.item>
                @endcan
            </flux:sidebar.group>
        @endcanany
    </flux:sidebar.nav>

    <flux:sidebar.spacer />

    <flux:dropdown position="top" align="start" class="max-lg:hidden">
        <flux:sidebar.profile :name="auth()->user()?->name" :initials="auth()->user()?->initials()" />

        <flux:menu>
            <div class="px-2 py-1.5 text-xs text-[#6B7280]">
                {{ auth()->user()?->email }}
            </div>

            <flux:menu.separator />

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:menu.item type="submit" icon="arrow-right-start-on-rectangle">
                    Logout
                </flux:menu.item>
            </form>
        </flux:menu>
    </flux:dropdown>
</flux:sidebar>
