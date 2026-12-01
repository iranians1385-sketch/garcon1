<!-- Wrapper -->
<div id="wrapper" class="">
    <!-- Header Container
    ================================================== -->
    <header>
        <x-demo-frame />
        {{-- @if ($settings->userlangsel)
            @php
                $language = current_language();
            @endphp
            <li class="nav-item dropdown" style="display: none">
                <a class="nav-link dropdown-toggle d-flex" href="#" id="languageDropdown"
                    style="border-radius: 11px; border: 1px solid; padding:6px" role="button" data-bs-toggle="dropdown"
                    aria-haspopup="true" aria-expanded="false">
                    <span class="d-md-inline-block">{{ strtoupper($language->code) }}</span>
                </a>
                <div class="dropdown-menu" aria-labelledby="languageDropdown" style="margin-top: 0px !important">
                    @foreach ($languages as $language)
                        <a href="{{ lang_url($language->code) }}" class="dropdown-item py-2 d-flex">
                            <span class="ms-2">
                                {{ strtoupper($language->code) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </li>
        @endif --}}
        <!-- Header -->
        <!-- partial:partials/_navbar.html -->

        @if (session()->get('quick_admin_user_id'))
            <div class="alert alert-primary" role="alert">

                <div class="d-flex justify-content-between">
                    <span>{!! ___('You are logged in as :user_name.', ['user_name' => '<strong>' . request()->user()->name . '</strong>']) !!}</span>
                    <a href="{{ route('logout') }}"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ ___('Exit') }}
                    </a>
                </div>
            </div>
        @endif
        @auth
            @if ($settings->non_active_msg == 1 && !request()->user()->hasVerifiedEmail())
                <div class="alert alert-danger" role="alert">
                    <div class="container container-active-msg">
                        <div class="row justify-content-center">
                            <div class="col-lg-8 d-flex align-items-center gap-1     flex-wrap">
                                {{ ___('Your email address is not verified. Please verify your email address to use all the features.') }}
                                <form action="{{ route('verification.resend') }}" method="post">
                                    @csrf
                                    <button type="submit" class="link-button">{{ ___('Resend Email') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endauth
        <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme mb-2"
            id="layout-navbar">
            <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                    <i class="bx bx-menu bx-sm"></i>
                </a>
            </div>

            <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">


                <ul class="navbar-nav flex-row align-items-center ms-auto">
                    <li class="nav-item navbar-dropdown dropdown-user dropdown">
                        <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);"
                            data-bs-toggle="dropdown">
                            <div class="avatar avatar-online">
                                <img src="{{ asset('storage/profile/' . request()->user()->image) }}"
                                    alt="{{ request()->user()->username }}" class="w-px-40 h-auto rounded-circle" />
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 mx-3 pt-2">
                                        <div class="avatar avatar-online">
                                            <img src="{{ asset('storage/profile/' . request()->user()->image) }}"
                                                alt="{{ request()->user()->username }}"
                                                class="w-px-40 h-auto rounded-circle" />
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <span class="fw-semibold d-block">{{ request()->user()->username }}</span>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="dropdown-divider"></div>
                            </li>


                            <li>
                                <a class="dropdown-item" href="{{ route('dashboard') }}">
                                    <i class="bx bxs-dashboard me-2"></i>
                                    <span class="align-middle">{{ ___('Dashboard') }}</span>
                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item" href="{{ route('settings') }}">
                                    <i class="bx bx-cog me-2"></i>
                                    <span class="align-middle">{{ ___('Account Setting') }}</span>
                                </a>
                            </li>
                            @if (request()->user()->isAdmin())
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                        <i class="bx bx-user me-2"></i>
                                        <span class="align-middle">{{ ___('Admin') }}</span>
                                    </a>
                                </li>
                            @endif
                            <li>
                                <div class="dropdown-divider"></div>
                            </li>

                            <li>
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="bx bx-power-off me-2"></i>
                                    <span class="align-middle">{{ ___('Logout') }}</span>
                                </a>
                            </li>
                            <form id="logout-form" class="d-inline" action="{{ route('logout') }}" method="POST">
                                @csrf
                            </form>
                        </ul>
                    </li>
                    <!--/ User -->
                </ul>
            </div>
        </nav>
        <!-- partial -->
        <div class="clearfix"></div>
        <!-- Header Container / End -->

    </header>
