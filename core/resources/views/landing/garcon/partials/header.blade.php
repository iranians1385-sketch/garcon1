{{-- Shared Garcon header — used by landing + secondary pages + auth --}}
@php
    $garconHome = route('home');
    $garconHeaderContext = $garconHeaderContext ?? 'landing';
    $isAuthHeader = $garconHeaderContext === 'auth';
@endphp
<header>
    <div class="at-header-area at-header-spacing header-transparent">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-xl-2 col-6">
                    <div class="at-header-logo">
                        <a href="{{ $garconHome }}">
                            @include('landing.garcon.partials.brand-logo')
                        </a>
                    </div>
                </div>
                <div class="col-xl-8 mx-auto d-none d-xl-flex justify-content-center">
                    <div class="at-main-menu d-inline-flex justify-content-center">
                        <nav class="at-mobile-menu-active" aria-label="ناوبری اصلی">
                            <ul>
                                <li><a class="bbc-nassim{{ request()->routeIs('home') ? ' is-active' : '' }}" href="{{ $garconHome }}">خانه</a></li>
                                <li><a class="bbc-nassim{{ request()->routeIs('digital-menu') ? ' is-active' : '' }}" href="{{ route('digital-menu') }}">منوی دیجیتال</a></li>
                                <li><a class="bbc-nassim{{ request()->routeIs('online-ordering') ? ' is-active' : '' }}" href="{{ route('online-ordering') }}">سفارش آنلاین</a></li>
                                <li><a class="bbc-nassim{{ request()->routeIs('pricing') ? ' is-active' : '' }}" href="{{ route('pricing') }}">تعرفه</a></li>
                                <li><a class="bbc-nassim{{ request()->routeIs('blog.*') ? ' is-active' : '' }}" href="{{ route('blog.index') }}">مجله</a></li>
                                <li><a class="bbc-nassim{{ request()->routeIs('contact') ? ' is-active' : '' }}" href="{{ route('contact') }}">ارتباط با ما</a></li>
                            </ul>
                        </nav>
                    </div>
                </div>
                <div class="col-xl-2 col-6">
                    <div class="at-header-right gap-3 d-flex justify-content-end align-items-center">
                        <div class="dark-light-mode">
                            <label for="switch" class="toggle dark-light-switcher" aria-label="تغییر حالت روشن و تاریک">
                                <input type="checkbox" class="input" id="switch">
                                <span class="icon icon--moon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                                        <path d="M7.51166 0C6.33857 1.09609 5.6053 2.65694 5.6053 4.38904C5.6053 7.70586 8.29416 10.3947 11.611 10.3947C13.3431 10.3947 14.9039 9.66146 16 8.48836C15.7439 12.6798 12.2635 16 8.00757 16C3.58511 16 0 12.4149 0 7.99245C0 3.73655 3.32017 0.256105 7.51166 0Z" fill="currentColor" />
                                    </svg>
                                </span>
                                <span class="icon icon--sun">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="28" height="28">
                                        <path d="M12 2.25a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0V3a.75.75 0 01.75-.75zM7.5 12a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM18.894 6.166a.75.75 0 00-1.06-1.06l-1.591 1.59a.75.75 0 101.06 1.061l1.591-1.59zM21.75 12a.75.75 0 01-.75.75h-2.25a.75.75 0 010-1.5H21a.75.75 0 01.75.75zM17.834 18.894a.75.75 0 001.06-1.06l-1.59-1.591a.75.75 0 10-1.061 1.06l1.59 1.591zM12 18a.75.75 0 01.75.75V21a.75.75 0 01-1.5 0v-2.25A.75.75 0 0112 18zM7.758 17.303a.75.75 0 00-1.061-1.06l-1.591 1.59a.75.75 0 001.06 1.061l1.591-1.59zM6 12a.75.75 0 01-.75.75H3a.75.75 0 010-1.5h2.25A.75.75 0 016 12zM6.697 7.757a.75.75 0 001.06-1.06l-1.59-1.591a.75.75 0 00-1.061 1.06l1.59 1.591z"></path>
                                    </svg>
                                </span>
                            </label>
                        </div>
                        <a class="garcon-header-login" href="{{ route('login') }}" aria-label="ورود">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M4.5 20.118a7.5 7.5 0 0 1 15 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @unless($isAuthHeader)
        <button id="header-sticky" class="hamburger-open-btn hamburger-sticky-menu" type="button" aria-label="باز کردن منو" aria-controls="garcon-offcanvas-panel" aria-haspopup="dialog" aria-expanded="false">
            <span class="icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <path d="M4 5C4 4.73478 4.10536 4.48043 4.29289 4.29289C4.48043 4.10536 4.73478 4 5 4H9C9.26522 4 9.51957 4.10536 9.70711 4.29289C9.89464 4.48043 10 4.73478 10 5V9C10 9.26522 9.89464 9.51957 9.70711 9.70711C9.51957 9.89464 9.26522 10 9 10H5C4.73478 10 4.48043 9.89464 4.29289 9.70711C4.10536 9.51957 4 9.26522 4 9V5ZM14 5C14 4.73478 14.1054 4.48043 14.2929 4.29289C14.4804 4.10536 14.7348 4 15 4H19C19.2652 4 19.5196 4.10536 19.7071 4.29289C19.8946 4.48043 20 4.73478 20 5V9C20 9.26522 19.8946 9.51957 19.7071 9.70711C19.5196 9.89464 19.2652 10 19 10H15C14.7348 10 14.4804 9.89464 14.2929 9.70711C14.1054 9.51957 14 9.26522 14 9V5ZM4 15C4 14.7348 4.10536 14.4804 4.29289 14.2929C4.48043 14.1054 4.73478 14 5 14H9C9.26522 14 9.51957 14.1054 9.70711 14.2929C9.89464 14.4804 10 14.7348 10 15V19C10 19.2652 9.89464 19.5196 9.70711 19.7071C9.51957 19.8946 9.26522 20 9 20H5C4.73478 20 4.48043 19.8946 4.29289 19.7071C4.10536 19.5196 4 19.2652 4 19V15ZM14 15C14 14.7348 14.1054 14.4804 14.2929 14.2929C14.4804 14.1054 14.7348 14 15 14H19C19.2652 14 19.5196 14.1054 19.7071 14.2929C19.8946 14.4804 20 14.7348 20 15V19C20 19.2652 19.8946 19.5196 19.7071 19.7071C19.5196 19.8946 19.2652 20 19 20H15C14.7348 20 14.4804 19.8946 14.2929 19.7071C14.1054 19.5196 14 19.2652 14 19V15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span class="gandom">منو</span>
        </button>
    @endunless
</header>
