<!DOCTYPE html>
<html lang="{{ get_lang() }}" dir="{{ current_language()->direction }}">

<head>
    @include($activeTheme . 'layouts.includes.head')
    @include($activeTheme . 'layouts.includes.user-styles')
    <link rel="stylesheet" href="{{ asset('assets/global/css/icons.css') }}">
    {!! head_code() !!}
</head>

<body class="{{ current_language()->direction }}">

    {{--

    <div class="main-wrapper">

        @include($activeTheme . 'user.includes.loading')

        <div class="page-wrapper" id="load" style="display: none">
            @include($activeTheme . 'user.includes.dashboard-sidebar')

            @include($activeTheme . 'layouts.includes.user-header')


            <div class="page-content">
                <div class="dashboard-headline">
                    <h3 class="text-gray-800 grow dark:text-gray-100">@yield('title')</h3>

                    @hasSection('header_buttons')
                        <div class="headline-right">
                            @yield('header_buttons')
                        </div>
                    @else
                        <!-- Breadcrumbs -->
                        <nav id="breadcrumbs" class="dark">
                            <ul>
                                <li><a href="{{ route('home') }}">{{ ___('Home') }}</a></li>
                                <li>@yield('title')</li>
                            </ul>
                        </nav>
                    @endif
                </div>


                @yield('content')
            </div>
        </div>
    </div>
    </div> --}}
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->

            <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
                <div class="app-brand demo">
                    <a href="{{ route('dashboard') }}" class="app-brand-link">

                        <span class="app-brand-text demo menu-text fw-bolder ms-2">{{ ___('call_bell') }}</span>
                    </a>

                    <a href="javascript:void(0);"
                        class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
                        <i class="bx bx-chevron-left bx-sm align-middle"></i>
                    </a>
                </div>

                <div class="menu-inner-shadow"></div>

                <ul class="menu-inner py-1">
                    <li class="menu-header small text-uppercase"><span
                            class="menu-header-text">{{ ___('My Account') }}</span></li>

                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'accountant')
                        <li class="menu-item {{ request()->route()->getName() == 'dashboard' ? 'active' : '' }}">
                            <a href="{{ route('dashboard') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-home-circle "></i>
                                <div>{{ ___('Dashboard') }}</div>
                            </a>
                        </li>
                    @endif

                    @if (request()->user()->permission == 'owner')
                        <li class="menu-item {{ request()->route()->getName() == 'subscription' ? 'active' : '' }}">
                            <a href="{{ route('subscription') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-gift'></i>
                                <div>{{ ___('Membership') }}</div>
                            </a>
                        </li>
                    @endif
                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'receiver')
                        <li class="menu-header small text-uppercase"><span
                                class="menu-header-text">{{ ___('Organize and Manage') }}</span></li>
                    @endif
                    @if (request()->user()->permission == 'owner')
                        <li
                            class="menu-item {{ request()->route()->getName() == 'venues.create' ? 'active' : '' }}">
                            <a href="{{ route('venues.create') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-message-square-add'></i>
                                <div>{{ ___('Add Restaurant') }}</div>
                            </a>
                        </li>
                    @endif

                    @if (request()->user()->permission == 'owner')
                        <li
                            class="menu-item {{ request()->route()->getName() == 'venues.index' || request()->route()->getName() == 'venues.qrbuilder' ? 'active' : '' }}">
                            <a href="{{ route('venues.index') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-briefcase-alt-2'></i>
                                <div>{{ ___('My Restaurants') }}</div>
                            </a>
                        </li>
                    @endif

                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'receiver')
                        <li
                            class="menu-item {{ request()->route()->getName() == 'venues.orders' ? 'active' : '' }}">
                            <a href="{{ route('venues.orders') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-package'></i>
                                <div>{{ ___('Orders') }}</div>
                            </a>
                        </li>
                    @endif
                    @if (request()->user()->permission == 'owner')
                        <li
                            class="menu-item {{ request()->route()->getName() == 'inventory.select' ? 'active' : '' }}">
                            <a href="{{ route('inventory.select') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-store-alt'></i>
                                <div>{{ ___('Inventory Management') }}</div>
                            </a>
                        </li>
                    @endif
                    {{-- @if (isset($post) && $post) --}}

                    {{-- @endif --}}
                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'accountant')
                        <li class="menu-header small text-uppercase"><span
                                class="menu-header-text">{{ ___('Reports') }}</span></li>
                    @endif

                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'accountant')
                        <li class="menu-item {{ request()->route()->getName() == 'reports.sales' ? 'active' : '' }}">
                            <a href="{{ route('reports.sales') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-group'></i>
                                <div>{{ ___('sells') }}</div>
                            </a>
                        </li>
                    @endif
                    <li class="menu-header small text-uppercase"><span
                            class="menu-header-text">{{ ___('Account') }}</span></li>

                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'accountant')
                        <li class="menu-item {{ request()->route()->getName() == 'transactions' ? 'active' : '' }}">
                            <a href="{{ route('transactions') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-package'></i>
                                <div>{{ ___('Transactions') }}</div>
                            </a>
                        </li>
                    @endif

                    @if (request()->user()->permission == 'owner' || request()->user()->permission == 'accountant')
                        <li class="menu-item {{ request()->routeIs('settlements', 'settlements.create') ? 'active' : '' }}">
                            <a href="{{ route('settlements') }}" class="menu-link">
                                <i class='menu-icon bx bx-wallet'></i>
                                <div>{{ ___('Settlements') }}</div>
                            </a>
                        </li>
                    @endif

                    @if (request()->user()->permission == 'owner')
                        <li class="menu-item {{ request()->route()->getName() == 'accountants.index' ? 'active' : '' }}"
                            style="margin-bottom: 6rem;">
                            <a href="{{ route('accountants.index') }}" class="menu-link">
                                <i class='menu-icon tf-icons bx bx-group'></i>
                                <div>{{ ___('perm') }}</div>
                            </a>
                        </li>
                    @endif


                </ul>
            </aside>
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                @include($activeTheme . 'layouts.includes.user-header')


                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->

                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="page-content">
                            <div class="dashboard-headline">
                                @hasSection('header_buttons')
                                    <div class="headline-right">
                                        @yield('header_buttons')
                                    </div>
                                @else
                                    <!-- Breadcrumbs -->
                                    <nav id="breadcrumbs" class="dark">
                                        <ul>
                                            <li><a href="{{ route('home') }}">{{ ___('Home') }}</a></li>
                                            <li>@yield('title')</li>
                                        </ul>
                                    </nav>
                                @endif


                            </div>


                            @yield('content')
                        </div>
                    </div>
                    <!-- / Content -->

                    <!-- Footer -->
                    <footer class="content-footer footer bg-footer-theme">
                        <div
                            class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
                            <div class="mb-2 mb-md-0">
                                <script>
                                    document.write(new Date().getFullYear());
                                </script>
                                ©

                                , ❤️ made with
                                <a href="https://fagta.ir" target="_blank" class="footer-link fw-bolder">Fagta</a>
                            </div>

                        </div>
                    </footer>
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    @include($activeTheme . 'layouts.includes.addons')

    @include($activeTheme . 'layouts.includes.user-scripts')
    <script>
        // var loading = document.querySelector('#load')
        // var loadObj = document.querySelector('.loading')
        // window.addEventListener('load', function() {
        //     console.log(loading)
        //     loadObj.style.display = 'none';
        //     loading.style.display = 'block';
        // })
    </script>
</body>

</html>
