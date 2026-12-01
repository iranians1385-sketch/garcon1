<!-- partial:partials/_sidebar.html -->
<nav class="sidebar">
    <div class="sidebar-header">
        <a href="#" class="sidebar-brand">
            C<span>B</span>
        </a>
        <div class="sidebar-toggler">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
    <div class="sidebar-body">
        <ul class="nav" id="sidebarNav">
            <li class="nav-item nav-category" data-key="t-menu">{{ ___('My Account') }}</li>
            <li class="nav-item {{ request()->route()->getName() == 'dashboard' ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-house"></i>
                    <span class="link-title">{{ ___('Dashboard') }}</span>
                </a>
            </li>
            <li class="nav-item {{ request()->route()->getName() == 'subscription' ? 'active' : '' }}">
                <a href="{{ route('subscription') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-gift"></i>
                    <span class="link-title">{{ ___('Membership') }}</span>
                </a>
            </li>
            <li class="nav-item nav-category">{{ ___('Organize and Manage') }}</li>
            <li class="nav-item {{ request()->route()->getName() == 'venues.create' ? 'active' : '' }}"
                style="margin-bottom:-3px; display:flex;">
                <a href="{{ route('venues.create') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-plus"></i>
                    <span class="link-title">{{ ___('Add Restaurant') }}</span>
                </a>
            </li>
            <li
                class="nav-item {{ request()->route()->getName() == 'venues.index' || request()->route()->getName() == 'venues.qrbuilder' ? 'active' : '' }}">
                <a href="{{ route('venues.index') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-heart"></i>
                    <span class="link-title">{{ ___('My Restaurants') }}</span>
                </a>
            </li>
            <li class="nav-item {{ request()->route()->getName() == 'venues.orders' ? 'active' : '' }}">
                <a href="{{ route('venues.orders') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-basket-shopping"></i>
                    <span class="link-title">{{ ___('Orders') }}</span>
                </a>
            </li>
            <li class="nav-item {{ request()->routeIs('open-accounts.*') ? 'active' : '' }}">
                <a href="{{ route('open-accounts.index') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-book-open"></i>
                    <span class="link-title">حساب‌های باز</span>
                </a>
            </li>

            @if(isset($post) && $post->id)
            <li class="nav-item {{ str_contains(request()->route()->getName(), 'inventory') ? 'active' : '' }}">
                <a href="{{ route('inventory.index', $post->id) }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-warehouse"></i>
                    <span class="link-title">{{ ___('Inventory Management') }}</span>
                </a>
            </li>
            @endif

            <li class="nav-item nav-category">{{ ___('Account') }}</li>
            <li class="nav-item {{ request()->route()->getName() == 'transactions' ? 'active' : '' }}">
                <a href="{{ route('transactions') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-arrow-right-arrow-left"></i>
                    <span class="link-title">{{ ___('Transactions') }}</span>
                </a>
            </li>

            <li class="nav-item {{ request()->routeIs('settlements', 'settlements.create') ? 'active' : '' }}">
                <a href="{{ route('settlements') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-money-bill-transfer"></i>
                    <span class="link-title">{{ ___('Settlements') }}</span>
                </a>
            </li>

            @if(auth()->user()->hasPermission('owner'))
            <li class="nav-item {{ request()->route()->getName() == 'accountants.index' ? 'active' : '' }}">
                <a href="{{ route('accountants.index') }}" class="nav-link">
                    <i class="link-icon fa-sharp-duotone fa-solid fa-users"></i>
                    <span class="link-title">مدیریت دسترسی</span>
                </a>
            </li>
            @endif
        </ul>
    </div>
</nav>
<!-- partial -->
